<?php

use App\Http\Controllers\{AuthController, BookController, BookMetadataController, CatalogSettingsController, CatalogExportController, CopyController, ReadingController, ShelfController, TrashController};
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::get('/classifications', [\App\Http\Controllers\ClassificationController::class,'index'])->name('classifications.index');
    Route::post('/classifications', [\App\Http\Controllers\ClassificationController::class,'store'])->name('classifications.store');
    Route::put('/classifications/{classification}', [\App\Http\Controllers\ClassificationController::class,'update'])->name('classifications.update');
    Route::delete('/classifications/{classification}', [\App\Http\Controllers\ClassificationController::class,'destroy'])->name('classifications.destroy');
    Route::get('/dashboard', \App\Http\Controllers\LibraryDashboardController::class)->name('dashboard');
    Route::get('/collections', [\App\Http\Controllers\LibraryCollectionController::class,'index'])->name('collections.index');
    Route::post('/collections', [\App\Http\Controllers\LibraryCollectionController::class,'store'])->name('collections.store');
    Route::get('/collections/{collection}', [\App\Http\Controllers\LibraryCollectionController::class,'show'])->name('collections.show');
    Route::post('/collections/{collection}/books', [\App\Http\Controllers\LibraryCollectionController::class,'attach'])->name('collections.attach');
    Route::delete('/collections/{collection}/books/{book}', [\App\Http\Controllers\LibraryCollectionController::class,'detach'])->name('collections.detach');
    Route::get('/authorities/search', [\App\Http\Controllers\AuthorityController::class,'search'])->middleware('throttle:15,1')->name('authorities.search');
    Route::put('/collections/{collection}', [\App\Http\Controllers\LibraryCollectionController::class,'update'])->name('collections.update');
    Route::delete('/collections/{collection}', [\App\Http\Controllers\LibraryCollectionController::class,'destroy'])->name('collections.destroy');
    Route::get('/authorities', [\App\Http\Controllers\AuthorityController::class,'index'])->name('authorities.index');
    Route::get('/authorities/people/{person}', [\App\Http\Controllers\AuthorityController::class,'show'])->name('authorities.show');
    Route::put('/authorities/people/{person}', [\App\Http\Controllers\AuthorityController::class,'save'])->name('authorities.save');
    Route::post('/authorities/people/{person}/merge', [\App\Http\Controllers\AuthorityController::class,'merge'])->name('authorities.merge');
    Route::put('/authorities/keywords/{keyword}', [\App\Http\Controllers\AuthorityController::class,'keyword'])->name('authorities.keyword');
    Route::get('/export/catalog.csv', [CatalogExportController::class, 'download'])->name('catalog.export');
    Route::get('/settings/catalog', [CatalogSettingsController::class, 'index'])->name('settings.catalog');
    Route::post('/settings/catalog/{type}', [CatalogSettingsController::class, 'save'])->name('settings.store');
    Route::put('/settings/catalog/{type}/{id}', [CatalogSettingsController::class, 'save'])->whereNumber('id')->name('settings.update');
    Route::post('/settings/keywords/{keyword}/merge', [CatalogSettingsController::class, 'mergeKeywords'])->name('settings.keywords.merge');
    Route::delete('/settings/keywords/{keyword}', [CatalogSettingsController::class, 'destroyKeyword'])->name('settings.keywords.destroy');

    Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
    Route::post('/trash/books/{id}/restore', [TrashController::class, 'restoreBook'])->whereNumber('id')->name('trash.books.restore');
    Route::post('/trash/copies/{id}/restore', [TrashController::class, 'restoreCopy'])->whereNumber('id')->name('trash.copies.restore');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/books', [BookController::class, 'index'])->name('books.index');
    Route::get('/books/metadata/lookup', [BookMetadataController::class, 'lookup'])->middleware('throttle:10,1')->name('books.metadata.lookup');
    Route::get('/books/create', [BookController::class, 'create'])->name('books.create');
    Route::post('/books', [BookController::class, 'store'])->name('books.store');
    Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');
    Route::get('/books/{book}/edit', [BookController::class, 'edit'])->name('books.edit');
    Route::put('/books/{book}', [BookController::class, 'update'])->name('books.update');
    Route::delete('/books/{book}', [BookController::class, 'destroy'])->name('books.destroy');

    Route::post('/books/{book}/copies', [CopyController::class, 'store'])->name('copies.store');
    Route::put('/copies/{copy}', [CopyController::class, 'update'])->name('copies.update');
    Route::delete('/copies/{copy}', [CopyController::class, 'destroy'])->name('copies.destroy');

    Route::put('/books/{book}/reading', [ReadingController::class, 'status'])->name('reading.status');
    Route::post('/books/{book}/annotations', [ReadingController::class, 'annotate'])->name('annotations.store');
    Route::put('/annotations/{annotation}', [ReadingController::class, 'updateAnnotation'])->name('annotations.update');
    Route::delete('/annotations/{annotation}', [ReadingController::class, 'destroyAnnotation'])->name('annotations.destroy');

    Route::post('/shelves', [ShelfController::class, 'store'])->name('shelves.store');
});
