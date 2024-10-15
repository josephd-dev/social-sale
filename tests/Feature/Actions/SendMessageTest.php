<?php

namespace Tests\Feature\Actions;

use App\Models\Tag;
use Tests\TestCase;
use App\Models\User;
use App\Models\Comment;
use App\Models\Product;
use App\Clients\Facebook;
use App\Actions\SendMessage;
use App\Models\PrivateMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SendMessageTest extends TestCase
{
    // use RefreshDatabase, WithFaker;

    public function testSendMessageIfAlreadySentMessage(): void
    {
        User::factory()->create();
        $comment = Comment::factory()->has(PrivateMessage::factory())->create();

        $sendMessageAction = \app(SendMessage::class);
        $sendMessageAction->execute($comment);

        $this->assertDatabaseCount(PrivateMessage::class, 1);
    }

    public function testSendMessageIfMessageIsFromPageItself(): void
    {
        $user = User::factory()->create();
        $comment = Comment::factory(['facebook_id' => "{$user->facebook_page_id}_{$this->faker()->uuid()}"])->create();

        $sendMessageAction = \app(SendMessage::class);
        $sendMessageAction->execute($comment);

        $this->assertDatabaseCount(PrivateMessage::class, 0);
    }

    public function testSendMessageIfMessageIsReplyToPageMessage(): void
    {
        User::factory()->create();
        $products = Product::factory()->count(5)->has(Tag::factory()->count($this->faker()->randomDigitNotZero()))->create();
        $targetProduct = $products->random()->load('tags');
        $pageComment = Comment::factory()->create(['message' => $this->faker()->text().$targetProduct->tags->random()->name]);
        $comment = Comment::factory(['parent_id' => $pageComment->facebook_id, 'is_from_page' => false])->create();

        $fakeFacebookSendMessageRes = ['recipient_id' => $this->faker()->randomNumber(4), 'message_id' => $this->faker()->randomNumber(4)];
        Http::fake([
            'graph.facebook.com/*' => Http::response($fakeFacebookSendMessageRes),
        ]);

        $sendMessageAction = \app(SendMessage::class);
        $sendMessageAction->execute($comment);

        $this->assertDatabaseCount(PrivateMessage::class, 1);
        $this->assertDatabaseHas(PrivateMessage::class, ['message_id' => $fakeFacebookSendMessageRes['message_id']]);
    }

    public function testSendIndependentMessageWhichDoesContainTriggerWord(): void
    {
        User::factory()->create();
        $products = Product::factory()->count(5)->has(Tag::factory()->count($this->faker()->randomDigitNotZero()))->create();
        $targetProduct = $products->random()->load('tags');
        $comment = Comment::factory()->create(['message' => $this->faker()->text().$targetProduct->tags->random()->name, 'is_from_page' => false]);

        $fakeFacebookSendMessageRes = ['recipient_id' => $this->faker()->randomNumber(4), 'message_id' => $this->faker()->randomNumber(4)];
        Http::fake([
            'graph.facebook.com/*' => Http::response($fakeFacebookSendMessageRes),
        ]);

        $sendMessageAction = \app(SendMessage::class);
        $sendMessageAction->execute($comment);

        $this->assertDatabaseCount(PrivateMessage::class, 1);
        $this->assertDatabaseHas(PrivateMessage::class, ['message_id' => $fakeFacebookSendMessageRes['message_id']]);
    }

    public function testSendIndependentMessageWhichDoesNotContainTriggerWord(): void
    {
        User::factory()->create();
        Product::factory()->count(5)->has(Tag::factory()->count($this->faker()->randomDigitNotZero()))->create();
        $comment = Comment::factory()->create(['is_from_page' => false]);

        $fakeFacebookSendMessageRes = ['recipient_id' => $this->faker()->randomNumber(4), 'message_id' => $this->faker()->randomNumber(4)];
        Http::fake([
            'graph.facebook.com/*' => Http::response($fakeFacebookSendMessageRes),
        ]);

        $sendMessageAction = \app(SendMessage::class);
        $sendMessageAction->execute($comment);

        $this->assertDatabaseCount(PrivateMessage::class, 1);
        $this->assertDatabaseHas(PrivateMessage::class, ['message_id' => $fakeFacebookSendMessageRes['message_id']]);
    }

    public function testSendMessage()
    {
        $user = User::find(1);

        $facebook = \app(Facebook::class);
        $message = [
            'recipient' => [
                'id' => '27192479480342929',
            ],
            'messaging_type' => 'RESPONSE',
            'message' => [
                'text' => 'Third message Hello, world!',
            ],
        ];

        $messageRes = $facebook->sendMessage($message);
        dd($messageRes);
        dd($user);
    }
}
