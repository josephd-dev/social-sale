<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\Facebook;
use App\Models\PrivateMessage;

class SendReplyMessage
{
    public function __construct(private Facebook $facebook) {}

    public function execute(array $recipient, Product $product, Comment $comment, array $messageDetails): void
    {
        $this->sendPrivateMessage($comment, $this->buildMessage($recipient, $product, $messageDetails));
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

    private function buildMessage(array $recipient, Product $product, array $messageDetails): array
    {
        \info('Building message', ['recipient' => $recipient, 'product' => $product]);
        $element = [
            'title' => $product->name,
            'image_url' => $product->image_url,
            // 'subtitle' => $messageDetails['error'] || $messageDetails['is_wait_list'] ? $messageDetails['message'] : 'The product has been reserved. Please check your cart.',
            'subtitle' => 'The product has been reserved. Please check your cart.',
            'default_action' => [
                'type' => 'web_url',
                'url' => $product->storeUrl(),
                'webview_height_ratio' => 'tall',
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
