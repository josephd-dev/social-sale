<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Inertia\Inertia;

class CommentsController extends Controller
{
    public function index()
    {
        $comments = Comment::query()->with('privateMessage:comment_id')->select('id', 'commentor', 'post_type', 'post_link', 'facebook_id', 'message', 'created_at')->latest()->paginate();

        return Inertia::render('Activity/Show', [
            'comments' => $comments,
        ]);
    }
}
