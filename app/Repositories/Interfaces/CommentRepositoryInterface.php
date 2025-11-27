<?php

namespace App\Repositories\Interfaces;

use App\Models\Comment;
use Illuminate\Database\Eloquent\Collection;

interface CommentRepositoryInterface
{
    public function all(): Collection;

    public function find(string $id): ?Comment;

    public function create(array $data): Comment;

    public function update(string $id, array $data): bool;

    public function delete(string $id): bool;

    public function getPostComments(string $postId, ?string $userId = null): Collection;

    public function getCommentReplies(string $commentId, ?string $userId = null): Collection;
}
