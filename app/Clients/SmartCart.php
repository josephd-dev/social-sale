<?php

namespace App\Clients;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;

class SmartCart
{
    private PendingRequest $http;

    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.smart_cart.base_url');
        // $this->http = Http::connectTimeout(120)->acceptJson()->timeout(120)->retry(3, 30)->throw()->baseUrl($baseUrl.'/api');
        // $this->http = Http::connectTimeout(120)->acceptJson()->timeout(120)->retry(3, 30)->throw()->baseUrl('https://cub-unified-namely.ngrok-free.app/api');

    }

    public function reserveProduct(string $name, int $productId): array
    {
        // \info('stp[[insertProduct');
        info($this->baseUrl);

        return Http::post("{$this->baseUrl}/api/reserve-product", ['name' => $name, 'product_id' => $productId])->json();
        // info($result);

        // return $result;
        // \logger()->info('http', ['http' => $this->http]);

        // return $this->http->post('/reserve-product', ['name' => $name, 'product_id' => $productId])->json();
    }

    public function checkCustomerAuthorizeFromFacebook(string $name): array
    {
        return $this->http->get("{$this->baseUrl}/api/check-user-facebook-authorize/".$name.'')->json();

        // return $result;
        // \logger()->info('http', ['http' => $this->http]);

        // return $this->http->post('/reserve-product', ['name' => $name, 'product_id' => $productId])->json();
    }
}
