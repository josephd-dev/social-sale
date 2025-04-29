<?php

namespace App\Handlers;

use App\Models\Product;

class DeleteProductHandler
{
    public function handle(array $product): void
    {
        logger()->info('Deleting product', ['product_id' => $product['id'], 'shopify_id' => $product['shopify_id']]);
        $product = Product::where('shopify_id', $product['id'])->first();
        $product->tags()->delete();
        $product->delete();
    }
}
