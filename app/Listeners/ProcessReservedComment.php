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

        $baseUrl = config('services.url');
        $apiUrl = $baseUrl.'/api/reserved-products-from-facebook';
        Http::post($apiUrl, [
            'facebook_user_id' => $comment->facebook_user_id,
            'product_shopify_id' => $product->shopify_id,
        ]);
    }
}
