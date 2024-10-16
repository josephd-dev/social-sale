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
        info($baseUrl);
        $this->http = Http::connectTimeout(120)->acceptJson()->timeout(120)->retry(3, 30)->throw()->baseUrl($baseUrl.'/api');
        // $this->http = Http::connectTimeout(120)->acceptJson()->timeout(120)->retry(3, 30)->throw()->baseUrl('https://cub-unified-namely.ngrok-free.app/api');

    }

    public function reserveProduct(string $name, int $productId): array
    {
        return Http::post('https://cub-unified-namely.ngrok-free.app/api/reserve-product', ['name' => $name, 'product_id' => $productId])->json();
        // info($result);

        // return $result;
        // \logger()->info('http', ['http' => $this->http]);

        // return $this->http->post('/reserve-product', ['name' => $name, 'product_id' => $productId])->json();
    }

    public function checkCustomerAuthorizeFromFacebook(string $name): array
    {
        return $this->http->get('https://cub-unified-namely.ngrok-free.app/api/check-user-facebook-authorize/'.$name.'')->json();

        // return $result;
        // \logger()->info('http', ['http' => $this->http]);

        // return $this->http->post('/reserve-product', ['name' => $name, 'product_id' => $productId])->json();
    }
}
