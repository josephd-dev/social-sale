<?php

namespace App\Listeners;

use App\Clients\SmartCart;
use App\Events\ReserveProductComment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Client\RequestException;

class ProcessReservedComment implements ShouldQueue
{
    public function __construct(private SmartCart $smartCart) {}

    public function handle(ReserveProductComment $event): void
    {
        $comment = $event->comment;
        $product = $event->product;

        for ($i = 0; $i < 2; $i++) {
            try {
                $res = $this->smartCart->reserveProduct($comment->facebook_user_id, $product->shopify_id);
                \logger()->info('Product reserved', ['comment' => $comment->id, 'product' => $product->id, 'response' => $res]);

                return;
            } catch (RequestException $e) {
                if ($e->response->json('errors.facebook_user_id', null)) {
                    continue;
                }
            }
        }

        \logger()->info('Failed to reserve product, user not found', ['comment' => $comment->id, 'product' => $product->id]);

    }
}
