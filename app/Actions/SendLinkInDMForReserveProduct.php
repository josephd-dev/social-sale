<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\Facebook;
use App\Models\PrivateMessage;

class SendLinkInDMForReserveProduct
{
    public function __construct(private Facebook $facebook, private array $responseArray, private Product $product) {}

    public function execute(Comment $comment): void
    {
        \logger()->info('Sending Link for reserve Product', ['comment_id' => $comment->id]);

        $this->sendPrivateMessage($comment, $this->buildMessage($comment));
    }

    private function sendPrivateMessage(Comment $comment, array $message): void
    {
        info($message);
        $messageRes = $this->facebook->sendMessage($message);
        \logger()->info('Message resonse', ['response' => $messageRes]);
        $message = PrivateMessage::create([
            'comment_id' => $comment->id,
            'page_id' => $comment->getPageId(),
            'recipient_id' => $messageRes['recipient_id'],
            'message_id' => $messageRes['message_id'],
            'message' => $message,
        ]);

        \logger()->info('Message sent successfully.', ['comment_id' => $comment->id, 'message_id' => $message->id]);
    }

    private function buildMessage(Comment $comment): array
    {
        $websiteAddress = 'https://'.\config('services.shopify_store.name').'/products/'.$this->product->handle;

        $element = [
            'title' => $this->product->name,
            'image_url' => $this->product->image_url,
            'subtitle' => $this->responseArray['message'],
            'default_action' => [
                'type' => 'web_url',
                'url' => $websiteAddress,
                'webview_height_ratio' => 'tall',
            ],
        ];

        // Add the "Yes" and "No" buttons
        $element['buttons'] = [
            [
                'type' => 'postback',
                'title' => 'Yes',
                'payload' => json_encode([
                    'action' => 'YES_ACTION',   // Action type
                    'productId' => $this->product->id,  // Include productId
                    'commentId' => $comment->id,  // Include commentId
                ]),
            ],
            [
                'type' => 'postback',
                'title' => 'No',
                'payload' => json_encode([
                    'action' => 'NO_ACTION',    // Action type
                    'productId' => $this->product->id,  // Include productId
                    'commentId' => $comment->id,  // Include commentId
                ]),
            ],
        ];

        // If the product reserve link is available, add an additional "Click Here" button
        // if (isset($this->responseArray['productReserveLink'])) {
        //     $element['buttons'][] = [
        //         'type' => 'web_url',
        //         'url' => $this->responseArray['productReserveLink'],
        //         'title' => 'Click Here',
        //     ];
        // }

        return [
            'recipient' => ['comment_id' => $comment->facebook_id],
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
