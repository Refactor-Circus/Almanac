<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\HostResolver;
use RefactorCircus\Almanac\Domains\Ingest\Exceptions\FetchRefusedException;
use RefactorCircus\Almanac\Domains\Ingest\Support\SafeFetcher;
use RefactorCircus\Almanac\Domains\Library\Services\Library;

/**
 * Resolve hosts from a table, so no test touches DNS.
 *
 * @param  array<string, list<string>>  $hosts
 */
function resolveHosts(array $hosts): void
{
    app()->instance(HostResolver::class, new class($hosts) implements HostResolver
    {
        /**
         * @param  array<string, list<string>>  $hosts
         */
        public function __construct(private readonly array $hosts) {}

        public function resolve(string $host): array
        {
            return $this->hosts[$host] ?? [];
        }
    });
}

function fetchFor(string $url): string
{
    return app(SafeFetcher::class)->fetch($url, app(Library::class)->collection('manuals'))->contents;
}

beforeEach(function (): void {
    resolveHosts(['docs.example.com' => ['93.184.216.34'], 'cdn.example.com' => ['93.184.216.35']]);
});

it('fetches an https URL from an allowed host that resolves to a public address', function (): void {
    Http::fake(['https://docs.example.com/guide.pdf' => Http::response('%PDF-1.4 body', 200, ['Content-Type' => 'application/pdf'])]);

    $file = app(SafeFetcher::class)->fetch('https://docs.example.com/guide.pdf', app(Library::class)->collection('manuals'));

    expect($file->contents)->toBe('%PDF-1.4 body')
        ->and($file->name)->toBe('guide.pdf')
        ->and($file->mimeType)->toBe('application/pdf');
});

it('refuses plain http, unlisted hosts and URLs with credentials', function (string $url, string $reason): void {
    Http::fake();

    expect(fn () => fetchFor($url))->toThrow(FetchRefusedException::class, $reason);
    Http::assertNothingSent();
})->with([
    'http' => ['http://docs.example.com/guide.pdf', 'only https'],
    'unlisted host' => ['https://evil.example.com/guide.pdf', 'not on the collection'],
    'credentials' => ['https://user:pass@docs.example.com/guide.pdf', 'credentials'],
]);

it('refuses hosts that resolve to private, loopback or link-local addresses', function (string $address): void {
    resolveHosts(['docs.example.com' => [$address]]);
    Http::fake();

    expect(fn () => fetchFor('https://docs.example.com/guide.pdf'))->toThrow(FetchRefusedException::class, 'non-public address');
    Http::assertNothingSent();
})->with(['10.0.0.5', '192.168.1.1', '127.0.0.1', '169.254.169.254', '::1', 'fe80::1', '::ffff:127.0.0.1', '0.0.0.0']);

it('re-checks the host on every redirect', function (): void {
    Http::fake([
        'https://docs.example.com/guide.pdf' => Http::response('', 302, ['Location' => 'https://evil.example.com/steal']),
        '*' => Http::response('nope'),
    ]);

    expect(fn () => fetchFor('https://docs.example.com/guide.pdf'))->toThrow(FetchRefusedException::class, 'evil.example.com');
    Http::assertSentCount(1);
});

it('follows relative redirects on allowed hosts, at most three times', function (): void {
    config()->set('almanac.collections.manuals.fetch.allowed_hosts', ['docs.example.com', 'cdn.example.com']);
    Http::fake([
        'https://docs.example.com/a' => Http::response('', 301, ['Location' => '/b']),
        'https://docs.example.com/b' => Http::response('', 302, ['Location' => 'https://cdn.example.com/c']),
        'https://cdn.example.com/c' => Http::response('', 302, ['Location' => 'd']),
        'https://cdn.example.com/d' => Http::response('done'),
        'https://cdn.example.com/loop' => Http::response('', 302, ['Location' => '/loop']),
    ]);

    expect(fetchFor('https://docs.example.com/a'))->toBe('done')
        ->and(fn () => fetchFor('https://cdn.example.com/loop'))->toThrow(FetchRefusedException::class, 'more than 3 times');
});

it('enforces max_bytes from the header and while streaming', function (): void {
    config()->set('almanac.fetch.max_bytes', 10);
    Http::fake([
        'https://docs.example.com/declared' => Http::response('small', 200, ['Content-Length' => '5000']),
        'https://docs.example.com/streamed' => Http::response(str_repeat('x', 50)),
    ]);

    expect(fn () => fetchFor('https://docs.example.com/declared'))->toThrow(FetchRefusedException::class, 'larger than 10 bytes')
        ->and(fn () => fetchFor('https://docs.example.com/streamed'))->toThrow(FetchRefusedException::class, 'larger than 10 bytes');
});

it('pins the request to the address it checked', function (): void {
    Http::fake(['*' => Http::response('ok')]);

    fetchFor('https://docs.example.com/guide.pdf');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://docs.example.com/guide.pdf');
});

it('refuses an answer that is not a success', function (): void {
    Http::fake(['*' => Http::response('gone', 404)]);

    expect(fn () => fetchFor('https://docs.example.com/guide.pdf'))->toThrow(FetchRefusedException::class, 'answered 404');
});
