<?php

namespace App\Actions;

use App\Models\Tag;
use App\Models\Product;
use App\Clients\Shopify;

class AddProduct
{
    public function __construct(private Shopify $shopify)
    {
    }

    public function execute(array $product)
    {
        $productId = $product['id'];
        $shortDescription = $this->shopify->getProductMetafields($productId, ['key' => 'description_tag'])[0]['value'] ?? null;
        $imageUrl = \reset($product['images'])['src'] ?? null;
        $tags = $product['tags'];
        $product = Product::updateOrCreate([
            'shopify_id' => $productId,
        ], [
            'name' => $product['title'],
            'handle' => $product['handle'],
            'image_url' => $imageUrl,
            'short_description' => $shortDescription,
        ]);
        $this->addTags($product, $tags);
    }

    private function addTags(Product $product, string $tags)
    {
        $tags = \explode(',', $tags);
        $tags = array_map('trim', $tags);
        $tags = \array_unique($tags);
        $tags = \array_filter($tags);

        foreach ($tags as $tag) {
            if (\str_starts_with($tag, 'trigger-')) {
                $tag = \substr($tag, 8);
                $tagAttrs = [
                    'name' => $tag,
                    'product_id' => $product->id,
                ];
                Tag::where($tagAttrs)->firstOr(fn () => Tag::create($tagAttrs));
            }
        }
    }
}
