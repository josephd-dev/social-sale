<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Post extends Model
{
    use HasFactory;

    protected $fillable = ['facebook_id', 'message', 'link', 'status', 'post_type'];

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'post_id', 'facebook_id');
    }
}
