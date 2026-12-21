<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\Response;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\HostResolver;
use RefactorCircus\Almanac\Domains\Ingest\Exceptions\FetchRefusedException;
use RefactorCircus\Almanac\Domains\Library\Support\Collection;
use Throwable;

/**
 * Fetches a document's URL under the OWASP SSRF rules (AC 32): `https`
 * only, only from a host on the collection's `fetch.allowed_hosts`, never
 * to a private, loopback, link-local or reserved address once the name is
 * resolved (the request is pinned to the checked address), the host
 * re-checked on each of at most three redirects, and `fetch.max_bytes`
 * enforced while the body streams in.
 */
final class SafeFetcher
{
    public const int MAX_REDIRECTS = 3;

    public function __construct(
        private readonly Http $http,
        private readonly HostResolver $resolver,
        private readonly Repository $config,
    ) {}

    public function fetch(string $url, Collection $collection): FetchedFile
    {
        $maxBytes = $this->maxBytes();

        for ($redirects = 0; ; $redirects++) {
            [$host, $port, $address] = $this->check($url, $collection);
            $response = $this->request($url, $host, $port, $address);
            $status = $response->status();

            if ($status >= 300 && $status < 400) {
                $location = $response->header('Location');

                if ($location === '') {
                    throw FetchRefusedException::because($url, "the server answered {$status} without a Location");
                }

                if ($redirects >= self::MAX_REDIRECTS) {
                    throw FetchRefusedException::because($url, 'it redirected more than '.self::MAX_REDIRECTS.' times');
                }

                $url = self::resolve($url, $location);

                continue;
            }

            if ($status < 200 || $status >= 300) {
                throw FetchRefusedException::because($url, "the server answered {$status}");
            }

            $length = $response->header('Content-Length');

            if (is_numeric($length) && (int) $length > $maxBytes) {
                throw FetchRefusedException::because($url, "it is larger than {$maxBytes} bytes");
            }

            $type = trim(explode(';', $response->header('Content-Type'))[0]);

            return new FetchedFile($this->read($response, $url, $maxBytes), self::name($url), $type === '' ? null : $type, $url);
        }
    }

    /**
     * Refuse the URL unless it is https, on an allowed host, and resolves
     * only to public addresses; return the host, port and the address to pin.
     *
     * @return array{0: string, 1: int, 2: string}
     */
    private function check(string $url, Collection $collection): array
    {
        $parts = parse_url($url);

        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https' || ! isset($parts['host']) || $parts['host'] === '') {
            throw FetchRefusedException::because($url, 'only https URLs are fetched');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw FetchRefusedException::because($url, 'URLs with credentials are not fetched');
        }

        $host = strtolower(trim($parts['host'], '[]'));
        $allowed = array_map(strtolower(...), $collection->allowedHosts);

        if (! in_array($host, $allowed, true)) {
            throw FetchRefusedException::because($url, "the host [{$host}] is not on the collection's fetch.allowed_hosts");
        }

        $addresses = $this->resolver->resolve($host);

        if ($addresses === []) {
            throw FetchRefusedException::because($url, "the host [{$host}] does not resolve");
        }

        foreach ($addresses as $address) {
            if (! self::isPublic($address)) {
                throw FetchRefusedException::because($url, "the host [{$host}] resolves to the non-public address [{$address}]");
            }
        }

        return [$host, $parts['port'] ?? 443, $addresses[0]];
    }

    private function request(string $url, string $host, int $port, string $address): Response
    {
        $pinned = str_contains($address, ':') ? "[{$address}]" : $address;

        try {
            return $this->http->withOptions([
                'stream' => true,
                'allow_redirects' => false,
                'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$pinned}"]],
            ])->timeout($this->timeout())->get($url);
        } catch (Throwable $exception) {
            throw FetchRefusedException::because($url, 'the request failed ('.$exception->getMessage().')');
        }
    }

    private function read(Response $response, string $url, int $maxBytes): string
    {
        $body = $response->toPsrResponse()->getBody();
        $contents = '';

        while (! $body->eof()) {
            $contents .= $body->read(65536);

            if (strlen($contents) > $maxBytes) {
                $body->close();

                throw FetchRefusedException::because($url, "it is larger than {$maxBytes} bytes");
            }
        }

        return $contents;
    }

    /**
     * Whether an address is globally routable: not private, loopback,
     * link-local or reserved, IPv4-mapped IPv6 included.
     */
    public static function isPublic(string $address): bool
    {
        if (str_starts_with(strtolower($address), '::ffff:') && filter_var(substr($address, 7), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $address = substr($address, 7);
        }

        return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE | FILTER_FLAG_GLOBAL_RANGE) !== false;
    }

    /**
     * A redirect's absolute URL.
     */
    private static function resolve(string $from, string $location): string
    {
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $location) === 1) {
            return $location;
        }

        $parts = parse_url($from);
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '').(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($location, '//')) {
            return ($parts['scheme'] ?? 'https').':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $origin.$location;
        }

        $path = $parts['path'] ?? '/';

        return $origin.substr($path, 0, (int) strrpos($path, '/') + 1).$location;
    }

    private static function name(string $url): string
    {
        $name = basename(rawurldecode((string) parse_url($url, PHP_URL_PATH)));

        return $name === '' || $name === '/' ? 'document' : $name;
    }

    private function maxBytes(): int
    {
        $bytes = $this->config->get('almanac.fetch.max_bytes');

        return is_numeric($bytes) && (int) $bytes > 0 ? (int) $bytes : 100 * 1024 * 1024;
    }

    private function timeout(): int
    {
        $seconds = $this->config->get('almanac.fetch.timeout');

        return is_numeric($seconds) && (int) $seconds > 0 ? (int) $seconds : 60;
    }
}
