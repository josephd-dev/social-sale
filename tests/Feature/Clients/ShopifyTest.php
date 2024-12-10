<?php

namespace Tests\Feature\Clients;

use Tests\TestCase;
use App\Clients\Shopify;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ShopifyTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run(): void
    {
        // $this->markTestSkipped("For testing only ...");
        /** @var Shopify */
        $client = \app(Shopify::class);
        $product = $client->getProduct(7086038057006);
        $hasValidVariant = \array_filter($product['variants'], fn ($variant) => ! empty($variant['sku'] ?? ''));
        \dd(! $hasValidVariant);
        // $products = $client->getAllProductsWithSeoDescription();
        // // \dd($products);
        // foreach ($products as $product) {
        //     \dump($product);
        // }

        // $registeredWebhooks = $client->webhookSubscriptions();
        // foreach (\App\Http\Controllers\ShopifyWebhookController::getWebhooks() as $webhook) {
        //     // \dd(\array_search($webhook['name'], \array_column($registeredWebhooks, 'topic')));
        //     if (\array_search($webhook['name'], \array_column($registeredWebhooks, 'topic')) == false) {
        //         $client->createWebhookSubscription($webhook['name'], $webhook['callback']);
        //         \dump("{$webhook['name']} webhook registered ");
        //     }
        // }
        // foreach ($client->getAllProducts(['fields' => 'id,title,tags,handle,images']) as $product) {
        // $image = \reset($product['images']);
        // \dd($image);
        // }
        // $descripionTag = $client->getProductMetafields(6921745268782, ['key' => 'descriptioas_tag']);
        // dd(reset($descripionTag), $descripionTag);

        \dd('done');
    }
}
