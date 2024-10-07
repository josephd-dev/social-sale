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

        $found = Product::query()
            ->whereHas('tags', function ($query) use ($message) {
                $words = explode(' ', $message);
                $words = array_map(fn($word) => preg_replace('/[^A-Za-z0-9\-]/', '', $word), $words);
                info('words', [$words]);
                $query->whereIn('name', $words);
            });
        info('found', [$found]);
        return $found;
    }
}
