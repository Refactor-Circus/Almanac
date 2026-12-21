<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RefactorCircus\Almanac\Support\Tables;

return new class extends Migration
{
    public function getConnection(): ?string
    {
        return Tables::connection();
    }

    public function up(): void
    {
        Schema::create(Tables::name('documents'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('collection');
            $table->string('slug');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('language', 16);
            $table->string('source_type', 16);
            $table->text('source_url')->nullable();
            $table->string('source_disk')->nullable();
            $table->string('source_path', 1024)->nullable();
            $table->string('tarmac_document_uuid')->nullable();
            $table->text('public_url')->nullable();
            $table->string('mime_type')->nullable();
            $table->string('status', 16)->index();
            $table->string('visibility', 16)->index();
            $table->json('principals');
            $table->string('version_key')->nullable();
            $table->timestamp('effective_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('source_updated_at')->nullable();
            $table->string('external_source')->nullable();
            $table->string('external_id')->nullable();
            $table->json('meta');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['collection', 'slug']);
            $table->unique(['external_source', 'external_id']);
            $table->index('updated_at');
        });

        Schema::create(Tables::name('document_owners'), function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained(Tables::name('documents'))->cascadeOnDelete();
            $table->string('owner_type');
            $table->string('owner_key');
            $table->string('label');
            $table->unsignedInteger('position')->default(0);

            $table->unique(['document_id', 'owner_type', 'owner_key']);
        });

        Schema::create(Tables::name('document_terms'), function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained(Tables::name('documents'))->cascadeOnDelete();
            $table->string('taxonomy');
            $table->string('value');

            $table->unique(['document_id', 'taxonomy', 'value']);
        });

        Schema::create(Tables::name('document_versions'), function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained(Tables::name('documents'))->cascadeOnDelete();
            $table->string('version_key');
            $table->string('tarmac_document_uuid')->nullable();
            $table->string('tarmac_parse_uuid')->nullable()->index();
            $table->string('index_run_id')->nullable();
            $table->string('parser')->nullable();
            $table->string('chunker')->nullable();
            $table->string('chunker_hash')->nullable();
            $table->string('status', 16)->index();
            $table->unsignedInteger('page_count')->nullable();
            $table->unsignedInteger('chunk_count')->default(0);
            $table->unsignedInteger('chunks_written')->default(0);
            $table->text('failure')->nullable();
            $table->timestamp('parsed_at')->nullable();
            $table->timestamp('chunked_at')->nullable();
            $table->timestamp('indexed_at')->nullable();
            $table->timestamps();

            $table->index(['document_id', 'version_key']);
        });

        Schema::create(Tables::name('document_chunks'), function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_version_id')->constrained(Tables::name('document_versions'))->cascadeOnDelete();
            $table->unsignedInteger('ordinal');
            $table->string('key');
            $table->longText('content');
            $table->text('context');
            $table->string('content_hash', 64);
            $table->unsignedInteger('token_count');
            $table->unsignedInteger('page_start');
            $table->unsignedInteger('page_end');
            $table->json('section_path');
            $table->string('kind', 16);
            $table->json('blocks');
            $table->string('language', 16);

            $table->unique(['document_version_id', 'ordinal']);
            $table->unique(['document_version_id', 'key']);
            $table->index('key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('document_chunks'));
        Schema::dropIfExists(Tables::name('document_versions'));
        Schema::dropIfExists(Tables::name('document_terms'));
        Schema::dropIfExists(Tables::name('document_owners'));
        Schema::dropIfExists(Tables::name('documents'));
    }
};
