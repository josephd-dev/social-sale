<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\Facebook;
use App\Models\PrivateMessage;
use App\Events\ReserveProductComment;
use Illuminate\Database\Eloquent\Collection;

class SendMessage
{
    public function __construct(private Facebook $facebook) {}

    public function execute(Comment $comment): void
    {
        \logger()->info('Sending message to comment.', ['comment_id' => $comment->id]);

        if ($comment->privateMessage()->exists()) {
            \logger()->info('Private message already sent for this comment.', ['comment_id' => $comment->id]);

            return;
        }

        if ($comment->is_from_page) {
            \logger()->info('Comment is from the page itself, hence not sending DM.', ['comment_id' => $comment->id, 'post_id' => $comment->post_id]);

            // return;
        }
        $referencesInParent = false;
        if ($comment->isReplyToPage() && ($comment->messageContains('sold') || $comment->messageContains('reserve'))) {
            $referencesInParent = true;
        }

        $referencedProducts = (new \App\Queries\ProductsInComment)($referencesInParent ? $comment->parent() : $comment)
            ->limit(10)
            ->get();

        if ($referencedProducts->isEmpty()) {
            \logger()->info('Comment does not contain any products reference.', ['comment_id' => $comment->id, 'post_id' => $comment->post_id]);

            return;
        }
        $this->sendPrivateMessage($comment, $this->buildMessage($comment, $referencedProducts));

        $product = $referencedProducts->first();
        if ($comment->messageContains('reserve')) {
            event(new ReserveProductComment($comment, $product));

        } else {
            $sendProductReserveLinkIfUserAuthorize = app(SendProductReserveLinkIfUserAuthorize::class);
            $sendProductReserveLinkIfUserAuthorize->execute($product, $comment);
            info('User Not Use Reseve keywords');
        }

    }

    private function sendPrivateMessage(Comment $comment, array $message): void
    {
        info($message);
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

    /**
     * @param  \Illuminate\Database\Eloquent\Collection<int, \App\Models\Product>  $products
     */
    private function buildMessage(Comment $comment, Collection $products): array
    {
        $websiteAddress = 'https://'.\config('services.shopify_store.name');

        return [
            'recipient' => ['comment_id' => $comment->facebook_id],
            'message' => [
                'attachment' => [
                    'type' => 'template',
                    'payload' => [
                        'template_type' => 'generic',
                        'elements' => $products->map(function (Product $product) use ($websiteAddress) {
                            return [
                                'title' => $product->name,
                                'image_url' => $product->image_url,
                                'subtitle' => $product->short_description,
                                'default_action' => [
                                    'type' => 'web_url',
                                    'url' => $websiteAddress,
                                    'webview_height_ratio' => 'tall',
                                ],
                                'buttons' => [
                                    [
                                        'type' => 'web_url',
                                        'url' => $websiteAddress.'/products/'.$product->handle,
                                        'title' => 'Shop Now',
                                    ],
                                ],
                            ];
                        })->toArray(),
                    ],
                ],
            ],
        ];
    }
}
