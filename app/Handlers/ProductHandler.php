<?php

namespace App\Handlers;

use App\Models\Tag;
use App\Models\Product;
use App\Clients\Shopify;
use App\Actions\AddProduct;

class ProductHandler
{
    public function __construct(private Shopify $shopify, private AddProduct $addProduct)
    {
    }

    public function handle(string $topic, array $product)
    {
        if ($topic == 'PRODUCTS_DELETE') {
            Product::where('shopify_id', $product['id'])->delete();

            return;
        }

        if ($topic == 'PRODUCTS_CREATE') {
            $this->addProduct->execute($product);

            return;
        }
        $productId = $product['id'];
        $product = Product::where('shopify_id', $productId)->first();
        if (! $product) {
            return;
        }
        $productContainTriggerTag = \is_int(\strpos($product['tags'], 'trigger'));
        if (! $productContainTriggerTag) {
            \logger()->info("Deleting product which doesn't contain trigger tag", ['product_id' => $productId, 'shopify_id' => $product['shopify_id']);
            $product->delete();

            return;
        }

        $shortDescription = $this->shopify->getProductMetafields($productId, ['key' => 'description_tag'])[0]['value'] ?? null;
        $imageUrl = \reset($product['images'])['src'] ?? null;
        $product = $product->update([
            'name' => $product['title'],
            'handle' => $product['handle'],
            'image_url' => $imageUrl,
            'short_description' => $shortDescription,
        ]);
        $product->tags()->delete();
        $this->addTags($product, $product['tags']);
    }

    private function addTags(Product $product, string $tags)
    {
        $tags = \explode(',', $tags);
        $tags = array_map('trim', $tags);
        $tags = \array_unique($tags);
        $tags = \array_filter($tags);

        foreach ($tags as $tag) {
            if (\strpos($tag, 'trigger') == false) {
                continue;
            }

            $tagAttrs = [
                'name' => \str_replace('-trigger', '', $tag),
                'product_id' => $product->id,
            ];
            Tag::where($tagAttrs)->firstOr(fn () => Tag::create($tagAttrs));
        }
    }
}
