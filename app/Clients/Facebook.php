<?php

namespace App\Clients;

use Iterator;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;

class Facebook
{
    private string $version = "2024-04";
    private PendingRequest $http;


    public function __construct()
    {
        $storeConfig = \config('services.shopify_store');
        $baseUrl = 'https://' . $storeConfig['name'] . "/admin/api/{$this->version}";

        $this->http = Http::withHeaders([
            'X-Shopify-Access-Token' => $storeConfig['access_token']
        ])->acceptJson()->connectTimeout(60)->timeout(60)->retry(3, 30)->throw()->baseUrl($baseUrl);
    }
}
