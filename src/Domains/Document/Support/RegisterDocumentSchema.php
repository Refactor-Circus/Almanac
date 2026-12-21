<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Support;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Almanac\Domains\Document\Enums\SourceType;
use RefactorCircus\Almanac\Domains\Library\Services\Library;

/**
 * register-document-tool's input: the fields RegisterDocumentData
 * validates, described for an agent.
 */
final class RegisterDocumentSchema
{
    /**
     * @return array<string, Type>
     */
    public static function input(JsonSchema $schema): array
    {
        $collections = array_keys(app(Library::class)->collections());
        $collection = $schema->string()->description('The collection the document belongs to.')->required();

        return [
            'collection' => $collections === [] ? $collection : $collection->enum($collections),
            'slug' => $schema->string()->description('The document\'s id within its collection: letters, digits, dots, dashes, underscores and slashes.')->required(),
            'title' => $schema->string()->required(),
            'source_type' => $schema->string()->enum(array_column(SourceType::cases(), 'value'))->description('Where the file is: url (source_url), disk (source_disk and source_path) or tarmac (tarmac_document).')->required(),
            'source_url' => $schema->string()->description('An https URL on an allowed host, for source_type url.'),
            'source_disk' => $schema->string()->description('The filesystem disk, for source_type disk.'),
            'source_path' => $schema->string()->description('The path on the disk, for source_type disk.'),
            'tarmac_document' => $schema->string()->description('The Tarmac document id, for source_type tarmac.'),
            'public_url' => $schema->string()->description('Where readers open the file; citations link to it.'),
            'description' => $schema->string(),
            'language' => $schema->string()->description('A BCP 47 primary tag (the collection\'s default when left out).'),
            'mime_type' => $schema->string(),
            'status' => $schema->string()->enum(array_column(DocumentStatus::cases(), 'value'))->description('published by default.'),
            'visibility' => $schema->string()->enum(array_column(DocumentVisibility::cases(), 'value'))->description('The collection\'s default when left out.'),
            'principals' => $schema->array()->items($schema->string())->description('Who may read a restricted document: tokens such as user:{type}:{id} or role:{name}.'),
            'effective_at' => $schema->string()->description('When the document takes effect (ISO 8601).'),
            'expires_at' => $schema->string()->description('When it stops being searchable (ISO 8601).'),
            'source_updated_at' => $schema->string()->description('When the source last changed (ISO 8601).'),
            'external_source' => $schema->string()->description('The system the document comes from; with external_id, how it is found again.'),
            'external_id' => $schema->string(),
            'version' => $schema->string()->description('The content version; a change makes the next ingest parse it again.'),
            'meta' => $schema->object()->description('Anything else to keep with the document.'),
            'owners' => $schema->array()->items($schema->object([
                'type' => $schema->string()->description('A configured owner type.')->required(),
                'key' => $schema->string()->required(),
                'label' => $schema->string()->description('Resolved from the key when left out.'),
            ]))->description('Replaces the owners when sent.'),
            'terms' => $schema->object()->description('Values by taxonomy; replaces the terms when sent.'),
        ];
    }
}
