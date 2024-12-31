<?php

use Carbon\Carbon;
use App\Models\Comment;
use App\Actions\UpdateLiveStreamStatus;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function (UpdateLiveStreamStatus $updateLiveStreamStatus) {
    $updateLiveStreamStatus->execute();
})->everyMinute()->name('update-live-stream-status');

Schedule::call(function () {
    $date = Carbon::now()->subDays(30);
    Comment::where('created_at', '<', $date)->chunkById(100, function ($comments) {
        foreach ($comments as $comment) {
            $comment->delete();
        }
    });
})->everyMinute()->name('delete-old-activity-logs');
