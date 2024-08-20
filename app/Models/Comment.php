<?php

namespace App\Models;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = ['facebook_user_id', 'commenter', 'facebook_id', 'post_id', 'post_link', 'post_type', 'message', 'facebook_created_at'];

    protected $casts = [
        'facebook_created_at' => 'datetime',
    ];

    /**
     * @return HasOne<PrivateMessage>
     */
    public function privateMessage(): HasOne
    {
        return $this->hasOne(PrivateMessage::class);
    }

    /**
     * @return BelongsTo<Post, Comment>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function getCleanMessageContent(): string
    {
        $message = $this->message;
        $message = \str_replace("'", '', $message);
        $message = Str::squish($message);

        return $message;
    }

    public function getCleanMessageContent(): string
    {
        $message = $this->message;
        $message = \str_replace("'", '', $message);
        $message = Str::squish($message);
        
        return $message;
    }
}
