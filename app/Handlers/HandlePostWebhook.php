<?php

namespace App\Handlers;

use App\Models\Post;
use App\Models\User;
use App\Clients\Facebook;
use App\Events\LiveStreamUpdated;

class HandlePostWebhook
{
    public function execute(array $change): void
    {
        \logger()->info('Handling new post ', ['change' => $change]);
        $postId = $change['value']['post_id'];
        $pageId = (int) explode('_', $postId)[0];
        $itemType = $change['value']['item'];
        $data = [
            'facebook_id' => $postId,
            'message' => $change['value']['message'] ?? null,
            'post_type' => $itemType,
        ];

        $user = User::where('facebook_page_id', $pageId)->first();
        $facebookClient = new Facebook($user);
        if ($itemType === 'status') {
            $limit = 5;
            $publishedPosts = $facebookClient->getPagePublishedPosts($limit);
            foreach ($publishedPosts['data'] as $postData) {
                if ($postData['id'] == $postId) {
                    logger()->info($postData['story'] ?? 'There is no story');
                    $data['is_live'] = isset($postData['story']) && str_contains($postData['story'], 'is live now') ? true : false;
                    $data['post_type'] = $data['is_live'] == true ? 'live' : $itemType;
                    $post = Post::updateOrCreate(['facebook_id' => $postId, 'user_id' => $user->id], $data);
                    if ($data['is_live'] == true) {
                        logger()->info("Live stream started'", ['post_id' => $postId]);
                        LiveStreamUpdated::dispatch($post);
                    }
                }
            }
        }
    }
}
