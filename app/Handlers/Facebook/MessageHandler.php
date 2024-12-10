<?php

namespace App\Handlers\Facebook;

use App\Models\Comment;
use App\Models\Product;
use App\Actions\ReserveProduct;

class MessageHandler
{
    public function handle(array $message): void
    {
        if (isset($message['postback'])) {
            $this->handlePostback($message['postback']);
        }
    }

    protected function handlePostback(array $postback): void
    {
        $buttonPayload = json_decode($postback['payload']);
        if (! isset($buttonPayload->action)) {
            return;
        }
        // FIXME: We should also handle NO_ACTION
        if ($buttonPayload->action === 'YES_ACTION') {
            $comment = Comment::find($buttonPayload->commentId); // @phpstan-ignore property.notFound
            $product = Product::find($buttonPayload->productId); // @phpstan-ignore property.notFound

            // @phpstan-ignore-next-line
            $user = ['name' => $comment->commenter, 'id' => $comment->facebook_user_id, 'type' => 'messenger'];
            // @phpstan-ignore-next-line
            \app(ReserveProduct::class)->execute($user, $product, $comment);
        }
    }
}
