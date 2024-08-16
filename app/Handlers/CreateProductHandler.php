<?php

namespace App\Handlers;

use App\Actions\AddProduct;

class CreateProductHandler
{
    public function __construct(private AddProduct $addProduct) {}

    public function handle(array $product): void
    {
        logger()->info('Creating product', ['product_id' => $product['id'], 'shopify_id' => $product['shopify_id']]);
        $this->addProduct->execute($product);
    }
}
