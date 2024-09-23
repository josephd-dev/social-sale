<?php

namespace App\Listeners;

use App\Actions\SendMessage;
use App\Events\CommentPosted;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendMessageListener implements ShouldQueue
{
    /**
     * Create the event listener.
     */
    public function __construct(private SendMessage $sendMessage)
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(CommentPosted $event): void
    {
        $this->sendMessage->execute($event->comment);
    }
}
