<?php

namespace App\Handlers;

use App\Models\Product;
use App\Actions\AddProduct;

class ProductHandler
{
    public function __construct(private AddProduct $addProduct)
    {
    }
    public function handle(string $topic, array $product)
    {
        if ($topic == 'PRODUCTS_DELETE') {
            Product::where('shopify_id', $product['id'])->delete();
            return;
        }

        $this->addProduct->execute($product);
    }
}
