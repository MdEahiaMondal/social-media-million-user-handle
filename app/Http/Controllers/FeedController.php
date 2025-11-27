<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostResource;
use App\Services\FeedService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeedController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected FeedService $feedService
    ) {}

    /**
     * Get the feed for the authenticated user.
     * Returns public posts and user's own private posts, optimized for high-scale.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 20);
        $perPage = min($perPage, 50); // Limit max per page to 50

        $userId = auth()->id();

        $feed = $this->feedService->getUserFeed($userId, $perPage);

        // Transform data but keep paginator for cursor info
        $items = PostResource::collection($feed->items())->resolve();

        return response()->json([
            'success' => true,
            'message' => 'Feed retrieved successfully',
            'data' => $items,
            'meta' => [
                'per_page' => $feed->perPage(),
                'next_cursor' => $feed->nextCursor()?->encode(),
                'prev_cursor' => $feed->previousCursor()?->encode(),
            ],
        ]);
    }
}
