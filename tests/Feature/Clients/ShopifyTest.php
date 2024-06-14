<?php

namespace Tests\Feature\Clients;

use Tests\TestCase;
use App\Models\Comment;
use App\Clients\Shopify;
use App\Actions\SendMessage;
use Illuminate\Support\Facades\Http;
use JoelButcher\Facebook\Facades\Facebook;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ShopifyTest extends TestCase
{
    use RefreshDatabase;

    public function testDryRun(): void
    {
        $this->markTestSkipped("For testing only ...");
        /** @var Shopify */
        $client = \app(Shopify::class);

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

        \dd("done");
    }
}
