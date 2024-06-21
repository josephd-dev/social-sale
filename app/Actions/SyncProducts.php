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
            $productContainTriggerTag = \is_int(\strpos($product['tags'], 'trigger-'));
            if (!$productContainTriggerTag): continue; endif;
            $this->addProduct->execute($product);
        }
    }
}
