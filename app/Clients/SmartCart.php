<?php

namespace App\Clients;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;

class SmartCart
{
    private PendingRequest $http;

    public function __construct()
    {
        $baseUrl = config('services.smart_cart.base_url');
        $this->http = Http::connectTimeout(120)->acceptJson()->timeout(120)->retry(3, 30)->throw()->baseUrl($baseUrl.'/api');
    }

    public function reserveProduct(string $userName, int $productId): array
    {
        return $this->http->post('/reserve-product', ['facebook_user_name' => $userName, 'product_shopify_id' => $productId])->json();
    }
}
