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
        // $this->smartCartClient->reserveProduct($user['name'], $product->shopify_id);

        $this->sendReplyMessage->execute($user, 'Product reserved successfully.', $comment);
    }
}
