<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Handlers\CachePersistentDataHandler;
use Facebook\PersistentData\PersistentDataInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PersistentDataInterface::class, fn ($app) => $app[CachePersistentDataHandler::class]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
    }
}
