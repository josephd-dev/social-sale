<?php

use Illuminate\Foundation\Inspiring;
use App\Actions\UpdateLiveStreamStatus;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Artisan::command('inspire', function () {
//     $this->comment(Inspiring::quote());
// })->purpose('Display an inspiring quote')->hourly();

Schedule::call(function (UpdateLiveStreamStatus $updateLiveStreamStatus) {
    $updateLiveStreamStatus->execute();
})->everyMinute();
