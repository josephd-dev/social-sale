<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;
use App\Handlers\HandlePostWebhook;
use App\Handlers\HandleCommentsWebhook;

class FacebookWebhookController extends Controller
{
    public function verify(Request $request)
    {
        \logger()->info('Facebook Webhook Verification Request', $request->all());
        $mode = $request->input('hub_mode');
        $token = $request->input('hub_verify_token');
        $challenge = $request->input('hub_challenge');

        if ($mode && $token) {
            if ($mode === 'subscribe' && $token === env('FACEBOOK_VERIFY_TOKEN')) {
                return response($challenge, 200);
            } else {
                return response('Forbidden', 403);
            }
        }

        return response('Bad Request', 400);
    }

    public function handle(Request $request)
    {
        $payload = $request->all();
        logger()->info('Facebook webhook received', ['payload' => $payload]);

        if ($payload['object'] !== 'page') {
            return;
        }

        foreach ($payload['entry'] as $entry) {
            if (isset($entry['messaging'])) {
                foreach ($entry['messaging'] as $message) {
                    Comment::where('facebook_id', $message['comment_id'])->update(['post_type' => 'group_feed']);
                }
                break;
            }

            foreach ($entry['changes'] as $change) {
                $this->handleChange($change);
            }
        }
    }

    protected function handleChange(array $change)
    {
        $itemType = $change['value']['item'];
        $handlerClass = match ($itemType) {
            'comment' => HandleCommentsWebhook::class,
            'status', 'photo', 'video' => HandlePostWebhook::class,
            default => null,
        };

        if ($handlerClass) {
            logger()->info("Webhook received for $itemType");
            $action = app($handlerClass);
            $action->execute($change);
        }
    }
}
