<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Almanac\Domains\Eval\Http\Controllers\EvalController;

Route::get('evals', [EvalController::class, 'index'])->name('evals.index');
Route::post('evals', [EvalController::class, 'store'])->name('evals.store');
Route::post('evals/{set}/runs', [EvalController::class, 'run'])->name('evals.runs.store');
Route::get('evals/{set}/runs', [EvalController::class, 'runs'])->name('evals.runs.index');
Route::put('evals/{set}/judgments', [EvalController::class, 'judge'])->name('evals.judgments');
