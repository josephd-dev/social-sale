<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;

class CommentsController extends Controller
{
    public function index()
    {
        $comments = Comment::query()->with('privateMessage:id')->select('id', 'commentor', 'post_type', 'message')->paginate();

        return \response()->json([
            'data' => $comments,
            'message' => '',
            'error' => false,
        ]);
    }
}
