<?php

use App\Http\Controllers\{AuthController, BookController, BookMetadataController, CatalogSettingsController, CatalogExportController, CopyController, ReadingController, ShelfController, TrashController};
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::get('/labels', [\App\Http\Controllers\MediaLabelController::class,'index'])->name('labels.index');
    Route::get('/scan-phone',[\App\Http\Controllers\ScanPairController::class,'phone'])->name('scan.phone');
    Route::prefix('scan-pair')->middleware('throttle:120,1')->group(function(){
        foreach(['create'=>'create','connect'=>'connect','send'=>'send','poll'=>'poll','ack'=>'acknowledge','close'=>'close','phone-status'=>'phoneStatus'] as $path=>$method){
            Route::post('/'.$path,[\App\Http\Controllers\ScanPairController::class,$method]);
        }
    });
    Route::get('/settings/system', [\App\Http\Controllers\SystemHealthController::class,'index'])->name('system.health');
    Route::get('/activity', [\App\Http\Controllers\ActivityController::class,'index'])->name('activity.index');
    Route::post('/books/{book}/media', [\App\Http\Controllers\DigitalMediaController::class,'store'])->name('media.store');
    Route::get('/media/{medium}', [\App\Http\Controllers\DigitalMediaController::class,'download'])->name('media.download');
    Route::delete('/media/{medium}', [\App\Http\Controllers\DigitalMediaController::class,'destroy'])->name('media.destroy');
    Route::post('/media/{medium}/restore', [\App\Http\Controllers\DigitalMediaController::class,'restore'])->whereNumber('medium')->name('media.restore');
    Route::get('/profile', [\App\Http\Controllers\PersonalSettingsController::class,'index'])->name('profile.index');
    Route::put('/profile', [\App\Http\Controllers\PersonalSettingsController::class,'update'])->name('profile.update');
    Route::put('/profile/password', [\App\Http\Controllers\PersonalSettingsController::class,'password'])->middleware('throttle:6,1')->name('profile.password');
    Route::post('/searches', [\App\Http\Controllers\SavedSearchController::class,'store'])->name('searches.store');
    Route::delete('/searches/{search}', [\App\Http\Controllers\SavedSearchController::class,'destroy'])->whereNumber('search')->name('searches.destroy');
    Route::get('/loans', [\App\Http\Controllers\LibraryOperationsController::class,'loans'])->name('loans.index');
    Route::post('/loans', [\App\Http\Controllers\LibraryOperationsController::class,'lend'])->name('loans.store');
    Route::post('/loans/{loan}/return', [\App\Http\Controllers\LibraryOperationsController::class,'returnLoan'])->whereNumber('loan')->name('loans.return');
    Route::get('/inventory', [\App\Http\Controllers\LibraryOperationsController::class,'inventories'])->name('inventory.index');
    Route::post('/inventory', [\App\Http\Controllers\LibraryOperationsController::class,'startInventory'])->name('inventory.store');
    Route::get('/inventory/{session}', [\App\Http\Controllers\LibraryOperationsController::class,'inventory'])->whereNumber('session')->name('inventory.show');
    Route::post('/inventory/{session}/mark', [\App\Http\Controllers\LibraryOperationsController::class,'mark'])->whereNumber('session')->name('inventory.mark');
    Route::post('/inventory/{session}/close', [\App\Http\Controllers\LibraryOperationsController::class,'closeInventory'])->whereNumber('session')->name('inventory.close');
    Route::get('/wishes', [\App\Http\Controllers\LibraryOperationsController::class,'wishes'])->name('wishes.index');
    Route::post('/wishes', [\App\Http\Controllers\LibraryOperationsController::class,'wish'])->name('wishes.store');
    Route::post('/wishes/{wish}/fulfill', [\App\Http\Controllers\LibraryOperationsController::class,'fulfill'])->whereNumber('wish')->name('wishes.fulfill');
    Route::delete('/wishes/{wish}', [\App\Http\Controllers\LibraryOperationsController::class,'deleteWish'])->whereNumber('wish')->name('wishes.destroy');
    Route::get('/citations/{format}/{book?}', [\App\Http\Controllers\CitationExportController::class,'download'])->whereIn('format',['bib','ris'])->name('citations.download');
    Route::get('/imports', [\App\Http\Controllers\BulkImportController::class,'index'])->name('imports.index');
    Route::post('/imports/preview', [\App\Http\Controllers\BulkImportController::class,'preview'])->middleware('throttle:5,1')->name('imports.preview');
    Route::post('/imports/commit', [\App\Http\Controllers\BulkImportController::class,'commit'])->name('imports.commit');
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
