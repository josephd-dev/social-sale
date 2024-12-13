<?php

use App\Actions\UpdateLiveStreamStatus;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function (UpdateLiveStreamStatus $updateLiveStreamStatus) {
    $updateLiveStreamStatus->execute();
})->everyMinute();
