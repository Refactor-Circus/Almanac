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
        Schema::create(Tables::name('eval_sets'), function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('collection');
            $table->text('description')->nullable();
            $table->string('level', 16);
            $table->string('primary_metric')->default('ndcg@10');
            $table->timestamps();
        });

        Schema::create(Tables::name('eval_queries'), function (Blueprint $table): void {
            $table->id();
            $table->foreignId('eval_set_id')->constrained(Tables::name('eval_sets'))->cascadeOnDelete();
            $table->string('key');
            $table->string('kind')->nullable();
            $table->text('query');
            $table->json('filters');
            $table->json('boosts');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['eval_set_id', 'key']);
        });

        Schema::create(Tables::name('eval_judgments'), function (Blueprint $table): void {
            $table->id();
            $table->foreignId('eval_query_id')->constrained(Tables::name('eval_queries'))->cascadeOnDelete();
            $table->string('target');
            $table->unsignedTinyInteger('grade');
            $table->string('source', 16);
            $table->nullableMorphs('judged_by');
            $table->timestamps();

            $table->unique(['eval_query_id', 'target']);
        });

        Schema::create(Tables::name('eval_runs'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('eval_set_id')->constrained(Tables::name('eval_sets'))->cascadeOnDelete();
            $table->string('target');
            $table->foreignId('generation_id')->nullable()->constrained(Tables::name('index_generations'))->nullOnDelete();
            $table->json('settings');
            $table->json('metrics');
            $table->json('queries');
            $table->nullableMorphs('ran_by');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('eval_runs'));
        Schema::dropIfExists(Tables::name('eval_judgments'));
        Schema::dropIfExists(Tables::name('eval_queries'));
        Schema::dropIfExists(Tables::name('eval_sets'));
    }
};
