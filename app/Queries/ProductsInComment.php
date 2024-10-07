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

        return Product::query()
            ->whereHas('tags', function ($query) use ($message) {
                $words = explode(' ', $message);
                $query->whereIn('name', $words);
            });
    }
}
