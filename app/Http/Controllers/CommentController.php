<?php

namespace App\Http\Controllers;

use App\DTO\Comment\CreateCommentDTO;
use App\DTO\Comment\CreateReplyDTO;
use App\Http\Requests\Comment\CreateCommentRequest;
use App\Http\Requests\Comment\CreateReplyRequest;
use App\Http\Resources\CommentResource;
use App\Services\CommentService;
use App\Traits\ApiResponseTrait;

class CommentController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected CommentService $commentService
    ) {}

    /**
     * Get comments for a post.
     */
    public function index(string $postId)
    {
        $comments = $this->commentService->getPostComments($postId, auth()->id());

        return $this->successResponse(
            CommentResource::collection($comments),
            'Comments retrieved successfully'
        );
    }

    /**
     * Create a comment on a post.
     */
    public function store(CreateCommentRequest $request, string $postId)
    {
        $dto = CreateCommentDTO::fromRequest(
            $request->validated(),
            auth()->id(),
            $postId
        );

        $comment = $this->commentService->createComment($dto);

        return $this->successResponse(
            new CommentResource($comment),
            'Comment created successfully',
            201
        );
    }

    /**
     * Create a reply to a comment.
     */
    public function reply(CreateReplyRequest $request, string $commentId)
    {
        $parentComment = $this->commentService->getComment($commentId);

        if (!$parentComment) {
            return $this->notFoundResponse('Comment not found');
        }

        $dto = CreateReplyDTO::fromRequest(
            $request->validated(),
            auth()->id(),
            $parentComment->post_id,
            $commentId
        );

        $reply = $this->commentService->createReply($dto);

        return $this->successResponse(
            new CommentResource($reply),
            'Reply created successfully',
            201
        );
    }

    /**
     * Delete a comment.
     */
    public function destroy(string $id)
    {
        $comment = $this->commentService->getComment($id);

        if (!$comment) {
            return $this->notFoundResponse('Comment not found');
        }

        // Check authorization
        if (!$comment->isOwnedBy(auth()->user())) {
            return $this->forbiddenResponse('You do not have permission to delete this comment');
        }

        $this->commentService->deleteComment($id);

        return $this->successResponse(null, 'Comment deleted successfully');
    }
}
