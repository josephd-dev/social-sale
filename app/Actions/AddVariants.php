<?php

namespace App\Actions;

use App\Models\Product;
use App\Models\Variant;
use App\Clients\SmartCart;

class AddVariants
{
    public function __construct(private SmartCart $smartCart) {}

    public function execute(Product $product, array $variants): void
    {
        foreach ($variants as $variant) {
            $variantAttrs = [
                'shopify_id' => $variant['id'],
                'name' => $variant['title'],
                'sku' => $variant['sku'] ?? null,
                'quantity' => $variant['inventory_quantity'] ?? 0,
                'product_id' => $product->id,
            ];
            $variantModel = Variant::firstOrNew(['shopify_id' => $variant['id']]);
            $variantModel->fill($variantAttrs);
            $wasChanged = $variantModel->isDirty('quantity');
            $variantModel->save();

            if ($wasChanged && $variantModel->wasChanged() && $variantModel->quantity > 0) {
                \info('Reserving product from waitlist', [
                    'product_id' => $product->shopify_id,
                    'quantity' => $variantModel->quantity,
                ]);
                $reservationDetails = [
                    'product_id' => $product->shopify_id,
                    'product_name' => $product->name,
                    'variant_id' => $variantModel->shopify_id,
                    'variant_name' => $variantModel->name,
                ];
                $this->smartCart->reserveProductFromWaitList($reservationDetails);
            }
        }
    }
}
