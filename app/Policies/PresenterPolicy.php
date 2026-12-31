<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PresenterPolicy
{
    public function delete(User $actor, Post $post): bool
    {
        return $actor->hasRole('super-admin');
    }

    public function reorder(User $actor): bool
    {
        return $actor->hasRole('super-admin');
    }
}

