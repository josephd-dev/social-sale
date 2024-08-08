<?php

namespace App\Handlers;

use App\Models\Comment;
use App\Actions\SendMessage;

class HandlePageWebhook
{
    public function __construct(private SendMessage $sendMessage) {}

    public function handle(array $change)
    {
        $postId = $change['value']['post_id'] ?? null;
        if ($change['value']['item'] !== 'status') {
            \logger()->info('Ignoring non-status webhook.', ['post_id' => $postId]);

            return;
        }
        if ($change['value']['verb'] !== 'add') {
            \logger()->info('Ignoring non-add webhook', ['post_id' => $postId]);

            return;
        }
        if ($change['value']['item'] !== 'comment') {
            \logger()->info('Ignoring non-comment webhook.', ['post_id' => $postId]);

            return;
        }

        $comment = $change['value'];
        $from = $comment['from'];
        $field = $change['field'];
        $commentId = $comment['comment_id'];

        \logger()->info('Handling new comment ', ['comment_id' => $commentId, 'post_id' => $postId, 'post_type' => $field]);

        $existingComment = Comment::select('id')->where('facebook_id', $commentId)->first();
        if ($existingComment) {
            \logger()->info('Comment already exists.', ['comment_id' => $commentId]);

            return;
        }

        $comment = Comment::create([
            'facebook_user_id' => $from['id'],
            'commenter' => $from['name'],
            'facebook_id' => $comment['comment_id'],
            'post_id' => $postId,
            'post_type' => $field,
            'post_link' => $comment['post']['permalink_url'],
            'message' => $comment['message'],
            'facebook_created_at' => $comment['created_time'],
        ]);
        $pageId = \App\Models\User::first()->facebook_page_id;

        if ($comment->facebook_page_id == $pageId) {
            \logger()->info('Comment is from the page itself.', ['comment_id' => $commentId, 'post_id' => $postId]);

            return;
        }

        $referencesProduct = \App\Models\Product::query()->whereHas('tags', fn ($query) => $query->whereRaw("'$comment->message' REGEXP name"))->limit(1)->get();
        if ($referencesProduct->isEmpty()) {
            \logger()->info('Comment does not contain any products reference.', ['comment_id' => $commentId, 'post_id' => $postId]);

            return;
        }

        $this->sendMessage->execute($pageId, $comment);
    }
}
