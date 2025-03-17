<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\SmartCart;

class ReserveProduct
{
    public function __construct(private SmartCart $smartCartClient, private SendReplyMessage $sendReplyMessage) {}

    public function execute(array $user, Product $product, Comment $comment): void
    {
        $response = $this->smartCartClient->reserveProduct($user['sc_id'], $product->shopify_id);
        \info('Reservation response', ['response' => $response]);
        $this->sendReplyMessage->execute($user, $product, $comment, $response);
    }
}
