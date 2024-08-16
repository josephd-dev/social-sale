<?php

namespace App\Actions;

use App\Models\Product;
use App\Models\Variant;

class AddVariants
{
    public function execute(Product $product, array $variants): void
    {
        foreach ($variants as $variant) {
            $variantAttrs = [
                'shopify_id' => $variant['id'],
                'name' => $variant['title'],
                'sku' => $variant['sku'] ?? null,
                'product_id' => $product->id,
            ];
            logger()->info('Creating product variants.', ['product_id' => $product->id]);
            Variant::updateOrCreate(['shopify_id' => $variant['id']], $variantAttrs);
        }
    }
}
