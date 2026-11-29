<?php

namespace App\Policies;

use App\Post;
use App\User;

class PostPolicy
{
    public function manage(User $user, Post $post): bool
    {
        return $post->user_id !== null && (int) $post->user_id === (int) $user->id;
    }
}
