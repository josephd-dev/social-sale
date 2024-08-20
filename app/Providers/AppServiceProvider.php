<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use App\Events\ReservedCommentDetected;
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
            ReservedCommentDetected::class,
            ProcessReservedComment::class,
        );
    }
}
