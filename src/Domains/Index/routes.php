<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Almanac\Domains\Index\Http\Controllers\GenerationController;

Route::get('generations', [GenerationController::class, 'index'])->name('generations.index');
Route::post('generations', [GenerationController::class, 'store'])->name('generations.store');
Route::post('generations/compare', [GenerationController::class, 'compare'])->name('generations.compare');
Route::post('generations/{generation}/point', [GenerationController::class, 'point'])->name('generations.point');
Route::post('generations/{generation}/retire', [GenerationController::class, 'retire'])->name('generations.retire');
