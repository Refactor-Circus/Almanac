<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Contracts;

use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;

/**
 * Decides whether a document is published to the index. A host binds its own
 * rule to publish by other criteria.
 */
interface PublicationRule
{
    public function publishes(DocumentModel $document): bool;
}
