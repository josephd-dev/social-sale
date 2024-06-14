<?php

namespace App\Actions;

use App\Clients\Shopify;

class SyncProducts
{
    public function __construct(private Shopify $shopify, private AddProduct $addProduct)
    {
    }

    public function execute()
    {
        $products = $this->shopify->getAllProducts(['fields' => 'id,title,handle,tags,images']);
        foreach ($products as $product) {
            $this->addProduct->execute($product);
        }
    }
}
