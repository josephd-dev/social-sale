<?php

namespace App\Actions;

use App\Models\Product;
use App\Clients\Shopify;

class AddProduct
{
    public function __construct(private Shopify $shopify, private AddTags $addTags, private AddVariants $addVariants) {}

    public function execute(array $product): void
    {
        $productId = $product['id'];
        $shortDescription = $this->shopify->getProductMetafields($productId, ['key' => 'description_tag'])[0]['value'] ?? null;
        $imageUrl = \reset($product['images'])['src'] ?? null;
        $variants = $product['variants'];

        $productContainTriggerTag = \is_int(\strpos($product['tags'], 'trigger-'));
        $hasValidVariant = \array_filter($variants, fn ($variant) => ! empty($variant['sku'] ?? ''));
        if (! $productContainTriggerTag && ! $hasValidVariant) {
            return;
        }

        logger()->info('Storing shopify products...');
        $localProduct = Product::updateOrCreate(
            ['shopify_id' => $productId],
            [
                'name' => $product['title'],
                'handle' => $product['handle'],
                'image_url' => $imageUrl,
                'short_description' => $shortDescription,
            ]
        );

        $this->addTags->execute($localProduct, $product['tags']);
        $this->addVariants->execute($localProduct, $product['variants']);
    }
}
