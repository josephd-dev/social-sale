<?php

namespace App\Listeners;

use App\Clients\SmartCart;
use App\Events\ReserveProductComment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Client\RequestException;
use App\Actions\SendMessagesOfReserveProduct;

class ProcessReservedComment implements ShouldQueue
{
    public function __construct(private SmartCart $smartCart) {}

    public function handle(ReserveProductComment $event): void
    {
        $comment = $event->comment;
        $product = $event->product;
        $customerInteraction = $event->customerInteraction;

        // try {
        $res = $this->smartCart->reserveProduct($comment->commenter, $product->shopify_id);
        info($res);
        $sendMessagesOfReserveProduct = app(SendMessagesOfReserveProduct::class, ['responseArray' => $res, 'product' => $product, 'customerInteraction' => $customerInteraction]);
        $sendMessagesOfReserveProduct->execute($comment);
        info('from reserve api');

        \logger()->info('Product reserved', ['comment' => $comment->id, 'product' => $product->id, 'response' => $res]);

        //     return;
        // } catch (RequestException $e) {
        //     \logger()->info('Failed to reserve product, user not found', ['comment' => $comment->id, 'product' => $product->id, 'res' => $e->response->body()]);
        // }

    }
}
