<?php

namespace App\Actions;

use App\Models\Comment;
use App\Clients\SmartCart;

class CoordinateMessage
{
    public function __construct(private SmartCart $smartCartClient) {}

    public function execute(Comment $comment): void
    {
        \logger()->info('Sending message to comment.', ['comment_id' => $comment->id]);

        if ($comment->privateMessage()->exists()) {
            \logger()->info('Private message already sent for this comment.', ['comment_id' => $comment->id]);

            return;
        }

        if ($comment->is_from_page) {
            \logger()->info('Comment is from the page itself, hence not sending DM.', ['comment_id' => $comment->id, 'post_id' => $comment->post_id]);

            return;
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

        $product = $referencedProducts->first();
        $commenter = $comment->commenter;
        $isAuthorized = $this->smartCartClient->checkCustomerAuthorizeFromFacebook($commenter);
        $user = ['name' => $commenter, 'id' => $comment->facebook_id, 'type' => 'commenter'];
        $isAuthorized = false;
        if ($isAuthorized) {

            if ($comment->messageContains('reserve')) {
                \app(ReserveProduct::class)->execute($user, $product, $comment);
            } else {
                \app(PromptReserveProduct::class)->execute($user, $product, $comment);
            }
        } else {
            if ($comment->messageContains('reserve')) {
                \app(PromptAuthorizationAndReserveProduct::class)->execute($user, $product, $comment);
            } else {
                \app(ProductMessage::class)->execute($user, $product, $comment);
            }
        }
    }
}
