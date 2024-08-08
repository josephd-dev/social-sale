<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Inertia\Inertia;
use App\Models\Comment;
use Illuminate\Http\Request;

class FacebookStreamController extends Controller
{
    public function getCurrentLiveStreams()
    {
        $currentLiveStreams = Post::where('is_live', true)->where('post_type', 'live')->with('comments')->get();

        return Inertia::render('LiveStreams/Show', [
            'current_live_streams' => $currentLiveStreams,
        ]);
    }

    public function getPastStreams()
    {
        $pastStreams = Post::where('is_live', false)->where('post_type', 'live')->with('comments')->get();

        return Inertia::render('PastStreams/Show', [
            'past-streams' => $pastStreams,
        ]);
    }

    public function searchComments(Request $request, Post $post)
    {
        $query = Comment::query()->where('post_id', $post->facebook_id);

        if ($request->has('search')) {
            $query->where('message', 'like', '%'.$request->input('search').'%');
        }

        $comments = $query->with('privateMessage:comment_id')->select('id', 'commenter', 'post_type', 'post_link', 'facebook_id', 'message', 'created_at')->latest()->paginate();

        return response()->json([
            'comments' => $comments,
        ]);
    }
}
