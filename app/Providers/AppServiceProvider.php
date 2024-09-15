<?php

namespace App\Providers;

use App\Events\ReserveProductComment;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use App\Listeners\ProcessReservedComment;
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
        Event::listen(
            ReserveProductComment::class,
            ProcessReservedComment::class,
        );
    }
}
