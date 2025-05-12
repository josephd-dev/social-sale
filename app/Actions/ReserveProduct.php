<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\SmartCart;
use Illuminate\Support\Collection;

class ReserveProduct
{
    public function __construct(
        private SmartCart $smartCartClient,
        private SendReplyMessage $sendReplyMessage
    ) {}

    /**
     * @param  Collection<int, Product>  $products
     */
    public function execute(array $user, Collection $products, Comment $comment): void
    {
        $productResponses = $products->mapWithKeys(function (Product $product) use ($user) {
            $response = $this->smartCartClient->reserveProduct($user['sc_id'], $product->shopify_id);
            \info("Reservation response for product {$product->id}", ['response' => $response]);

            // Placeholder for future waitlist logic
            // $hasWaitListTag = $product->tags->contains(function ($tag) {
            //     return str_contains(strtolower($tag->name), 'wait');
            // });
            // if ($response['error'] && $hasWaitListTag) {
            //     $this->sendWaitMessage->execute($user, $product, $comment, $response);
            //     return;
            // }

            return [$product->id => [
                'product' => $product,
                'response' => $response,
            ]];
        })->filter(); // Remove nulls in case waitlist products are handled separately in future

        // Rebuild product list in original order
        $orderedProducts = $productResponses->pluck('product');

        // Build message details keyed by product ID
        $messageDetails = $productResponses->mapWithKeys(function ($item, $productId) {
            $response = $item['response'];

            return [$productId => [
                'error' => $response['error'] ?? false,
                'message' => $response['error']
                    ? ($response['message'] ?? 'There was an error reserving this product.')
                    : 'The product has been reserved. Please check your cart.',
            ]];
        })->toArray();

        // Send message
        $this->sendReplyMessage->execute($user, $orderedProducts, $comment, $messageDetails);
    }
}
