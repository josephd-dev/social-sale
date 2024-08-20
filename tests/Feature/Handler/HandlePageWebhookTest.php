<?php

namespace Tests\Feature\Handler;

use Tests\TestCase;
use App\Models\User;
use App\Handlers\HandlePageWebhook;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HandlePageWebhookTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function testHandlePageNewComment(): void
    {
        User::factory()->create();
        $change = [
            'value' => [
                'from' => ['id' => $this->faker()->randomNumber(5), 'name' => $this->faker()->name()],
                'post' => [
                    'status_type' => $this->faker()->word(),
                    'is_published' => $this->faker()->boolean(),
                    'updated_time' => $this->faker()->dateTime(),
                    'permalink_url' => $this->faker()->url(),
                    'promotion_status' => $this->faker()->word(),
                    'id' => $this->faker()->uuid(),
                ],
                'message' => $this->faker()->text(),
                'post_id' => $this->faker()->uuid(),
                'comment_id' => $this->faker()->uuid(),
                'created_time' => $this->faker()->dateTimeBetween()->getTimestamp(),
                'item' => 'comment',
                'parent_id' => $this->faker()->uuid(),
                'verb' => 'add',
            ],
            'field' => 'feed',
        ];

        /** @var HandlePageWebhook */
        $handler = app(HandlePageWebhook::class);

        $handler->handle($change);

        $this->assertDatabaseHas('comments', [
            'facebook_user_id' => $change['value']['from']['id'],
            'commenter' => $change['value']['from']['name'],
            'facebook_id' => $change['value']['comment_id'],
            'post_id' => $change['value']['post_id'],
            'post_type' => $change['field'],
            'message' => $change['value']['message'],
        ]);
    }

    public function testHandlePageUpdatedComment(): void
    {
        $change = [
            'value' => [
                'from' => ['id' => $this->faker()->randomNumber(5), 'name' => $this->faker()->name()],
                'post' => [
                    'status_type' => $this->faker()->word(),
                    'is_published' => $this->faker()->boolean(),
                    'updated_time' => $this->faker()->dateTime(),
                    'permalink_url' => $this->faker()->url(),
                    'promotion_status' => $this->faker()->word(),
                    'id' => $this->faker()->uuid(),
                ],
                'message' => $this->faker()->text(),
                'post_id' => $this->faker()->uuid(),
                'comment_id' => $this->faker()->uuid(),
                'created_time' => $this->faker()->dateTimeBetween()->getTimestamp(),
                'item' => 'comment',
                'parent_id' => $this->faker()->uuid(),
                'verb' => 'edited',
            ],
            'field' => 'feed',
        ];

        /** @var HandlePageWebhook */
        $handler = app(HandlePageWebhook::class);

        $handler->handle($change);

        $this->assertDatabaseMissing('comments', [
            'facebook_user_id' => $change['value']['from']['id'],
            'commenter' => $change['value']['from']['name'],
            'facebook_id' => $change['value']['comment_id'],
            'post_id' => $change['value']['post_id'],
            'post_type' => $change['field'],
            'message' => $change['value']['message'],
        ]);
    }

    public function testHandlePageNewReaction(): void
    {
        $change = [
            'value' => [
                'from' => ['id' => $this->faker()->randomNumber(5), 'name' => $this->faker()->name()],
                'post' => [
                    'status_type' => $this->faker()->word(),
                    'is_published' => $this->faker()->boolean(),
                    'updated_time' => $this->faker()->dateTime(),
                    'permalink_url' => $this->faker()->url(),
                    'promotion_status' => $this->faker()->word(),
                    'id' => $this->faker()->uuid(),
                ],
                'message' => $this->faker()->text(),
                'post_id' => $this->faker()->uuid(),
                'comment_id' => $this->faker()->uuid(),
                'created_time' => $this->faker()->dateTimeBetween()->getTimestamp(),
                'item' => 'reaction',
                'parent_id' => $this->faker()->uuid(),
                'verb' => 'add',
            ],
            'field' => 'feed',
        ];

        /** @var HandlePageWebhook */
        $handler = app(HandlePageWebhook::class);

        $handler->handle($change);

        $this->assertDatabaseMissing('comments', [
            'facebook_user_id' => $change['value']['from']['id'],
            'commenter' => $change['value']['from']['name'],
            'facebook_id' => $change['value']['comment_id'],
            'post_id' => $change['value']['post_id'],
            'post_type' => $change['field'],
            'message' => $change['value']['message'],
        ]);
    }
}
