<?php

namespace App\Actions;

use App\Models\Tag;
use App\Models\Product;

class AddTags
{
    public function execute(Product $product, string $tags): void
    {
        $tags = \explode(',', $tags);
        $tags = array_map('trim', $tags);
        $tags = \array_unique($tags);
        $tags = \array_filter($tags);

        foreach ($tags as $tag) {
            if (\str_starts_with($tag, 'trigger-') == false) {
                continue;
            }
            $tagName = \trim(\substr($tag, 8));
            if (empty($tagName)) {
                continue;
            }

            $tagName = \trim(\substr($tag, 8));
            if (empty($tagName)) {
                continue;
            }

            $tagAttrs = [
                'name' => $tagName,
                'product_id' => $product->id,
            ];
            Tag::where($tagAttrs)->firstOr(fn () => Tag::create($tagAttrs));
        }
    }
}
