<?php

namespace App\Providers;

use App\Models\Book;
use App\Models\Copy;
use App\Observers\CatalogObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Book::observe(CatalogObserver::class);
        Copy::observe(CatalogObserver::class);
        foreach ([
            \App\Models\Owner::class,\App\Models\Location::class,\App\Models\Shelf::class,
            \App\Models\Classification::class,\App\Models\Person::class,\App\Models\Keyword::class,
            \App\Models\LibraryCollection::class,\App\Models\DigitalMedium::class,
        ] as $model) $model::observe(CatalogObserver::class);
    }
}
