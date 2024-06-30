<?php

namespace App\Actions;

use App\Clients\Shopify;
use Symfony\Component\Console\Helper\ProgressBar;

class SyncProducts
{
    public function __construct(private Shopify $shopify, private AddProduct $addProduct)
    {
    }

    public function execute(?ProgressBar $progressBar = null)
    {
        $products = $this->shopify->getAllProducts(['fields' => 'id,title,handle,tags,images']);
        foreach ($products as $product) {
            $progressBar?->advance();
            $productContainTriggerTag = \is_int(\strpos($product['tags'], 'trigger-'));
            if (! $productContainTriggerTag) {
                continue;
            }
            $this->addProduct->execute($product);
        }
        $progressBar?->finish();
    }
}
