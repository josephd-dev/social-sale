<?php

namespace Tests\Feature\Actions;

use App\Models\Tag;
use Tests\TestCase;
use App\Models\User;
use App\Models\Comment;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SendMessageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     */
    // public function test_example(): void
    // {
    //     $tag1 = Tag::factory()->create();
    //     $tag2 = Tag::factory()->create();
    //     $tag3 = Tag::factory()->create();
    //     $comment = "Random comment ($tag2->name) containing tag one tag name";
    //     dd(Tag::whereRaw("'$comment' REGEXP name")->get());
    //     // SELECT * FROM pf_admin.products WHERE 'ther are many producs ut i have The Fun Family related' REGEXP name;         // Ta     }
    // }

    public function testSendMessage(): void
    {
        $this->markTestIncomplete("wip");
        $products = \App\Models\Product::factory(5)->has(Tag::factory(3))->create();
        $randomProduct = $products->random();

        $comment = Comment::factory(['facebook_id' => "762649006072422_1123628068918422", 'message' => "random comment containing one {$randomProduct->tags->random()->name} tag "])->create();
        $pageId = 446587125421533;
        $action = app(\App\Actions\SendMessage::class);
        $action->execute($pageId, $comment);
        $this->assertTrue(true);
    }
}
