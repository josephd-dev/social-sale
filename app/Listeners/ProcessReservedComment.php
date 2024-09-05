<?php

namespace App\Listeners;

use Illuminate\Support\Facades\Http;
use App\Events\ReserveProductComment;
use Illuminate\Contracts\Queue\ShouldQueue;

class ProcessReservedComment implements ShouldQueue
{
    /**
     * Create the event listener.
     */
    public function handle(ReserveProductComment $event): void
    {
        $comment = $event->comment;
        $product = $event->product;

        $baseUrl = config('services.smart_cart.base_url');

        $res = Http::timeout(120)->connectTimeout(120)->retry(3)->post($baseUrl.'/api/reserved-comment', [
            'user_id' => $comment->facebook_user_id,
            'product_id' => $product->shopify_id,
        ]);

        if ($res->successful()) {
            \logger()->info('Reserved comment processed.', ['comment_id' => $comment->id, 'product_id' => $product->shopify_id]);
        } else {
            \logger()->error('Failed to process reserved comment.', ['comment_id' => $comment->id, 'product_id' => $product->shopify_id]);
        }
    }
}
