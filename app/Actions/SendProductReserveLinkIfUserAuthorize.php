<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\SmartCart;
use Illuminate\Support\Facades\Crypt;

class SendProductReserveLinkIfUserAuthorize
{
    public function __construct(private SmartCart $smartCart) {}

    public function execute(Product $product, Comment $comment): void
    {
        $response = $this->smartCart->checkCustomerAuthorizeFromFacebook($comment->commenter);
        if (! $response['error']) {

            $productReserveLink = $this->generateProductReserveLink($product->id, $comment->id, 'reserve-product');
            $responseArray = [
                'productReserveLink' => $productReserveLink,
                'message' => 'Do you want to reserve this product in your invoice',
            ];

            $sendLinkInDMForReserveProduct = app(SendLinkInDMForReserveProduct::class, ['responseArray' => $responseArray, 'product' => $product]);
            $sendLinkInDMForReserveProduct->execute($comment);
        }
    }

    private function generateProductReserveLink(int $productId, int $commentId, string $productReserveRoute): string
    {
        $data = [
            'productId' => $productId,
            'commentId' => $commentId,
        ];

        $token = Crypt::encryptString(json_encode($data));

        $reserveLink = route($productReserveRoute, ['token' => $token]);

        return $reserveLink;
    }
}
