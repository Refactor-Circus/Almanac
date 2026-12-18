<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Eval\Actions\ImportEvalSetAction;
use RefactorCircus\Almanac\Domains\Eval\Data\ImportEvalSetData;

/**
 * Import an eval set from JSONL, or from TREC topics and qrels (AC 69).
 */
final class ImportEvalSetCommand extends Command
{
    protected $signature = 'almanac:eval:import
        {set : The set slug}
        {path : A JSONL file, or a TREC topics TSV}
        {--format=jsonl : jsonl or trec}
        {--qrels= : The TREC qrels file (with --format=trec)}
        {--collection= : The collection the set searches}
        {--level=document : document or chunk}
        {--metric=ndcg@10 : The primary metric (decides the alias gate)}';

    protected $description = 'Import an Almanac eval set';

    public function handle(ImportEvalSetAction $import): int
    {
        $qrels = $this->option('qrels');

        try {
            $set = $import->execute(ImportEvalSetData::from(array_filter([
                'set' => $this->argument('set'),
                'format' => $this->option('format'),
                'contents' => $this->read((string) $this->argument('path')),
                'qrels' => is_string($qrels) ? $this->read($qrels) : null,
                'collection' => $this->option('collection'),
                'level' => $this->option('level'),
                'primary_metric' => $this->option('metric'),
            ], fn (mixed $value): bool => $value !== null)));
        } catch (ValidationException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Imported [{$set->slug}] with {$set->queries()->count()} queries.");

        return self::SUCCESS;
    }

    private function read(string $path): string
    {
        $contents = is_file($path) && is_readable($path) ? file_get_contents($path) : false;

        if ($contents === false) {
            throw ValidationException::withMessages(['path' => "Cannot read [{$path}]."]);
        }

        return $contents;
    }
}
