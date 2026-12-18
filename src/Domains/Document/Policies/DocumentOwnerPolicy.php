<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentOwnerModel;
use RefactorCircus\Almanac\Support\Policies\Policy;

/**
 * An owner follows its document's policy.
 */
class DocumentOwnerPolicy extends Policy
{
    public function viewAny(?Model $user): bool
    {
        return true;
    }

    public function view(?Model $user, DocumentOwnerModel $record): bool
    {
        return $this->allowsOnParent($user, 'view', $record->document);
    }

    public function update(Model $user, DocumentOwnerModel $record): bool
    {
        return $this->allowsOnParent($user, 'update', $record->document);
    }

    public function delete(Model $user, DocumentOwnerModel $record): bool
    {
        return $this->allowsOnParent($user, 'update', $record->document);
    }
}
