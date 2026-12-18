<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
        Schema::create(Tables::name('index_generations'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name')->unique();
            $table->string('alias')->index();
            $table->string('connection');
            $table->json('pipeline');
            $table->string('pipeline_hash', 64);
            $table->string('status', 16)->index();
            $table->nullableMorphs('created_by');
            $table->timestamp('pointed_at')->nullable();
            $table->timestamp('retired_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $driver = DB::connection($this->getConnection())->getDriverName();

        if (in_array($driver, ['pgsql', 'sqlite'], true)) {
            $table = Tables::name('index_generations');

            DB::connection($this->getConnection())->statement("create unique index {$table}_one_live on {$table} (alias) where status = 'live'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('index_generations'));
    }
};
