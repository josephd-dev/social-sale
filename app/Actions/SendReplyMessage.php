<?php

namespace App\Actions;

use App\Models\Comment;
use App\Clients\Facebook;
use App\Models\PrivateMessage;

class SendReplyMessage
{
    public function __construct(private Facebook $facebook) {}

    public function execute(array $recipient, Product $product, Comment $comment): void
    {
        $this->sendPrivateMessage($comment, $this->buildMessage($recipient, $product));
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

    private function buildMessage(array $recipient, Product $product): array
    {
        return [
            'recipient' => $recipient['type'] == 'commenter' ? ['comment_id' => $recipient['id']] : ['id' => $recipient['id']],
            'messaging_type' => 'RESPONSE',
            'message' => [
                'attachment' => [
                    'type' => 'template',
                    'payload' => [
                        'template_type' => 'button',
                        'text' => "The product has been reserved. Please check your cart.",
                        'buttons' => [
                            [
                                'type' => 'web_url',
                                'url' => $product->image_url,
                                'title' => $product->name,
                                'webview_height_ratio' => 'tall',
                                'webview_share_button' => 'hide',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
