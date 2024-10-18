<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Product;
use Illuminate\Http\Request;
use App\Handlers\HandlePostWebhook;
use App\Events\ReserveProductComment;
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
        logger()->info('Facebook webhook received.', ['payload' => $payload]);
        logger()->info('Facebook webhook received.');
        info($payload);

        if ($payload['object'] !== 'page') {
            return;
        }

        if (isset($payload['entry'][0]['messaging'][0]['postback'])) {
            $postback = $payload['entry'][0]['messaging'][0]['postback'];
            info($postback);
            $buttonPayload = json_decode($postback['payload']);
            if (! isset($buttonPayload->action)) {
                return;
            }

            if ($buttonPayload->action === 'YES_ACTION') {

                $comment = Comment::find($buttonPayload->commentId);
                $product = Product::find($buttonPayload->productId);

                event(new ReserveProductComment($comment, $product, true));
            }

            return;
        }

        foreach ($payload['entry'] as $entry) {
            if (isset($entry['messaging'])) {
                // TODO > This needs explanation, about what this is.
                foreach ($entry['messaging'] as $message) {
                    Comment::where('facebook_id', $message['comment_id'])->update(['post_type' => 'group_feed']);
                }
                break;
            }

            foreach ($entry['changes'] as $change) {
                $this->handleChange($change);
            }
        }

        return 'ok';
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
            app($handlerClass)->execute($change);
        } else {
            \logger()->info('Unhandled webhook', ['type' => $itemType]);
        }
    }
}
