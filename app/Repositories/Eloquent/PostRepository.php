<?php

namespace App\Repositories\Eloquent;

use App\Models\Like;
use App\Models\Post;
use App\Repositories\Interfaces\PostRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PostRepository implements PostRepositoryInterface
{
    public function __construct(
        protected Post $model
    ) {}

    public function all(): Collection
    {
        return $this->model->all();
    }

    public function find(string $id): ?Post
    {
        return $this->model->with(['user:id,first_name,last_name', 'likes', 'comments'])
                           ->withCount(['likes', 'comments'])
                           ->find($id);
    }

    public function create(array $data): Post
    {
        return $this->model->create($data);
    }

    public function update(string $id, array $data): bool
    {
        $post = $this->model->find($id);

        if (!$post) {
            return false;
        }

        return $post->update($data);
    }

    public function delete(string $id): bool
    {
        $post = $this->model->find($id);

        if (!$post) {
            return false;
        }

        return $post->delete();
    }

    public function getFeed(string $userId, int $perPage = 20): CursorPaginator
    {
        return $this->model->query()
            ->with([
                'user:id,first_name,last_name',
                'likes:id,user_id,likeable_id'
            ])
            ->withCount(['likes', 'comments'])
            ->addSelect([
                'is_liked_by_me' => Like::select(DB::raw('count(*)'))
                    ->whereColumn('likeable_id', 'posts.id')
                    ->where('likeable_type', Post::class)
                    ->where('user_id', $userId)
            ])
            ->where(function($query) use ($userId) {
                $query->where('visibility', 'public')
                      ->orWhere(function($q) use ($userId) {
                          $q->where('user_id', $userId)
                            ->where('visibility', 'private');
                      });
            })
            ->orderByDesc('created_at')
            ->cursorPaginate($perPage);
    }

    public function getPublicFeed(int $perPage = 20): CursorPaginator
    {
        return $this->model->query()
            ->with([
                'user:id,first_name,last_name',
                'likes:id,user_id,likeable_id'
            ])
            ->withCount(['likes', 'comments'])
            ->where('visibility', 'public')
            ->orderByDesc('created_at')
            ->cursorPaginate($perPage);
    }

    public function getUserPosts(string $userId, int $perPage = 20): CursorPaginator
    {
        return $this->model->query()
            ->with([
                'user:id,first_name,last_name',
                'likes:id,user_id,likeable_id'
            ])
            ->withCount(['likes', 'comments'])
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->cursorPaginate($perPage);
    }
}
