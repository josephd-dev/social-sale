<?php

namespace App\Actions;

use App\Models\Post;
use App\Clients\Facebook;
use App\Events\LiveStreamUpdated;

class UpdateLiveStreamStatus
{
    public function execute(): void
    {
        $livePosts = Post::where('is_live', true)->where('post_type', 'live')->get();
        foreach ($livePosts as $post) {
            $user = $post->user;
            $facebookClient = new Facebook($user);
            $postData = $facebookClient->getPostData($post->facebook_id);
            if (isset($postData['story']) && str_contains($postData['story'], 'was live')) {
                $post->update(['is_live' => false]);
                logger()->info("Updated post status to 'was live'", ['post_id' => $post->facebook_id]);
                LiveStreamUpdated::dispatch($post);
            }
        }
    }
}
