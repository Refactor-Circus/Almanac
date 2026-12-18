<?php

declare(strict_types=1);

use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;
use RefactorCircus\Almanac\Domains\Search\Http\Controllers\SearchController;

/**
 * With `search.guests` on, searching, retrieving and reading drop `auth:api`:
 * guests read `public` documents, and a signed-in caller is still read from
 * the `api` guard.
 */
$guestsWelcome = static fn (RegisteredRoute $route): RegisteredRoute => config('almanac.search.guests') === true ? $route->withoutMiddleware('auth:api') : $route;

$guestsWelcome(Route::post('search', [SearchController::class, 'search'])->name('search'));
$guestsWelcome(Route::post('retrieve', [SearchController::class, 'retrieve'])->name('retrieve'));
$guestsWelcome(Route::get('chunks/{chunk}', [SearchController::class, 'chunk'])->name('chunks.show'));
$guestsWelcome(Route::get('documents/{document}/pages/{page}', [SearchController::class, 'page'])->whereNumber('page')->name('documents.pages.show'));
