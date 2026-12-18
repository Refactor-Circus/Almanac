<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Almanac\Domains\Search\Contracts\AccessScope;
use RefactorCircus\Almanac\Domains\Search\Contracts\PrincipalResolver;
use RefactorCircus\Almanac\Domains\Search\Support\AccessFilter;
use RefactorCircus\Almanac\Support\Authorization\AlmanacAbilities;
use RefactorCircus\Keystone\Auth\Authorizer;
use RefactorCircus\Keystone\Packages\PackageRegistry;

/**
 * The default scope (D-017): a guest reads `public` only while
 * `search.guests` is on; a searcher reads `public`, plus `internal` with
 * view-internal; `restricted` documents open to the actor's principal
 * tokens. With authorization off, every signed-in caller reads `public` and
 * `internal`; restricted documents still need a principal.
 */
final class AbilityAccessScope implements AccessScope
{
    public function __construct(
        private readonly Repository $config,
        private readonly PrincipalResolver $principals,
        private readonly PackageRegistry $packages,
    ) {}

    public function for(?Authenticatable $actor): AccessFilter
    {
        if ($actor === null) {
            return $this->config->get('almanac.search.guests') === true ? AccessFilter::publicOnly() : AccessFilter::nothing();
        }

        $authorizer = Authorizer::for($this->packages->get('almanac'));
        $principals = $this->principals->principals($actor);

        if (! $authorizer->allows($actor, AlmanacAbilities::name('search'))) {
            return new AccessFilter([], $principals);
        }

        $visibilities = [DocumentVisibility::Public];

        if ($authorizer->allows($actor, AlmanacAbilities::name('view_internal'))) {
            $visibilities[] = DocumentVisibility::Internal;
        }

        return new AccessFilter($visibilities, $principals);
    }
}
