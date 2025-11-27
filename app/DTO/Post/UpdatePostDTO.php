<?php

namespace App\DTO\Post;

class UpdatePostDTO
{
    public function __construct(
        public readonly ?string $content_text = null,
        public readonly ?string $content_image = null,
        public readonly ?string $visibility = null,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            content_text: $data['content_text'] ?? null,
            content_image: $data['content_image'] ?? null,
            visibility: $data['visibility'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'content_text' => $this->content_text,
            'content_image' => $this->content_image,
            'visibility' => $this->visibility,
        ], fn($value) => $value !== null);
    }
}
