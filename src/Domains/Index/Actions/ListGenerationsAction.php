<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Actions;

use Illuminate\Database\Eloquent\Collection;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationsListedActionEvent;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationsListingActionEvent;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationsListingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Every index generation, newest first.
 */
final class ListGenerationsAction extends Action
{
    /**
     * @return Collection<int, IndexGenerationModel>
     */
    protected function handle(): Collection
    {
        GenerationsListingActionEvent::dispatch();

        try {
            $generations = IndexGenerationModel::query()->orderByDesc('id')->get();
        } catch (Throwable $exception) {
            GenerationsListingFailedActionEvent::dispatch($exception);

            throw $exception;
        }

        GenerationsListedActionEvent::dispatch($generations->count());

        return $generations;
    }
}
