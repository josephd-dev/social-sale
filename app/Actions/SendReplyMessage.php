<?php

namespace App\Actions;

use App\Models\Comment;
use App\Clients\Facebook;
use App\Models\PrivateMessage;

class SendReplyMessage
{
    public function __construct(private Facebook $facebook) {}

    public function execute(array $recipient, string $message, Comment $comment): void
    {
        $this->sendPrivateMessage($comment, $this->buildMessage($recipient, $message));
    }

    private function sendPrivateMessage(Comment $comment, array $message): void
    {
        $messageRes = $this->facebook->sendMessage($message);
        \logger()->info('Message response', ['response' => $messageRes]);
        $message = PrivateMessage::create([
            'comment_id' => $comment->id,
            'page_id' => $comment->getPageId(),
            'recipient_id' => $messageRes['recipient_id'],
            'message_id' => $messageRes['message_id'],
            'message' => $message,
        ]);

        \logger()->info('Message sent successfully.', ['comment_id' => $comment->id, 'message_id' => $message->id]);
    }

    private function buildMessage(array $recipient, string $message): array
    {
        return [
            'recipient' => $recipient['type'] == 'commenter' ? ['comment_id' => $recipient['id']] : ['id' => $recipient['id']],
            'messaging_type' => 'RESPONSE',
            'message' => [
                'text' => $message,
            ],
        ];

    }
}
