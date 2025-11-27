<?php

namespace App\Services;

use App\Repositories\Interfaces\LikeRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class LikeService
{
    public function __construct(
        protected LikeRepositoryInterface $likeRepository
    ) {}

    /**
     * Toggle like on a likeable entity.
     *
     * @param string $userId
     * @param string $likeableId
     * @param string $likeableType
     * @return array
     */
    public function toggleLike(string $userId, string $likeableId, string $likeableType): array
    {
        return $this->likeRepository->toggleLike($userId, $likeableId, $likeableType);
    }

    /**
     * Get users who liked an entity.
     *
     * @param string $likeableId
     * @param string $likeableType
     * @return Collection
     */
    public function getLikers(string $likeableId, string $likeableType): Collection
    {
        return $this->likeRepository->getLikesByLikeable($likeableId, $likeableType);
    }
}
