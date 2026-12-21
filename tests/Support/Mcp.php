<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Tests\Support;

use Laravel\Mcp\Server\Testing\TestResponse;
use Laravel\Mcp\Server\Tool;
use PHPUnit\Framework\Assert;
use RefactorCircus\Almanac\Mcp\AlmanacServer;
use RefactorCircus\Keystone\Testing\McpTools;
use RefactorCircus\Keystone\Testing\StructuredSchema;

/**
 * Calls Almanac's tools as a client does, checking every structured answer
 * against the tool's output schema, and reads back the whole result.
 */
final class Mcp
{
    /**
     * @param  class-string<Tool>|Tool  $tool
     * @param  array<string, mixed>  $arguments
     */
    public static function call(string|Tool $tool, array $arguments = []): TestResponse
    {
        $response = McpTools::call(AlmanacServer::class, $tool, $arguments, checkSchema: false);
        $result = self::result($response);

        if (isset($result['structuredContent']) && ($result['isError'] ?? false) !== true) {
            /** @var Tool $primitive */
            $primitive = is_string($tool) ? app($tool) : $tool;
            /** @var array<string, mixed> $schema */
            $schema = $primitive->toArray()['outputSchema'] ?? [];

            Assert::assertNotSame([], $schema, $primitive->name().' answers with structured content but declares no outputSchema().');
            Assert::assertSame([], StructuredSchema::violations($schema, self::wire($result['structuredContent'])), $primitive->name().' answered outside its outputSchema().');
        }

        return $response;
    }

    /**
     * The structured content as the client decodes it: a resource's empty
     * object (`(object) []`) is `{}` on the wire, which Keystone's checker
     * reads as an object only once decoded.
     *
     * @return array<string, mixed>
     */
    private static function wire(mixed $structured): array
    {
        $decoded = json_decode((string) json_encode($structured), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * The JSON-RPC result: `content`, `structuredContent` and `isError`.
     *
     * @return array<string, mixed>
     */
    public static function result(TestResponse $response): array
    {
        /** @var array<string, mixed> */
        return (fn (): array => $this->response->toArray()['result'] ?? [])->call($response);
    }

    /**
     * @return array<string, mixed>
     */
    public static function structured(TestResponse $response): array
    {
        $structured = self::result($response)['structuredContent'] ?? [];

        return is_array($structured) ? $structured : [];
    }

    /**
     * The content blocks of one type.
     *
     * @return list<array<string, mixed>>
     */
    public static function blocks(TestResponse $response, string $type): array
    {
        $content = self::result($response)['content'] ?? [];

        return array_values(array_filter(is_array($content) ? $content : [], fn (mixed $block): bool => is_array($block) && ($block['type'] ?? null) === $type));
    }

    /**
     * The summary: the first text block.
     */
    public static function summary(TestResponse $response): string
    {
        $text = self::blocks($response, 'text')[0]['text'] ?? '';

        return is_string($text) ? $text : '';
    }
}
