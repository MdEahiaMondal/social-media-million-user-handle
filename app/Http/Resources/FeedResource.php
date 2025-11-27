<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeedResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * This is essentially the same as PostResource but can be customized
     * for feed-specific requirements in the future.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return (new PostResource($this->resource))->toArray($request);
    }
}
