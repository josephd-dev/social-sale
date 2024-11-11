<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\Facebook;
use App\Clients\SmartCart;
use App\Models\PrivateMessage;
use Illuminate\Support\Facades\Crypt;

class SendProductReserveLinkIfUserAuthorize
{
    public function __construct(private SmartCart $smartCart, private Facebook $facebook) {}

    public function execute(Product $product, Comment $comment): void
    {
        // $isUserAuthorized = $this->smartCart->checkCustomerAuthorizeFromFacebook($comment->commenter);
        $isUserAuthorized = ['error' => true];
        if (! $isUserAuthorized['error']) {

            $productReserveLink = $this->generateProductReserveLink($product->id, $comment->id, 'reserve-product');
            $messageData = [
                'productReserveLink' => $productReserveLink,
                'message' => 'Do you want to reserve this product in your invoice?',
            ];

            $sendReserveLink = app(SendLinkInDMForReserveProduct::class, ['responseArray' => $messageData, 'product' => $product]);
            $sendReserveLink->execute($comment);
        } else {
            $this->sendPrivateMessage($comment, $this->buildPrivateMessage($comment, $product));
        }
    }

    private function generateProductReserveLink(int $productId, int $commentId, string $productReserveRoute): string
    {
        $reservationData = [
            'productId' => $productId,
            'commentId' => $commentId,
        ];

        $encryptedToken = Crypt::encryptString((string) json_encode($reservationData));

        return route($productReserveRoute, ['token' => $encryptedToken]);
    }

    private function sendPrivateMessage(Comment $comment, array $privateMessage): void
    {
        $facebookResponse = $this->facebook->sendMessage($privateMessage);
        \info('The facebook response is', $facebookResponse);
        $savedMessage = PrivateMessage::create([
            'comment_id' => $comment->id,
            'page_id' => $comment->getPageId(),
            'recipient_id' => $facebookResponse['recipient_id'],
            'message_id' => $facebookResponse['message_id'],
            'message' => $privateMessage,
        ]);

        \logger()->info('Message sent successfully.', ['comment_id' => $comment->id, 'message_id' => $savedMessage->id]);
    }

    private function buildPrivateMessage(Comment $comment, Product $product): array
    {
        $shopUrl = 'https://'.\config('services.shopify_store.name');

        return [
            'recipient' => ['comment_id' => $comment->facebook_id],
            'message' => [
                'attachment' => [
                    'type' => 'template',
                    'payload' => [
                        'template_type' => 'generic',
                        'elements' => $this->buildProductElements($product, $shopUrl),
                    ],
                ],
            ],
        ];
    }

    private function buildProductElements(Product $product, string $shopUrl): array
    {
        return [
            [
                'title' => $product->name,
                'image_url' => $product->image_url,
                'subtitle' => $product->short_description,
                'default_action' => [
                    'type' => 'web_url',
                    'url' => $shopUrl,
                    'webview_height_ratio' => 'tall',
                ],
                'buttons' => [
                    [
                        'type' => 'web_url',
                        'url' => $shopUrl.'/products/'.$product->handle,
                        'title' => 'Shop Now',
                    ],
                ],
            ],
        ];
    }
}
