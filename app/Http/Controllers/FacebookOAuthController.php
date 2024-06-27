<?php

namespace App\Http\Controllers;

use App\Models\User;
use JoelButcher\Facebook\Facades\Facebook;

class FacebookOAuthController extends Controller
{
    public function redirect()
    {
        $scopes = [
            "pages_show_list",
            "pages_messaging",
            "pages_manage_metadata ",
            "pages_read_engagement",
            "pages_read_user_content",
            "pages_manage_posts",
            "pages_manage_engagement",
        ];

        $loginUrl = Facebook::getRedirect(\secure_url("/auth/facebook/callback"), $scopes);

        return redirect($loginUrl);
    }

    public function callback()
    {
        $token = Facebook::getToken();
        Facebook::setDefaultAccessToken($token);
        $authorizedPages = Facebook::get('/me/accounts')->getDecodedBody();

        $user = User::factory([
            'email' => 'admin@socialsale.com',
            'password' => \bcrypt('password'),
            'facebook_user_id' => Facebook::getUser()->getId(),
            'facebook_user_token' => $token,
            'facebook_page_token' => \data_get($authorizedPages, 'data.0.access_token'),
            'facebook_page_id' => \data_get($authorizedPages, 'data.0.id')
        ])->create();

        dump($user->toArray());

        return "success";
    }
}
