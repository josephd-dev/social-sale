<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;

class FacebookWebhookController extends Controller
{
    public function verify(Request $request)
    {
        \logger()->info("Facebook Webhook Verification Request", $request->all());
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
        $webhookObject = $payload['object'];
        \logger()->info("Facebook webhook received", ['object' => $webhookObject]);

        if ($webhookObject !== 'page') {
            \response("ok");
        }
        foreach ($payload['entry'] as $entry) {
            if (isset($entry['messaging'])) {
                \array_filter($entry['messaging'], fn ($message) => Comment::where('facebook_id', $message['comment_id'])->update(['post_type' => 'group_feed']));
                break;
            }
            \array_filter($entry['changes'], fn ($change) => \app(\App\Handlers\HandlePageWebhook::class)->handle($change));
        }

        return response('ok');
    }
}
