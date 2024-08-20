<?php

namespace App\Listeners;

use Illuminate\Support\Facades\Http;
use App\Events\ReservedCommentDetected;
use Illuminate\Contracts\Queue\ShouldQueue;

class ProcessReservedComment implements ShouldQueue
{
    /**
     * Create the event listener.
     */
    public function handle(ReservedCommentDetected $event): void
    {
        $comment = $event->comment;
        $product = $event->product;

        $baseUrl = config('services.url'); //TODO change when actual URL will be given
        $apiUrl = $baseUrl.'/api/reserved-comment';
        Http::post($apiUrl, [
            'comment' => $comment->toArray(),
            'product' => $product->toArray(),
        ]);
    }
}
