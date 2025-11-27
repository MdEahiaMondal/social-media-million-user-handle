<?php

namespace App\Services;

use App\DTO\Comment\CreateCommentDTO;
use App\DTO\Comment\CreateReplyDTO;
use App\Models\Comment;
use App\Repositories\Interfaces\CommentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class CommentService
{
    public function __construct(
        protected CommentRepositoryInterface $commentRepository
    ) {}

    /**
     * Get comments for a post.
     *
     * @param string $postId
     * @param string|null $userId
     * @return Collection
     */
    public function getPostComments(string $postId, ?string $userId = null): Collection
    {
        return $this->commentRepository->getPostComments($postId, $userId);
    }

    /**
     * Get replies for a comment.
     *
     * @param string $commentId
     * @param string|null $userId
     * @return Collection
     */
    public function getCommentReplies(string $commentId, ?string $userId = null): Collection
    {
        return $this->commentRepository->getCommentReplies($commentId, $userId);
    }

    /**
     * Create a comment on a post.
     *
     * @param CreateCommentDTO $dto
     * @return Comment
     */
    public function createComment(CreateCommentDTO $dto): Comment
    {
        return $this->commentRepository->create($dto->toArray());
    }

    /**
     * Create a reply to a comment.
     *
     * @param CreateReplyDTO $dto
     * @return Comment
     */
    public function createReply(CreateReplyDTO $dto): Comment
    {
        return $this->commentRepository->create($dto->toArray());
    }

    /**
     * Delete a comment.
     *
     * @param string $id
     * @return bool
     */
    public function deleteComment(string $id): bool
    {
        return $this->commentRepository->delete($id);
    }

    /**
     * Get a single comment.
     *
     * @param string $id
     * @return Comment|null
     */
    public function getComment(string $id): ?Comment
    {
        return $this->commentRepository->find($id);
    }
}
