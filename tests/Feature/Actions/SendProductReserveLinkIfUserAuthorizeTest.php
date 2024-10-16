<?php

namespace Tests\Feature\Actions;

use Tests\TestCase;
use App\Models\User;
use App\Models\Comment;
use App\Models\Product;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Actions\SendProductReserveLinkIfUserAuthorize;

class SendProductReserveLinkIfUserAuthorizeTest extends TestCase
{
    // use RefreshDatabase, WithFaker;

    /**
     * A basic feature test example.
     */
    public function testSendDMProductLinkIfYourAuthorizeFromFacebook(): void
    {
        $user = User::find(1);
        $comment = Comment::find(63);
        $product = Product::find(1);

        $sendProductReserveLinkIfUserAuthorize = \app(SendProductReserveLinkIfUserAuthorize::class);

        $messageRes = $sendProductReserveLinkIfUserAuthorize->execute($product, $comment);
    }
}
