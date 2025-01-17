<?php

namespace App\Http\Controllers;

use App\Clients\Shopify;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function searchProducts(Request $request, Shopify $shopifyClient)
    {
        $request->validate([
            'sku' => 'required|string',
        ]);
        $sku = $request->input('sku');

        $product = $shopifyClient->getProductByVariantSku($sku);
        if (! $product) {
            return response()->json(['message' => 'No product found with this SKU.'], 404);
        }

        $tags = $product['tags'];
        if (! $tags) {
            return response()->json(['message' => 'This product does not have any tags.']);
        }
        rsort($tags);
        $shortestTag = $tags[0];

        $productName = $product['title'];
        $tracksInventory = $product['tracksInventory'] ?? false;
        $quantity = $product['variant']['inventoryQuantity'] ?? 0;

        $message = "Reply to this comment to purchase \"$productName\" \"$shortestTag\"";
        if ($tracksInventory) {
            $message .= '. Only ' . ($quantity > 10 ? '10+ left' : "$quantity left") . '!';
        }
        return response()->json(['message' => $message, 'data' => ["shortestTag" => $shortestTag]]);
    }
}
