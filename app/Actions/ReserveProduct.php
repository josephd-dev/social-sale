<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\SmartCart;

class ReserveProduct
{
    public function __construct(private SmartCart $smartCartClient, private SendReplyMessage $sendReplyMessage, private SendWaitMessage $sendWaitMessage) {}

    public function execute(array $user, Product $product, Comment $comment): void
    {
        $response = $this->smartCartClient->reserveProduct($user['sc_id'], $product->shopify_id);
        \info('The response from reserve product is', ['response' => $response]);
        if ($response['error']) {
            $hasWaitListTag = $product->tags->contains(function ($tag) {
                return str_contains(strtolower($tag->name), 'wait');
            });
            if ($hasWaitListTag) {
                $this->sendWaitMessage->execute($user, $product, $comment, $response);
            } else {
                // TODO: We'll remove this in the future when waitlist is implemented
                \info('Sending Message for product reservation confirmation');
                $this->sendReplyMessage->execute($user, $product, $comment, $response);
            }
        } else {
            \info('Sending Message for product reservation confirmation');
            $this->sendReplyMessage->execute($user, $product, $comment, $response);
        }
    }
}
