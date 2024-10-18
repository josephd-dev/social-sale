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

    }

    public function reserveProduct(string $name, int $productId): array
    {
        // \info('stp[[insertProduct');
        info($this->baseUrl);

        return Http::post("{$this->baseUrl}/api/reserve-product", ['name' => $name, 'product_id' => $productId])->json();
    }

    public function checkCustomerAuthorizeFromFacebook(string $name): array
    {
        return $this->http->get("{$this->baseUrl}/api/check-user-facebook-authorize/".$name.'')->json();
    }
}
