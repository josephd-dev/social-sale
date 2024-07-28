<?php

use App\Clients\Shopify;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CommentsController;
use App\Http\Controllers\FacebookOAuthController;

Route::get('/', function () {
    $user = \App\Models\User::first();
    $userExists = $user !== null;

    return view(
        'welcome',
        compact('userExists')
    );
});

Route::get('/privacy-policy', function () {
    return view('privacy-policy');
});

Route::get('/terms-of-service', function () {
    return view('terms-of-service');
});

Route::get('/authorized', function () {
    return view('authorized');
});

Route::get('/auth/facebook', [FacebookOAuthController::class, 'redirect']);
Route::get('/auth/facebook/callback', [FacebookOAuthController::class, 'callback']);

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/dashboard', [CommentsController::class, 'index'])->name('dashboard');
});

Route::get('/facebook/subscribe-webhooks', function () {
    $user = \App\Models\User::first();
    Http::post("https://graph.facebook.com/v20.0/{$user->facebook_page_id}/subscribed_apps", [
        'subscribed_fields' => 'feed,group_feed',
        'access_token' => $user->facebook_page_token,
    ]);

    return redirect('/shopify/subscribe-webhooks');
});

Route::get('/facebook/un-subscribe-webhooks', function () {
    $user = \App\Models\User::first();
    Http::delete("https://graph.facebook.com/v20.0/{$user->facebook_page_id}/subscribed_apps", [
        'access_token' => $user->facebook_page_token,
    ]);

    return 'ok';
});

Route::get('/shopify/subscribe-webhooks', function (Shopify $shopify) {
    $registeredWebhooks = $shopify->webhookSubscriptions();
    foreach (\App\Http\Controllers\ShopifyWebhookController::getWebhooks() as $webhook) {
        if (\array_search($webhook['name'], \array_column($registeredWebhooks, 'topic')) === false) {
            $shopify->createWebhookSubscription($webhook['name'], $webhook['callback']);
        }
    }

    return redirect('/authorized');
});

require __DIR__.'/auth.php';
