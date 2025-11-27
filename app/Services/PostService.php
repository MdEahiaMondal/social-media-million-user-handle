<?php

namespace App\Services;

use App\DTO\Post\CreatePostDTO;
use App\DTO\Post\UpdatePostDTO;
use App\Models\Post;
use App\Repositories\Interfaces\PostRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PostService
{
    public function __construct(
        protected PostRepositoryInterface $postRepository
    ) {}

    /**
     * Get feed for authenticated user.
     *
     * @param string $userId
     * @param int $perPage
     * @return CursorPaginator
     */
    public function getFeed(string $userId, int $perPage = 20): CursorPaginator
    {
        return $this->postRepository->getFeed($userId, $perPage);
    }

    /**
     * Get a single post.
     *
     * @param string $id
     * @return Post|null
     */
    public function getPost(string $id): ?Post
    {
        return $this->postRepository->find($id);
    }

    /**
     * Create a new post.
     *
     * @param CreatePostDTO $dto
     * @param UploadedFile|null $image
     * @return Post
     */
    public function createPost(CreatePostDTO $dto, ?UploadedFile $image = null): Post
    {
        $data = $dto->toArray();

        if ($image) {
            $data['content_image'] = $this->uploadImage($image);
        }

        return $this->postRepository->create($data);
    }

    /**
     * Update a post.
     *
     * @param string $id
     * @param UpdatePostDTO $dto
     * @param UploadedFile|null $image
     * @return bool
     */
    public function updatePost(string $id, UpdatePostDTO $dto, ?UploadedFile $image = null): bool
    {
        $data = $dto->toArray();

        if ($image) {
            $post = $this->postRepository->find($id);

            // Delete old image if exists
            if ($post && $post->content_image) {
                $this->deleteImage($post->content_image);
            }

            $data['content_image'] = $this->uploadImage($image);
        }

        return $this->postRepository->update($id, $data);
    }

    /**
     * Delete a post.
     *
     * @param string $id
     * @return bool
     */
    public function deletePost(string $id): bool
    {
        $post = $this->postRepository->find($id);

        if ($post && $post->content_image) {
            $this->deleteImage($post->content_image);
        }

        return $this->postRepository->delete($id);
    }

    /**
     * Upload post image.
     *
     * @param UploadedFile $image
     * @return string
     */
    protected function uploadImage(UploadedFile $image): string
    {
        $path = $image->store('posts', 'public');
        return $path;
    }

    /**
     * Delete post image.
     *
     * @param string $path
     * @return bool
     */
    protected function deleteImage(string $path): bool
    {
        return Storage::disk('public')->delete($path);
    }
}
