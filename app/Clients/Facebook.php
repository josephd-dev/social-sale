<?php

namespace App\Clients;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;
use JoelButcher\Facebook\Facades\Facebook as FacebookFacade;

class Facebook
{
    private string $version = 'v20.0';

    private PendingRequest $http;

    private ?string $accessToken;

    public function __construct(private User $user)
    {
        $baseUrl = "https://graph.facebook.com/$this->version";
        $this->accessToken = $this->user->facebook_page_token;
        $this->http = Http::withHeaders([
            'Authorization' => "Bearer {$this->accessToken}",
        ])->connectTimeout(60)->timeout(60)->retry(3, 30)->throw()->baseUrl($baseUrl);
    }

    public function getAccessToken(): string
    {
        return FacebookFacade::getToken();
    }

    public function getUserFromToken(): array
    {
        return $this->http->get('/me', ['fields' => 'id,name,email,picture', 'access_token' => $this->user->facebook_user_token])->json();
    }

    public function getAuthorizedPages(): array
    {
        return $this->http->get('/me/accounts', ['access_token' => $this->user->facebook_user_token])->json();
    }

    public function subscribeWebhooks(): array
    {
        return $this->http->post("/{$this->user->facebook_page_id}/subscribed_apps", ['subscribed_fields' => 'feed,group_feed'])->json();
    }

    public function getLiveStreams(): array
    {
        return $this->http->get("/{$this->user->facebook_page_id}/live_videos")->json();
    }

    public function getComments(int $liveVideoId): array
    {
        return $this->http->get("/{$liveVideoId}/comments", ['order' => 'chronological', 'filter' => 'stream'])->json();
    }

    public function getPagePublishedPosts(int $limit): array
    {
        return $this->http->get("/{$this->user->facebook_page_id}/published_posts", ['limit' => $limit])->json();
    }

    public function getPostData(string $postId): array
    {
        return $this->http->get("/{$postId}")->json();
    }

    public function sendMessage(array $message): array
    {
        return $this->http->post("/{$this->user->facebook_page_id}/messages", $message)->json();
    }

    public function postComment(string $postId, array $data): array
    {
        return $this->http->post("/{$postId}/comments", $data)->json();
    }
}
