<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\Facebook;
use App\Models\PrivateMessage;
use Illuminate\Support\Collection;

class PromptReserveProduct
{
    public function __construct(private Facebook $facebook) {}

    /**
     * @param  Collection<int, Product>  $products
     */
    public function execute(array $recipient, Collection $products, Comment $comment): void
    {
        $message = $products->count() > 1
            ? $this->buildCarouselMessage($recipient, $products, $comment)
            : $this->buildSingleProductMessage($recipient, $products->first(), $comment);
        $this->sendPrivateMessage($comment, $message);
    }

    private function sendPrivateMessage(Comment $comment, array $message): void
    {
        $messageRes = $this->facebook->sendMessage($message);
        $message = PrivateMessage::create([
            'comment_id' => $comment->id,
            'page_id' => $comment->getPageId(),
            'recipient_id' => $messageRes['recipient_id'],
            'message_id' => $messageRes['message_id'],
            'message' => $message,
        ]);

        \logger()->info('Message sent successfully.', ['comment_id' => $comment->id, 'message_id' => $message->id]);
    }

    private function buildSingleProductMessage(array $recipient, Product $product, Comment $comment): array
    {
        \info('Building single product message.', ['comment_id' => $comment->id]);
        $options = [
            ['title' => 'Yes', 'action' => 'YES_ACTION'],
            ['title' => 'No', 'action' => 'NO_ACTION'],
        ];
        $element = [
            'title' => $product->name,
            'image_url' => $product->image_url,
            'subtitle' => 'Do you want to reserve this product in your invoice?',
            'default_action' => [
                'type' => 'web_url',
                'url' => $product->storeUrl(),
                'webview_height_ratio' => 'tall',
            ],
            'buttons' => array_map(function ($option) use ($product, $comment) {
                return [
                    'type' => 'postback',
                    'title' => $option['title'],
                    'payload' => json_encode([
                        'action' => $option['action'],
                        'productId' => $product->id,
                        'commentId' => $comment->id,
                    ]),
                ];
            }, $options),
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

    /**
     * @param  Collection<int, Product>  $products
     */
    private function buildCarouselMessage(array $recipient, Collection $products, Comment $comment): array
    {
        \info('Building carousel message for multiple products.', ['comment_id' => $comment->id]);
        $elements = $products->map(function (Product $product) use ($comment) {
            return [
                'title' => $product->name,
                'image_url' => $product->image_url,
                'subtitle' => 'Check out this product.',
                'default_action' => [
                    'type' => 'web_url',
                    'url' => $product->storeUrl(),
                    'webview_height_ratio' => 'tall',
                ],
                'buttons' => [
                    [
                        'type' => 'web_url',
                        'url' => $product->storeUrl(),
                        'title' => 'View Product',
                    ],
                    [
                        'type' => 'postback',
                        'title' => 'Reserve',
                        'payload' => json_encode([
                            'action' => 'RESERVE_PRODUCT',
                            'productId' => $product->id,
                            'commentId' => $comment->id,
                        ]),
                    ],
                ],
            ];
        })->toArray();

        return [
            'recipient' => $recipient['type'] == 'commenter' ? ['comment_id' => $recipient['id']] : ['id' => $recipient['id']],
            'message' => [
                'attachment' => [
                    'type' => 'template',
                    'payload' => [
                        'template_type' => 'generic',
                        'elements' => $elements,
                    ],
                ],
            ],
        ];
    }
}
