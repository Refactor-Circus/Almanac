<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Almanac\Domains\Document\Http\Controllers\DocumentController;

Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
Route::get('documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
Route::patch('documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
Route::post('documents/{document}/withdraw', [DocumentController::class, 'withdraw'])->name('documents.withdraw');
Route::post('documents/{document}/ingest', [DocumentController::class, 'ingest'])->name('documents.ingest');
Route::delete('documents/{document}/purge', [DocumentController::class, 'purge'])->name('documents.purge');
Route::get('documents/{document}/versions', [DocumentController::class, 'versions'])->name('documents.versions');
Route::get('documents/{document}/chunks', [DocumentController::class, 'chunks'])->name('documents.chunks');
