<?php

namespace Tests\Feature\Listeners;

use Tests\TestCase;
use App\Models\Comment;
use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Event;
use App\Events\ReservedCommentDetected;
use App\Listeners\ProcessReservedComment;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProcessReservedCommentTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function testProcessReservedComment(): void
    {
        Event::fake();
        Http::fake();

        $comment = Comment::factory()->create();
        $product = Product::factory()->create();

        $event = new ReservedCommentDetected($comment, $product);
        $processReserveComment = new ProcessReservedComment;
        $processReserveComment->handle($event);

        Http::assertSent(function ($request) use ($comment, $product) {
            return $request->url() === config('services.url').'/api/reserved-products-from-facebook'
                && $request['facebook_user_id'] === $comment->facebook_user_id
                && $request['product_shopify_id'] === $product->shopify_id;
        });
    }
}
