<?php

namespace App\DTO\Comment;

class CreateReplyDTO
{
    public function __construct(
        public readonly string $user_id,
        public readonly string $post_id,
        public readonly string $parent_id,
        public readonly string $comment_text,
    ) {}

    public static function fromRequest(array $data, string $userId, string $postId, string $parentId): self
    {
        return new self(
            user_id: $userId,
            post_id: $postId,
            parent_id: $parentId,
            comment_text: $data['comment_text'],
        );
    }

    public function toArray(): array
    {
        return [
            'user_id' => $this->user_id,
            'post_id' => $this->post_id,
            'parent_id' => $this->parent_id,
            'comment_text' => $this->comment_text,
        ];
    }
}
