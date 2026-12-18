<?php

declare(strict_types=1);

use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;
use RefactorCircus\Almanac\Domains\Library\Http\Controllers\CollectionController;

/**
 * With `search.guests` on, guests may list the collections and their
 * filter values, as they may search them.
 */
$guestsWelcome = static fn (RegisteredRoute $route): RegisteredRoute => config('almanac.search.guests') === true ? $route->withoutMiddleware('auth:api') : $route;

$guestsWelcome(Route::get('collections', [CollectionController::class, 'index'])->name('collections.index'));
$guestsWelcome(Route::get('collections/{collection}/filters', [CollectionController::class, 'filters'])->name('collections.filters'));
