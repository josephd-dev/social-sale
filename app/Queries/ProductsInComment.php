<?php

namespace App\Queries;

use App\Models\Comment;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class ProductsInComment
{
    /**
     * @param  Comment|string  $input
     * @return Builder<Product>
     */
    public function __invoke($input): Builder
    {
        $message = is_string($input) ? $input : $input->getCleanMessageContent();

        $found = Product::query()
            ->whereHas('tags', function ($query) use ($message) {
                $words = explode(' ', $message);
                $words = array_map(fn ($word) => preg_replace('/[^A-Za-z0-9\-]/', '', $word), $words);
                $query->whereIn('name', $words);
            });

        return $found;
    }
}
