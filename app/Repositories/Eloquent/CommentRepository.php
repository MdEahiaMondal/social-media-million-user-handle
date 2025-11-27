<?php

namespace App\Repositories\Eloquent;

use App\Models\Comment;
use App\Models\Like;
use App\Repositories\Interfaces\CommentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CommentRepository implements CommentRepositoryInterface
{
    public function __construct(
        protected Comment $model
    ) {}

    public function all(): Collection
    {
        return $this->model->all();
    }

    public function find(string $id): ?Comment
    {
        return $this->model->with(['user:id,first_name,last_name', 'likes', 'replies'])
                           ->withCount(['likes', 'replies'])
                           ->find($id);
    }

    public function create(array $data): Comment
    {
        return $this->model->create($data);
    }

    public function update(string $id, array $data): bool
    {
        $comment = $this->model->find($id);

        if (!$comment) {
            return false;
        }

        return $comment->update($data);
    }

    public function delete(string $id): bool
    {
        $comment = $this->model->find($id);

        if (!$comment) {
            return false;
        }

        return $comment->delete();
    }

    public function getPostComments(string $postId, ?string $userId = null): Collection
    {
        $query = $this->model->query()
            ->with(['user:id,first_name,last_name'])
            ->withCount(['likes', 'replies'])
            ->where('post_id', $postId)
            ->whereNull('parent_id')
            ->orderBy('created_at', 'asc');

        // Add is_liked_by_me if user is authenticated
        if ($userId) {
            $query->addSelect([
                'comments.*',
                'is_liked_by_me' => Like::select(DB::raw('count(*)'))
                    ->whereColumn('likeable_id', 'comments.id')
                    ->where('likeable_type', Comment::class)
                    ->where('user_id', $userId)
            ]);
        }

        $comments = $query->get();

        // Load replies with is_liked_by_me
        $comments->load(['replies' => function ($query) use ($userId) {
            $query->with(['user:id,first_name,last_name'])
                  ->withCount(['likes']);

            if ($userId) {
                $query->addSelect([
                    'comments.*',
                    'is_liked_by_me' => Like::select(DB::raw('count(*)'))
                        ->whereColumn('likeable_id', 'comments.id')
                        ->where('likeable_type', Comment::class)
                        ->where('user_id', $userId)
                ]);
            }
        }]);

        return $comments;
    }

    public function getCommentReplies(string $commentId, ?string $userId = null): Collection
    {
        $query = $this->model->query()
            ->with(['user:id,first_name,last_name'])
            ->withCount(['likes'])
            ->where('parent_id', $commentId)
            ->orderBy('created_at', 'asc');

        // Add is_liked_by_me if user is authenticated
        if ($userId) {
            $query->addSelect([
                'comments.*',
                'is_liked_by_me' => Like::select(DB::raw('count(*)'))
                    ->whereColumn('likeable_id', 'comments.id')
                    ->where('likeable_type', Comment::class)
                    ->where('user_id', $userId)
            ]);
        }

        return $query->get();
    }
}
