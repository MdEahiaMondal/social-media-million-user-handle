<?php

namespace App\DTO\Comment;

class CreateCommentDTO
{
    public function __construct(
        public readonly string $user_id,
        public readonly string $post_id,
        public readonly string $comment_text,
        public readonly ?string $parent_id = null,
    ) {}

    public static function fromRequest(array $data, string $userId, string $postId): self
    {
        return new self(
            user_id: $userId,
            post_id: $postId,
            comment_text: $data['comment_text'],
            parent_id: $data['parent_id'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'user_id' => $this->user_id,
            'post_id' => $this->post_id,
            'comment_text' => $this->comment_text,
            'parent_id' => $this->parent_id,
        ];
    }
}
