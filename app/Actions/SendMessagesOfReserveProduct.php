<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\Facebook;
use App\Models\PrivateMessage;

class SendMessagesOfReserveProduct
{
    public function __construct(private Facebook $facebook, private array $responseArray, private Product $product, private bool $customerInteraction) {}

    public function execute(Comment $comment): void
    {
        \logger()->info('Sending message to comment from reserve.', ['comment_id' => $comment->id]);

        $this->sendPrivateMessage($comment, $this->buildMessage($comment));
    }

    private function sendPrivateMessage(Comment $comment, array $message): void
    {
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

        if (isset($this->responseArray['data'])) {
            $facebookAuthorizeUrl = config('services.smart_cart.facebook_authorize_url');
            $variant = $this->product->variants()->first();
            $authorizedLink = "{$facebookAuthorizeUrl}?name={$comment->commenter}&product={$this->product->shopify_id}&variant={$variant->shopify_id}";
            $element['buttons'] = [
                [
                    'type' => 'web_url',
                    'url' => $authorizedLink,
                    'title' => 'Click Here',
                ],
            ];
        }
        $recipient = ['comment_id' => $comment->facebook_id];
        if ($this->customerInteraction) {
            $recipient = ['id' => $comment->facebook_user_id];
        }

        return [
            'recipient' => $recipient,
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
