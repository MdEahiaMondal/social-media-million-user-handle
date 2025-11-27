<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'post_id' => $this->post_id,
            'parent_id' => $this->parent_id,
            'comment_text' => $this->comment_text,
            'likes_count' => $this->when(isset($this->likes_count), $this->likes_count),
            'replies_count' => $this->when(isset($this->replies_count), $this->replies_count),
            'replies' => CommentResource::collection($this->whenLoaded('replies')),
            'is_reply' => $this->isReply(),
            'is_liked_by_me' => $this->when(isset($this->is_liked_by_me), (bool) $this->is_liked_by_me),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
