<?php

namespace App\Actions;

use App\Models\Comment;
use App\Models\Product;
use App\Models\PrivateMessage;
use Illuminate\Support\Facades\Http;

class SendMessage
{
    public function execute(int $pageId, Comment $comment)
    {
        $commentId = $comment->facebook_id;
        $accessToken = \App\Models\User::first()?->facebook_page_token;
        if (!$accessToken) {
            \logger()->error("No access token found for the page.", ['page_id' => $pageId]);
            return;
        }

        \logger()->info("Sending message to comment.", ['comment_id' => $commentId]);

        $message = $this->buildMessage($comment);
        $res = Http::retry(3, 60)->connectTimeout(120)->timeout(60)->post("https://graph.facebook.com/v20.0/{$pageId}/messages?access_token={$accessToken}", $message);

        if ($res->json('error')) {
            if ($res->json('error.code') == 10900) {
                \logger()->warning("Private message alreay sent for this comment.", ['comment_id' => $commentId]);
                return;
            }
        }
        $message = PrivateMessage::create([
            'comment_id' => $comment->id,
            'page_id' => $pageId,
            'recipient_id' => $res->json('recipient_id'),
            'message_id' => $res->json('message_id'),
            'message' => $message,
        ]);

        \logger()->info("Message sent successfully.", ['comment_id' => $commentId, 'message_id' => $message->id]);
    }

    private function buildMessage(Comment $comment): array
    {
        $products = Product::query()->whereHas('tags', fn ($query) => $query->whereRaw("'$comment->message' REGEXP name"))->limit(10)->get();
        $websiteAddress = "https://" . \config('services.shopify_store.name');

        return [
            "recipient" => ["comment_id" => $comment->facebook_id],
            "message" => [
                "attachment" => [
                    "type" => "template",
                    "payload" => [
                        "template_type" => "generic",
                        'elements' => \array_map(function ($product) use ($websiteAddress) {
                            return [
                                "title" => $product->name,
                                "image_url" => $product->image_url,
                                "subtitle" => $product->short_description,
                                "default_action" => [
                                    "type" => "web_url",
                                    "url" => $websiteAddress,
                                    "webview_height_ratio" => "tall",
                                ],
                                "buttons" => [
                                    [
                                        "type" => "web_url",
                                        "url" => $websiteAddress . '/products/' . $product->handle,
                                        "title" => "Shop Now",
                                    ]
                                ],
                            ];
                        }, $products->all()),
                    ],
                ],
            ],
        ];
    }
}
