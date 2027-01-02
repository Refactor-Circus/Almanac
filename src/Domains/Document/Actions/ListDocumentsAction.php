<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use RefactorCircus\Almanac\Domains\Document\Data\ListDocumentsData;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentsListedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentsListingActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentsListingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Search\Support\AccessFilter;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Registered documents, newest change first, a page at a time. Without an
 * access filter (a manager) every document is listed, drafts and withdrawn
 * ones included; with one, only published documents it may read.
 */
final class ListDocumentsAction extends Action
{
    /**
     * @return LengthAwarePaginator<int, DocumentModel>
     */
    protected function handle(ListDocumentsData $data = new ListDocumentsData, ?AccessFilter $access = null): LengthAwarePaginator
    {
        DocumentsListingActionEvent::dispatch($data);

        try {
            $page = $this->query($data, $access)->paginate($data->perPage, ['*'], 'page', $data->page);
        } catch (Throwable $exception) {
            DocumentsListingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        DocumentsListedActionEvent::dispatch($data, $page->total());

        return $page;
    }

    /**
     * @return Builder<DocumentModel>
     */
    private function query(ListDocumentsData $data, ?AccessFilter $access): Builder
    {
        $query = DocumentModel::query()->with(['owners', 'terms'])->orderByDesc('updated_at')->orderByDesc('id');

        if ($data->collection !== null) {
            $query->where('collection', $data->collection);
        }

        if ($data->status !== null) {
            $query->where('status', $data->status->value);
        }

        if ($data->visibility !== null) {
            $query->where('visibility', $data->visibility->value);
        }

        if ($data->query !== null && $data->query !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $data->query).'%';
            $query->where(fn (Builder $query): Builder => $query->where('title', 'like', $like)->orWhere('slug', 'like', $like));
        }

        if ($access !== null && ! $access->unscoped) {
            $query->published()->where(fn (Builder $query): Builder => $this->readable($query, $access));
        }

        return $query;
    }

    /**
     * A visibility the filter opens, or a restricted document naming one of
     * its principals.
     *
     * @param  Builder<DocumentModel>  $query
     * @return Builder<DocumentModel>
     */
    private function readable(Builder $query, AccessFilter $access): Builder
    {
        $visibilities = array_values(array_map(
            fn (DocumentVisibility $visibility): string => $visibility->value,
            array_filter($access->visibilities, fn (DocumentVisibility $visibility): bool => $visibility !== DocumentVisibility::Restricted),
        ));

        $query->whereIn('visibility', $visibilities === [] ? [''] : $visibilities);

        if ($access->principals !== []) {
            $query->orWhere(fn (Builder $query): Builder => $query
                ->where('visibility', DocumentVisibility::Restricted->value)
                ->where(function (Builder $query) use ($access): void {
                    foreach ($access->principals as $principal) {
                        $query->orWhereJsonContains('principals', $principal);
                    }
                }));
        }

        return $query;
    }
}
