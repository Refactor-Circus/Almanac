<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Index\Contracts\PointGate;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Enums\GenerationStatus;
use RefactorCircus\Almanac\Domains\Index\Events\AliasPointedActionEvent;
use RefactorCircus\Almanac\Domains\Index\Events\AliasPointingActionEvent;
use RefactorCircus\Almanac\Domains\Index\Events\AliasPointingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Move the alias to a generation in one atomic `_aliases` call (AC 40): the
 * old generation becomes `retired`, the new one `live`. The eval gate runs
 * first unless forced; a forced point is logged and recorded.
 */
final class PointAliasAction extends Action
{
    public function __construct(
        private readonly SearchClient $client,
        private readonly PointGate $gate,
    ) {}

    protected function handle(IndexGenerationModel $generation, bool $force = false, ?string $baseline = null, ?Authenticatable $actor = null): IndexGenerationModel
    {
        $previous = IndexGenerationModel::live($generation->alias);

        if ($generation->status === GenerationStatus::Retired) {
            throw ValidationException::withMessages(['generation' => "The generation [{$generation->name}] is retired; create a new one."]);
        }

        if ($previous?->is($generation)) {
            throw ValidationException::withMessages(['generation' => "The alias [{$generation->alias}] already points at [{$generation->name}]."]);
        }

        if ($this->client->isConcreteIndex($generation->alias)) {
            throw ValidationException::withMessages(['generation' => "[{$generation->alias}] is a concrete index, not an alias, so it cannot be pointed. Set almanac.index.alias to a new name, create a generation under it, and point readers at the new alias."]);
        }

        $refusal = $this->gate->refusal($generation, $previous, $baseline);

        if ($refusal !== null && ! $force) {
            throw ValidationException::withMessages(['generation' => $refusal]);
        }

        if ($refusal !== null) {
            Log::warning("Almanac: the alias [{$generation->alias}] was pointed at [{$generation->name}] with --force over the eval gate: {$refusal}");
        }

        $announced = [$generation, $previous, $refusal !== null];

        AliasPointingActionEvent::dispatch(...$announced);

        try {
            $actions = [];

            foreach ($this->client->aliasTargets($generation->alias) as $index) {
                $actions[] = ['remove' => ['index' => $index, 'alias' => $generation->alias]];
            }

            $actions[] = ['add' => ['index' => $generation->name, 'alias' => $generation->alias]];
            $this->client->updateAliases($actions);

            Tables::db()->transaction(function () use ($generation, $previous): void {
                $previous?->forceFill(['status' => GenerationStatus::Retired, 'retired_at' => Carbon::now()])->save();
                $generation->forceFill(['status' => GenerationStatus::Live, 'pointed_at' => Carbon::now(), 'retired_at' => null])->save();
            });
        } catch (Throwable $exception) {
            AliasPointingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        AliasPointedActionEvent::dispatch($generation, $previous, $refusal !== null);

        return $generation->refresh();
    }
}
