<?php

namespace App\Clients;

use App\Models\User;
use Illuminate\Support\Facades\Http;

class Facebook
{
    protected $http;

    public function __construct(User $user)
    {
        $this->http = Http::withHeaders([
            'Authorization' => "Bearer {$user->facebook_user_token}",
        ])->baseUrl('https://graph.facebook.com/v20.0');
    }

    public function getUserFromToken($accessToken)
    {
        return $this->http->get('/me', ['fields' => 'id,name,email,picture', 'access_token' => $accessToken])->json();
    }

    public function getAuthorizedPages($accessToken)
    {
        return $this->http->get('/me/accounts', ['access_token' => $accessToken])->json();
    }

    public function subscribeWebhooks($pageId, $pageToken)
    {
        return $this->http->post("/{$pageId}/subscribed_apps", ['subscribed_fields' => 'feed,group_feed', 'access_token' => $pageToken])->json();
    }

    public function getLiveStreams($pageId, $accessToken)
    {
        return $this->http->get("/{$pageId}/live_videos", ['access_token' => $accessToken])->json();
    }

    public function getComments($liveVideoId, $accessToken)
    {
        return $this->http->get("/{$liveVideoId}/comments", ['access_token' => $accessToken, 'order' => 'chronological', 'filter' => 'stream'])->json();
    }

    public function getPagePosts($pageId, $limit, $accessToken)
    {
        return $this->http->get("/{$pageId}/published_posts", ['access_token' => $accessToken, 'limit' => $limit])->json();
    }
}
