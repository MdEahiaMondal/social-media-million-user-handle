<?php

namespace App\Http\Controllers;

use App\DTO\Post\CreatePostDTO;
use App\DTO\Post\UpdatePostDTO;
use App\Http\Requests\Post\CreatePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Services\PostService;
use App\Traits\ApiResponseTrait;

class PostController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected PostService $postService
    ) {}

    /**
     * Get feed for authenticated user.
     */
    public function index()
    {
        $feed = $this->postService->getFeed(auth()->id());

        return $this->paginatedResponse(
            $feed,
            'Feed retrieved successfully'
        );
    }

    /**
     * Get a single post.
     */
    public function show(string $id)
    {
        $post = $this->postService->getPost($id);

        if (!$post) {
            return $this->notFoundResponse('Post not found');
        }

        // Check authorization for private posts
        if ($post->isPrivate() && !$post->isOwnedBy(auth()->user())) {
            return $this->forbiddenResponse('You do not have permission to view this post');
        }

        return $this->successResponse(
            new PostResource($post),
            'Post retrieved successfully'
        );
    }

    /**
     * Create a new post.
     */
    public function store(CreatePostRequest $request)
    {
        $dto = CreatePostDTO::fromRequest(
            $request->validated(),
            auth()->id()
        );

        $post = $this->postService->createPost(
            $dto,
            $request->file('content_image')
        );

        return $this->successResponse(
            new PostResource($post),
            'Post created successfully',
            201
        );
    }

    /**
     * Update a post.
     */
    public function update(UpdatePostRequest $request, string $id)
    {
        $post = $this->postService->getPost($id);

        if (!$post) {
            return $this->notFoundResponse('Post not found');
        }

        // Check authorization
        if (!$post->isOwnedBy(auth()->user())) {
            return $this->forbiddenResponse('You do not have permission to update this post');
        }

        $dto = UpdatePostDTO::fromRequest($request->validated());

        $this->postService->updatePost(
            $id,
            $dto,
            $request->file('content_image')
        );

        $updatedPost = $this->postService->getPost($id);

        return $this->successResponse(
            new PostResource($updatedPost),
            'Post updated successfully'
        );
    }

    /**
     * Delete a post.
     */
    public function destroy(string $id)
    {
        $post = $this->postService->getPost($id);

        if (!$post) {
            return $this->notFoundResponse('Post not found');
        }

        // Check authorization
        if (!$post->isOwnedBy(auth()->user())) {
            return $this->forbiddenResponse('You do not have permission to delete this post');
        }

        $this->postService->deletePost($id);

        return $this->successResponse(null, 'Post deleted successfully');
    }
}
