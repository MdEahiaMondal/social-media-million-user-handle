<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /**
     * Determine if the user can view the post.
     */
    public function view(?User $user, Post $post): bool
    {
        // Public posts can be viewed by anyone
        if ($post->isPublic()) {
            return true;
        }

        // Private posts can only be viewed by the owner
        if ($user && $post->isOwnedBy($user)) {
            return true;
        }

        return false;
    }

    /**
     * Determine if the user can create posts.
     */
    public function create(User $user): bool
    {
        return true; // All authenticated users can create posts
    }

    /**
     * Determine if the user can update the post.
     */
    public function update(User $user, Post $post): bool
    {
        return $post->isOwnedBy($user);
    }

    /**
     * Determine if the user can delete the post.
     */
    public function delete(User $user, Post $post): bool
    {
        return $post->isOwnedBy($user);
    }
}
