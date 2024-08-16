<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Comment;

class CommentsController extends Controller
{
    public function index()
    {
        $comments = Comment::query()->with('privateMessage:comment_id')->select('id', 'commenter', 'post_type', 'post_link', 'facebook_id', 'parent_id', 'message', 'created_at')->latest()->paginate();

        return Inertia::render('Activity/Show', [
            'comments' => $comments,
        ]);
    }
}
