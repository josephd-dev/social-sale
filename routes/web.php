<?php

use App\Clients\Shopify;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CommentsController;
use App\Http\Controllers\FacebookOAuthController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/privacy-policy', function () {
    return view('privacy-policy');
});

Route::get('/terms-of-service', function () {
    return view('terms-of-service');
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
    $res = Http::post("https://graph.facebook.com/v20.0/{$user->facebook_page_id}/subscribed_apps", [
        'subscribed_fields' => 'feed,group_feed',
        'access_token' => $user->facebook_page_token
    ]);

    return $res->json();
});

Route::get('/shopify/subscribe-webhooks', function (Shopify $shopify) {
    $registeredWebhooks = $shopify->webhookSubscriptions();
    foreach (\App\Http\Controllers\ShopifyWebhookController::getWebhooks() as $webhook) {
        if (\array_search($webhook['name'], \array_column($registeredWebhooks, 'topic')) === false) {
            $shopify->createWebhookSubscription($webhook['name'], $webhook['callback']);
            \dump("{$webhook['name']} webhook registered for {$this->store->name} store.");
        }
    }

    return "done";
});

require __DIR__ . '/auth.php';
