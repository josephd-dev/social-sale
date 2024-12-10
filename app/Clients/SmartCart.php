<?php

namespace App\Clients;

use Illuminate\Support\Facades\Http;

class SmartCart
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.smart_cart.base_url');

    }

    public function reserveProduct(string $name, int $productId): array
    {
        return Http::post("{$this->baseUrl}/api/reserve-product", ['name' => $name, 'product_id' => $productId])->json();
    }

    public function checkCustomerAuthorizeFromFacebook(string $name): array
    {
        return Http::get("{$this->baseUrl}/api/check-user-facebook-authorize/".$name.'')->json();
    }

    public static function authorizationUrl(array $params): string
    {
        $query = http_build_query($params);

        return config('services.smart_cart.facebook_authorize_url')."?{$query}";
    }
}
