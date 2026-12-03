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
    }
}
