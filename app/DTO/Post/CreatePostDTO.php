<?php

namespace App\DTO\Post;

class CreatePostDTO
{
    public function __construct(
        public readonly string $user_id,
        public readonly ?string $content_text,
        public readonly ?string $content_image,
        public readonly string $visibility = 'public',
    ) {}

    public static function fromRequest(array $data, string $userId): self
    {
        return new self(
            user_id: $userId,
            content_text: $data['content_text'] ?? null,
            content_image: $data['content_image'] ?? null,
            visibility: $data['visibility'] ?? 'public',
        );
    }

    public function toArray(): array
    {
        return [
            'user_id' => $this->user_id,
            'content_text' => $this->content_text,
            'content_image' => $this->content_image,
            'visibility' => $this->visibility,
        ];
    }
}
