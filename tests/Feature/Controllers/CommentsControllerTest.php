<?php

namespace Tests\Feature\Controllers;

use Tests\TestCase;
use App\Models\User;
use App\Models\Comment;
use App\Models\PrivateMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CommentsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function setup(): void
    {
        parent::setup();
        $this->markTestSkipped();
    }

    public function testGetCommentsWhichDoNotHaveAnyMessagesSent(): void
    {
        $comments = Comment::factory(4)->create();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertOk()->assertJsonFragment([$comments->random()->only(['id', 'commenter', 'post_type', 'message']) + ['private_message' => null]]);
    }

    public function testGetCommentsWhichDoNotHasMessagesSent(): void
    {
        $commentsA = Comment::factory(4)->create();
        $commentsB = Comment::factory(4)->has(PrivateMessage::factory())->create();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $randomCommentWithMessage = $commentsB->random()->load('privateMessage:id');
        $randomCommentWithoutMessage = $commentsA->random()->load('privateMessage:id');
        $response->assertOk()
            ->assertJsonFragment([$randomCommentWithMessage->only(['id', 'commenter', 'post_type', 'message', 'private_message'])])
            ->assertJsonFragment([$randomCommentWithoutMessage->only(['id', 'commenter', 'post_type', 'message', 'private_message'])]);
    }
}
