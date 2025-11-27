<?php

namespace App\Repositories\Interfaces;

use App\Models\Post;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Collection;

interface PostRepositoryInterface
{
    public function all(): Collection;

    public function find(string $id): ?Post;

    public function create(array $data): Post;

    public function update(string $id, array $data): bool;

    public function delete(string $id): bool;

    public function getFeed(string $userId, int $perPage = 20): CursorPaginator;

    public function getPublicFeed(int $perPage = 20): CursorPaginator;

    public function getUserPosts(string $userId, int $perPage = 20): CursorPaginator;
}
