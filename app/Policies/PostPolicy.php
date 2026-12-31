<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function delete(User $actor, Post $post): bool
    {
        return $actor->hasRole('super-admin');
    }
}