<?php

namespace App\Services;

use App\Repositories\Interfaces\PostRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;

class FeedService
{
    public function __construct(
        protected PostRepositoryInterface $postRepository
    ) {}

    /**
     * Get optimized feed for authenticated user.
     *
     * @param string $userId
     * @param int $perPage
     * @return CursorPaginator
     */
    public function getUserFeed(string $userId, int $perPage = 20): CursorPaginator
    {
        return $this->postRepository->getFeed($userId, $perPage);
    }

    /**
     * Get public feed (for unauthenticated users or public view).
     *
     * @param int $perPage
     * @return CursorPaginator
     */
    public function getPublicFeed(int $perPage = 20): CursorPaginator
    {
        return $this->postRepository->getPublicFeed($perPage);
    }

    /**
     * Get posts by a specific user.
     *
     * @param string $userId
     * @param int $perPage
     * @return CursorPaginator
     */
    public function getUserPosts(string $userId, int $perPage = 20): CursorPaginator
    {
        return $this->postRepository->getUserPosts($userId, $perPage);
    }
}
