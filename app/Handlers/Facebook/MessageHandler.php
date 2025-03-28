<?php

namespace App\Handlers\Facebook;

use App\Models\Comment;
use App\Models\Product;
use App\Clients\SmartCart;
use App\Actions\ReserveProduct;

class MessageHandler
{
    public function __construct(private SmartCart $smartCartClient) {}

    public function handle(array $message): void
    {
        if (isset($message['postback'])) {
            $this->handlePostback($message['postback']);
        }
    }

    protected function handlePostback(array $postback): void
    {
        $buttonPayload = json_decode($postback['payload']);
        if (! isset($buttonPayload->action)) {
            \logger()->debug('Button payload does not contain action.', ['payload' => $buttonPayload]);

            return;
        }
        // FIXME: We should also handle NO_ACTION
        \info('Processing postback', ['payload' => $buttonPayload]);

        if ($buttonPayload->action === 'ADD_TO_WAITLIST') {
            \info('Processing ADD_TO_WAITLIST postback', ['payload' => $buttonPayload]);
            $comment = Comment::find($buttonPayload->commentId); // @phpstan-ignore property.notFound
            $product = Product::find($buttonPayload->productId); // @phpstan-ignore property.notFound

        }
        if ($buttonPayload->action === 'YES_ACTION' || $buttonPayload->action === 'RESERVE_PRODUCT') {
            \info('Processing RESERVE postback', ['payload' => $buttonPayload]);

            $comment = Comment::find($buttonPayload->commentId); // @phpstan-ignore property.notFound
            $product = Product::find($buttonPayload->productId); // @phpstan-ignore property.notFound

            // @phpstan-ignore-next-line
            $customer = $this->smartCartClient->customer(['name' => $comment->commenter]);
            \info('Created/found customer in SmartCart', ['customer' => $customer]);

            // @phpstan-ignore-next-line
            $user = ['name' => $comment->commenter, 'id' => $comment->facebook_user_id, 'type' => 'messenger', 'sc_id' => $customer['id']];
            \info('Prepared user data for reservation', ['user' => $user]);

            // @phpstan-ignore-next-line
            \app(ReserveProduct::class)->execute($user, $product, $comment);
            \info('Product reservation completed');
        }
    }
}
