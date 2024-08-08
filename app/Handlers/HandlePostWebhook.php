<?php

namespace App\Handlers;

use App\Models\Post;
use App\Models\User;
use App\Clients\Facebook;

class HandlePostWebhook
{
    public function execute(array $change): void
    {
        $postId = $change['value']['post_id'];
        $pageId = (int) explode('_', $postId)[0];
        $itemType = $change['value']['item'];
        $data = [
            'facebook_id' => $postId,
            'message' => $change['value']['message'] ?? null,
            'link' => $change['value']['link'] ?? null,
            'status' => null,
            'post_type' => $itemType,
        ];

        $user = User::where('facebook_page_id', $pageId)->first();
        $facebookClient = new Facebook($user);
        if ($itemType === 'status') {
            $limit = 5;
            $publishedPosts = $facebookClient->getPagePosts($pageId, $limit, $user->facebook_page_token);
            foreach ($publishedPosts['data'] as $postData) {
                if ($postData['id'] == $postId) {
                    logger()->info($postData['story'] ?? 'There is no story');
                    $data['status'] = isset($postData['story']) && str_contains($postData['story'], 'is live now') ? 'live' : (isset($postData['story']) ? 'not_live' : null);
                    Post::updateOrCreate(['facebook_id' => $postId], $data);
                }
            }
        }
    }
}
