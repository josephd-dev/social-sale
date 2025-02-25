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
        $tags = array_map('trim', $tags);
        $tags = \array_unique($tags);
        $tags = \array_filter($tags);
        $filteredTriggerTags = [];

        foreach ($tags as $tag) {
            if (\str_starts_with($tag, 'trigger-') == false) {
                continue;
            }
            $tagName = \trim(\substr($tag, 8));
            if (empty($tagName)) {
                continue;
            }

            $filteredTriggerTags[] = $tagName;
        }
        if (count($filteredTriggerTags) === 0) {
            return response()->json(['message' => 'This product does not have any trigger tags.']);
        }
        rsort($filteredTriggerTags);
        $shortestTag = $filteredTriggerTags[0];

        $productName = $product['title'];
        $tracksInventory = $product['tracksInventory'] ?? false;
        $quantity = $product['variant']['inventoryQuantity'] ?? 0;

        $message = "\"$productName\" \"$shortestTag\"";
        if ($tracksInventory) {
            $message .= '. Only '.($quantity > 10 ? '10+ left' : "$quantity left").'!';
        }
        $message .= ' Reply to this comment to purchase.';

        return response()->json(['message' => $message, 'data' => ['shortestTag' => $shortestTag]]);
    }
}
