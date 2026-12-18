<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Almanac\Support\Policies\Policy;

/**
 * A chunk follows its version's, and so its document's, policy.
 */
class DocumentChunkPolicy extends Policy
{
    public function viewAny(?Model $user): bool
    {
        return true;
    }

    public function view(?Model $user, DocumentChunkModel $record): bool
    {
        return $this->allowsOnParent($user, 'view', $record->version);
    }

    public function update(Model $user, DocumentChunkModel $record): bool
    {
        return $this->allowsOnParent($user, 'update', $record->version);
    }

    public function delete(Model $user, DocumentChunkModel $record): bool
    {
        return $this->allowsOnParent($user, 'update', $record->version);
    }
}
