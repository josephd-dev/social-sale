<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use JoelButcher\Facebook\Facades\Facebook;
use App\Clients\Facebook as ClientsFacebook;

class FacebookOAuthController extends Controller
{
    public function begin()
    {
        /** @var User $user */
        $user = Auth::user();
        Session::put('auth_user', $user);

        $scopes = [
            'pages_show_list',
            'pages_messaging',
            'pages_manage_metadata ',
            'pages_read_engagement',
            'pages_read_user_content',
            'pages_manage_posts',
            'pages_manage_engagement',
        ];

        $loginUrl = Facebook::getRedirect(\secure_url('/auth/facebook/callback'), $scopes);

        return redirect($loginUrl);
    }

    public function callback(Request $request)
    {
        /** @var User $user */
        $user = Session::get('auth_user');
        $accessToken = Facebook::getToken();

        if (! $accessToken) {
            return redirect('/dashboard')->with('warning', 'Facebook authorization failed.');
        }

        $facebookClient = new ClientsFacebook($user);
        $facebookUser = $facebookClient->getUserFromToken($accessToken);
        $authorizedPages = $facebookClient->getAuthorizedPages($accessToken);

        // $existingUser = User::where('facebook_user_id', $facebookUser['id'])->first();
        // if ($existingUser) {
        //     return redirect('/dashboard')->with('warning', 'Facebook account is already linked.');
        // }

        $user->update([
            'facebook_user_id' => $facebookUser['id'],
            'facebook_user_token' => $accessToken,
            'facebook_page_token' => data_get($authorizedPages, 'data.0.access_token'),
            'facebook_page_id' => data_get($authorizedPages, 'data.0.id'),
        ]);
        logger('user data updated successfully from facebook');

        return redirect('/facebook/subscribe-webhooks')->with('success', 'Facebook account linked successfully.');
    }

    public function subscribeWebhooks()
    {
        /** @var User $user */
        $user = Auth::user();
        $facebookClient = new ClientsFacebook($user);
        $facebookClient->subscribeWebhooks($user->facebook_page_id, $user->facebook_page_token);

        return redirect('/');
    }
}
