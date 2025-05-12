<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Inertia\Inertia;
use App\Models\Product;
use App\Clients\Shopify;
use Illuminate\Http\Request;
use App\Actions\SearchProduct;
use App\Models\ReleasedTrigger;
use Illuminate\Support\Facades\DB;
use App\Actions\AssignTriggerNumber;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    public function __construct(private SearchProduct $searchProduct, private AssignTriggerNumber $assignTriggerNumber, private Shopify $shopifyClient) {}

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

        $autoTrigger = null;
        if (Auth::user()->auto_trigger) {
            $product = Product::where('shopify_id', $productId)->first();
            if ($product) {
                $autoTrigger = $this->assignTriggerNumber->execute($product);
            }
        }
        $message = "\"$productName\" \"$shortestTag\"";
        if ($tracksInventory === true) {
            $message .= '. Only '.($quantity > 10 ? '10+ left' : "$quantity left").'!';
        }
        $message .= ' Reply to this comment to purchase.';

        $response = [
            'message' => $message,
            'data' => ['shortestTag' => $shortestTag],
        ];

        if ($autoTrigger !== null) {
            $response['autoTrigger'] = [
                'sku' => $sku,
                'productName' => $productName,
                'triggerTag' => $autoTrigger,
                'quantity' => $quantity,
            ];
        }

        return response()->json($response, $result['status']);
    }

    public function generatedTags()
    {
        $tags = Tag::where('is_system_tag', true)
            ->with('product')->orderBy('created_at', 'desc')
            ->paginate(15);

        return Inertia::render('Tags/Show', [
            'tags' => $tags,
        ]);
    }

    public function deleteTags(Request $request)
    {
        $request->validate([
            'tag_ids' => ['required', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
        ]);

        DB::transaction(function () use ($request) {
            $tags = Tag::whereIn('id', $request->tag_ids)->get();
            foreach ($tags as $tag) {
                ReleasedTrigger::create(['name' => $tag->name]);

                if ($tag->product_id) {
                    $this->shopifyClient->removeTagFromProduct($tag->product->shopify_id, $tag->name);
                }
            }

            Tag::whereIn('id', $request->tag_ids)->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Tags deleted and moved to released_triggers successfully.',
        ]);
    }
}
