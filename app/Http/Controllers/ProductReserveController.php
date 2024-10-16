<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\SmartCart;
use Illuminate\Support\Facades\Crypt;
use App\Actions\SendMessagesOfReserveProduct;

class ProductReserveController extends Controller
{
    public function productReserve(string $token, SmartCart $smartCart)
    {
        $requestParams = json_decode(Crypt::decryptString($token), true);
        $comment = Comment::find($requestParams['commentId']);
        $product = Product::find($requestParams['productId']);
        if ($comment && $product) {
            $res = $smartCart->reserveProduct($comment->commenter, $product->shopify_id);
            info($res);
            $sendMessagesOfReserveProduct = app(SendMessagesOfReserveProduct::class, ['responseArray' => $res]);
            $sendMessagesOfReserveProduct->execute($comment);

            return redirect('/');
        }

        abort(404);

    }
}
