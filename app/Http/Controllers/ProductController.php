<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use App\Actions\SearchProduct;
use App\Actions\AssignTriggerNumber;

class ProductController extends Controller
{
    public function __construct(private SearchProduct $searchProduct, private AssignTriggerNumber $assignTriggerNumber) {}

    public function searchProducts(Request $request)
    {
        $request->validate([
            'sku' => 'required|string',
        ]);

        $sku = $request->input('sku');
        $result = $this->searchProduct->execute($sku);

        if ($result['error'] === true) {
            return response()->json(['message' => $result['message']], $result['status']);
        }

        $shortestTag = $result['data']['shortestTag'];
        $productName = $result['data']['productName'];
        $tracksInventory = $result['data']['tracksInventory'];
        $quantity = $result['data']['quantity'];
        $productId = $result['data']['productShopifyId'];

        $product = Product::where('shopify_id', $productId)->first();
        if ($product) {
            $this->assignTriggerNumber->execute($product);
        }
        $message = "\"$productName\" \"$shortestTag\"";
        if ($tracksInventory === true) {
            $message .= '. Only '.($quantity > 10 ? '10+ left' : "$quantity left").'!';
        }
        $message .= ' Reply to this comment to purchase.';

        return response()->json([
            'message' => $message,
            'data' => ['shortestTag' => $shortestTag],
        ], $result['status']);
    }
}
