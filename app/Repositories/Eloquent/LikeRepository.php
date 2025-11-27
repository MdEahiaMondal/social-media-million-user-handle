<?php

namespace App\Repositories\Eloquent;

use App\Models\Like;
use App\Repositories\Interfaces\LikeRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class LikeRepository implements LikeRepositoryInterface
{
    public function __construct(
        protected Like $model
    ) {}

    public function all(): Collection
    {
        return $this->model->all();
    }

    public function find(string $id): ?Like
    {
        return $this->model->find($id);
    }

    public function create(array $data): Like
    {
        return $this->model->create($data);
    }

    public function delete(string $id): bool
    {
        $like = $this->find($id);

        if (!$like) {
            return false;
        }

        return $like->delete();
    }

    public function findByUserAndLikeable(string $userId, string $likeableId, string $likeableType): ?Like
    {
        return $this->model->where('user_id', $userId)
                           ->where('likeable_id', $likeableId)
                           ->where('likeable_type', $likeableType)
                           ->first();
    }

    public function getLikesByLikeable(string $likeableId, string $likeableType): Collection
    {
        return $this->model->with('user:id,first_name,last_name')
                           ->where('likeable_id', $likeableId)
                           ->where('likeable_type', $likeableType)
                           ->get();
    }

    public function toggleLike(string $userId, string $likeableId, string $likeableType): array
    {
        $like = $this->findByUserAndLikeable($userId, $likeableId, $likeableType);

        if ($like) {
            // Unlike
            $like->delete();
            $likesCount = $this->getLikesCount($likeableId, $likeableType);
            return [
                'action' => 'unliked',
                'liked' => false,
                'likes_count' => $likesCount,
            ];
        }

        // Like
        $this->create([
            'user_id' => $userId,
            'likeable_id' => $likeableId,
            'likeable_type' => $likeableType,
        ]);

        $likesCount = $this->getLikesCount($likeableId, $likeableType);
        return [
            'action' => 'liked',
            'liked' => true,
            'likes_count' => $likesCount,
        ];
    }

    public function getLikesCount(string $likeableId, string $likeableType): int
    {
        return $this->model->where('likeable_id', $likeableId)
                           ->where('likeable_type', $likeableType)
                           ->count();
    }
}
