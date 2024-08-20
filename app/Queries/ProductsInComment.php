<?php

namespace App\Queries;

use App\Models\Comment;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class ProductsInComment
{
    /**
     * @return Builder<Product>
     */
    public function __invoke(Comment $comment): Builder
    {
        $message = $comment->getCleanMessageContent();

        if ($comment->parent_id) {
            $parentComment = Comment::where('facebook_id', $comment->parent_id)->first();
            if ($parentComment && $parentComment->is_from_page) {
                $matches = [];
                preg_match('/Reply to this comment to purchase "(.*)" (.*)/', $parentComment->message, $matches);
                if (count($matches) === 3) {
                    $productName = $matches[1];
                    $triggerWord = $matches[2];

                    return Product::query()
                        ->where('name', 'LIKE', "%{$productName}%")
                        ->whereHas('tags', function ($query) use ($triggerWord) {
                            $query->whereRaw('? LIKE CONCAT("%", name, "%")', [$triggerWord]);
                        });
                }
            }
        }

        return Product::query()
            ->whereHas('tags', function ($query) use ($message) {
                $query->whereRaw('? LIKE CONCAT("%", name, "%")', [$message]);
            });

    }
}
