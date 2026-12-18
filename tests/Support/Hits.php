<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Tests\Support;

use RefactorCircus\Almanac\Testing\FakeSearchClient;

/**
 * Scripted search responses for the HTTP and MCP tests: the hits a
 * collapsed document search, a passage retrieval and a read get back.
 */
final class Hits
{
    /**
     * A collapsed document hit with one best chunk, as SearchDocumentsAction reads it.
     *
     * @return array<string, mixed>
     */
    public static function document(string $slug = 'door-closer', int $page = 14, string $body = 'Turn the BC valve clockwise.', float $score = 0.9): array
    {
        $context = 'Door closer guide › Installation › Adjusting the backcheck';

        return [
            '_id' => $slug.':1',
            '_score' => $score,
            '_source' => [
                'document' => 'uuid-'.$slug, 'slug' => $slug, 'title' => 'Door closer guide', 'collection' => 'manuals',
                'file_url' => "https://cdn.example.com/{$slug}.pdf", 'version' => 'sha256:1', 'updated_at' => '2026-02-03T00:00:00Z',
                'manufacturer' => ['Acme'], 'product_line' => ['4040XP'], 'type' => ['Instructions'], 'topic' => [],
            ],
            'inner_hits' => ['best_chunks' => ['hits' => ['hits' => [[
                '_score' => $score,
                '_source' => [
                    'chunk' => 'uuid-'.$slug.':aaa', 'passage' => $context."\n\n".$body, 'body_offset' => mb_strlen($context."\n\n"),
                    'section' => 'Installation › Adjusting the backcheck', 'kind' => 'text', 'ordinal' => 4, 'page_start' => $page, 'page_end' => $page + 1,
                    'token_count' => 10, 'blocks' => [['ref' => 'p14-b6', 'page' => $page, 'box' => ['left' => 0.08, 'top' => 0.61, 'width' => 0.84, 'height' => 0.12]]],
                ],
            ]]]]],
        ];
    }

    /**
     * A chunk hit of a retrieval or a read: one page per chunk.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function chunk(string $document, int $ordinal, array $overrides = [], float $score = 1.0): array
    {
        $context = ucfirst($document).' guide › Setup';
        $body = $overrides['body'] ?? "Step {$ordinal} of the {$document} setup.";
        unset($overrides['body']);

        return [
            '_id' => "{$document}:{$ordinal}",
            '_score' => $score,
            '_source' => [
                'chunk' => "uuid-{$document}:{$ordinal}", 'document' => "uuid-{$document}", 'slug' => $document, 'collection' => 'manuals',
                'title' => ucfirst($document).' guide', 'version' => 'v1', 'file_url' => "https://cdn.example.com/{$document}.pdf",
                'passage' => $context."\n\n".$body, 'body_offset' => mb_strlen($context."\n\n"), 'section' => 'Setup', 'kind' => 'text',
                'ordinal' => $ordinal, 'page_start' => $ordinal + 1, 'page_end' => $ordinal + 1, 'token_count' => 100,
                'blocks' => [['ref' => "p{$ordinal}-b1", 'page' => $ordinal + 1, 'box' => null]],
                ...$overrides,
            ],
        ];
    }

    /**
     * The facet body's answer: values per filter field.
     *
     * @param  array<string, array<string, int>>  $values  Field key => value => document count.
     * @return array<string, mixed>
     */
    public static function facets(array $values, int $otherDocuments = 0): array
    {
        $aggregations = [];

        foreach ($values as $key => $counts) {
            $buckets = [];

            foreach ($counts as $value => $documents) {
                $buckets[] = ['key' => $value, 'doc_count' => $documents, 'documents' => ['value' => $documents]];
            }

            $aggregations['facet_'.$key] = ['doc_count' => array_sum($counts), 'values' => ['buckets' => $buckets, 'sum_other_doc_count' => $otherDocuments]];
        }

        return FakeSearchClient::response([], $aggregations);
    }
}
