<?php

namespace App\Http\Controllers;

use App\Http\Requests\Like\ToggleLikeRequest;
use App\Http\Resources\LikeResource;
use App\Http\Resources\UserResource;
use App\Models\Comment;
use App\Models\Post;
use App\Services\LikeService;
use App\Traits\ApiResponseTrait;

class LikeController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected LikeService $likeService
    ) {}

    /**
     * Toggle like on a post.
     */
    public function togglePostLike(ToggleLikeRequest $request, string $postId)
    {
        $result = $this->likeService->toggleLike(
            auth()->id(),
            $postId,
            Post::class
        );

        return $this->successResponse(
            $result,
            $result['action'] === 'liked' ? 'Post liked' : 'Post unliked'
        );
    }

    /**
     * Toggle like on a comment.
     */
    public function toggleCommentLike(ToggleLikeRequest $request, string $commentId)
    {
        $result = $this->likeService->toggleLike(
            auth()->id(),
            $commentId,
            Comment::class
        );

        return $this->successResponse(
            $result,
            $result['action'] === 'liked' ? 'Comment liked' : 'Comment unliked'
        );
    }

    /**
     * Get users who liked a post.
     */
    public function getPostLikes(string $postId)
    {
        $likes = $this->likeService->getLikers($postId, Post::class);

        return $this->successResponse(
            UserResource::collection($likes->pluck('user')),
            'Likes retrieved successfully'
        );
    }

    /**
     * Get users who liked a comment.
     */
    public function getCommentLikes(string $commentId)
    {
        $likes = $this->likeService->getLikers($commentId, Comment::class);

        return $this->successResponse(
            UserResource::collection($likes->pluck('user')),
            'Likes retrieved successfully'
        );
    }
}
