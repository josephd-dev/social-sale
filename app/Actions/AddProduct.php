<?php

namespace App\Actions;

use AddTags;
use App\Models\Product;
use App\Clients\Shopify;

class AddProduct
{
    public function __construct(private Shopify $shopify, private AddTags $addTags)
    {
    }

    public function execute(array $product)
    {
        $productId = $product['id'];
        $shortDescription = $this->shopify->getProductMetafields($productId, ['key' => 'description_tag'])[0]['value'] ?? null;
        $imageUrl = \reset($product['images'])['src'] ?? null;

        $localProduct = Product::create([
            'shopify_id' => $productId,
            'name' => $product['title'],
            'handle' => $product['handle'],
            'image_url' => $imageUrl,
            'short_description' => $shortDescription,
        ]);

        $this->addTags->execute($localProduct, $product['tags']);
    }
}
