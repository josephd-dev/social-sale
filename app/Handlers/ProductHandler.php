<?php

namespace App\Handlers;

use App\Models\Product;
use App\Actions\AddTags;
use App\Clients\Shopify;
use App\Actions\AddProduct;

class ProductHandler
{
    public function __construct(private Shopify $shopify, private AddProduct $addProduct, private AddTags $addTags)
    {
    }

    public function handle(string $topic, array $product)
    {
        if ($topic == 'PRODUCTS_DELETE') {
            \logger()->info('Deleting product', ['product_id' => $product['id'], 'shopify_id' => $product['shopify_id']]);
            Product::where('shopify_id', $product['id'])->delete();

            return;
        }

        if ($topic == 'PRODUCTS_CREATE') {
            \logger()->info('Creating product', ['product_id' => $product['id'], 'shopify_id' => $product['shopify_id']]);
            $this->addProduct->execute($product);

            return;
        }
        $productId = $product['id'];
        /** @var Product */
        $localProduct = Product::where('shopify_id', $productId)->first();
        if (! $product) {
            \logger()->error('Product not found when updating.', ['product_id' => $productId, 'shopify_id' => $product['shopify_id']]);

            return;
        }
        $productContainTriggerTag = \is_int(\strpos($product['tags'], 'trigger-'));
        if (! $productContainTriggerTag) {
            \logger()->info("Deleting product which doesn't contain trigger tag", ['product_id' => $productId, 'shopify_id' => $product['shopify_id']]);
            $localProduct->delete();

            return;
        }

        $shortDescription = $this->shopify->getProductMetafields($productId, ['key' => 'description_tag'])[0]['value'] ?? null;
        $imageUrl = \reset($product['images'])['src'] ?? null;
        $localProduct->update([
            'name' => $product['title'],
            'handle' => $product['handle'],
            'image_url' => $imageUrl,
            'short_description' => $shortDescription,
        ]);
        $localProduct->tags()->delete();
        $this->addTags->execute($localProduct, $product['tags']);

        \logger()->info('Updated product', ['product_id' => $productId, 'shopify_id' => $product['shopify_id']]);
    }
}
