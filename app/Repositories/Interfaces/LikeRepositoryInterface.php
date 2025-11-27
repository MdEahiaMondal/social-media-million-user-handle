<?php

namespace App\Repositories\Interfaces;

use App\Models\Like;
use Illuminate\Database\Eloquent\Collection;

interface LikeRepositoryInterface
{
    public function all(): Collection;

    public function find(string $id): ?Like;

    public function create(array $data): Like;

    public function delete(string $id): bool;

    public function findByUserAndLikeable(string $userId, string $likeableId, string $likeableType): ?Like;

    public function getLikesByLikeable(string $likeableId, string $likeableType): Collection;

    public function toggleLike(string $userId, string $likeableId, string $likeableType): array;
}
