<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\Facebook;
use App\Clients\SmartCart;
use App\Models\PrivateMessage;

class PromptAuthorizationAndReserveProduct
{
    public function __construct(private Facebook $facebook) {}

    public function execute(array $user, Product $product, Comment $comment): void
    {
        \logger()->info('Sending message to comment from reserve.', ['comment_id' => $comment->id]);

        $this->sendPrivateMessage($comment, $this->buildMessage($user, $product, $comment));
    }

    private function sendPrivateMessage(Comment $comment, array $message): void
    {
        $messageRes = $this->facebook->sendMessage($message);
        \logger()->info('Message response', ['response' => $messageRes]);
        $message = PrivateMessage::create([
            'comment_id' => $comment->id,
            'page_id' => $comment->getPageId(),
            'recipient_id' => $messageRes['recipient_id'],
            'message_id' => $messageRes['message_id'],
            'message' => $message,
        ]);

        \logger()->info('Message sent successfully.', ['comment_id' => $comment->id, 'message_id' => $message->id]);
    }

    private function buildMessage(array $recipient, Product $product, Comment $comment): array
    {
        $element = [
            'title' => $product->name,
            'image_url' => $product->image_url,
            'subtitle' => 'Click the button below to authorize with us and reserve the product.',
            'default_action' => [
                'type' => 'web_url',
                'url' => $product->storeUrl(),
                'webview_height_ratio' => 'tall',
            ],
        ];
        $variant = $product->variants()->first();
        $element['buttons'] = [
            [
                'type' => 'web_url',
                'url' => SmartCart::authorizationUrl(['name' => $comment->commenter, 'product' => $product->shopify_id, 'variant' => $variant->shopify_id]),
                'title' => 'Click Here',
            ],
        ];

        return [
            'recipient' => $recipient['type'] == 'commenter' ? ['comment_id' => $recipient['id']] : ['id' => $recipient['id']],
            'message' => [
                'attachment' => [
                    'type' => 'template',
                    'payload' => [
                        'template_type' => 'generic',
                        'elements' => [$element],
                    ],
                ],
            ],
        ];

    }
}
