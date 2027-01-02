<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Enums\GenerationStatus;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationRetiredActionEvent;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationRetiringActionEvent;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationRetiringFailedActionEvent;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Retire a building or retired generation (AC 43): it stops receiving
 * writes, and its index is deleted only when asked. The live generation is
 * refused; point the alias elsewhere first.
 */
final class RetireGenerationAction extends Action
{
    public function __construct(private readonly SearchClient $client) {}

    protected function handle(IndexGenerationModel $generation, bool $delete = false): IndexGenerationModel
    {
        if ($generation->status === GenerationStatus::Live) {
            throw ValidationException::withMessages(['generation' => "[{$generation->name}] is live. Point the alias at another generation first."]);
        }

        GenerationRetiringActionEvent::dispatch($generation, $delete);

        try {
            Tables::db()->transaction(function () use ($generation): void {
                $generation->forceFill(['status' => GenerationStatus::Retired, 'retired_at' => $generation->retired_at ?? Carbon::now()])->save();
            });

            if ($delete && $this->client->indexExists($generation->name)) {
                $this->client->deleteIndex($generation->name);
            }
        } catch (Throwable $exception) {
            GenerationRetiringFailedActionEvent::dispatch($exception, $generation, $delete);

            throw $exception;
        }

        GenerationRetiredActionEvent::dispatch($generation, $delete);

        return $generation->refresh();
    }
}
