<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Search\Contracts\AccessScope;
use RefactorCircus\Almanac\Support\Policies\Policy;

/**
 * Reading a document follows the access scope (its visibility and
 * principals), as search does; managers read every document. Registering,
 * changing, ingesting, withdrawing and deleting need `manage`; erasing needs
 * `purge`.
 */
class DocumentPolicy extends Policy
{
    public function viewAny(?Model $user): bool
    {
        return $user === null || $this->holds($user, 'search') || $this->holds($user, 'manage');
    }

    public function view(?Model $user, DocumentModel $document): bool
    {
        if ($user !== null && $this->holds($user, 'manage')) {
            return true;
        }

        return app(AccessScope::class)->for($user instanceof Authenticatable ? $user : null)->allows($document);
    }

    public function create(Model $user): bool
    {
        return $this->holds($user, 'manage');
    }

    public function update(Model $user, DocumentModel $document): bool
    {
        return $this->holds($user, 'manage');
    }

    public function delete(Model $user, DocumentModel $document): bool
    {
        return $this->holds($user, 'manage');
    }

    public function purge(Model $user, DocumentModel $document): bool
    {
        return $this->holds($user, 'purge');
    }
}
