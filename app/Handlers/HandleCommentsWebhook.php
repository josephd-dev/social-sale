<?php

namespace App\Handlers;

use App\Models\Comment;
use App\Models\Product;
use App\Actions\SendMessage;
use App\Events\CommentPosted;
use App\Events\ReservedCommentDetected;

class HandleCommentsWebhook
{
    public function __construct(private SendMessage $sendMessage) {}

    public function execute(array $change): void
    {
        $postId = $change['value']['post_id'] ?? null;
        $parentId = $change['value']['parent_id'] ?? null;
        $commentId = $change['value']['comment_id'];
        $from = $change['value']['from'];
        $field = $change['field'];
        \logger()->info('Handling new comment ', ['comment_id' => $commentId, 'post_id' => $postId, 'post_type' => $field]);

        $pageId = (int) explode('_', $postId)[0];
        $isFromPage = $from['id'] == $pageId;

        $comment = Comment::updateOrCreate(
            ['facebook_id' => $commentId],
            [
                'facebook_user_id' => $from['id'],
                'commenter' => $from['name'],
                'post_id' => $postId,
                'parent_id' => $parentId,
                'post_type' => $field,
                'post_link' => $change['value']['post']['permalink_url'],
                'message' => $change['value']['message'],
                'facebook_created_at' => $change['value']['created_time'],
                'is_from_page' => $isFromPage,
            ]);
        CommentPosted::dispatch($comment);
        if ($isFromPage) {
            \logger()->info('Comment is from the page itself.', ['comment_id' => $commentId, 'post_id' => $postId]);

            return;
        }

        if ($comment->isReplyToPage() && str_contains(strtolower($comment->message), 'sold')) {
            $this->sendMessage->execute($pageId, $comment);

            return;
        }

        // Check if the comment references any product
        $referencesProduct = Product::query()->whereHas('tags', function ($query) use ($comment) {
            $query->whereRaw('? LIKE CONCAT("%", name, "%")', [$comment->message]);
        })->limit(1)->get();

        if ($referencesProduct->isEmpty()) {
            \logger()->info('Comment does not contain any products reference.', ['comment_id' => $commentId, 'post_id' => $postId]);

            return;
        }
        if (str_contains(strtolower($comment->message), 'reserve')) {
            $product = $referencesProduct->first();
            event(new ReservedCommentDetected($comment, $product));
        }
        $this->sendMessage->execute($pageId, $comment);
    }
}
