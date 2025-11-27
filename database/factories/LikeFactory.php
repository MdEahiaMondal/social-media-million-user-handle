<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Like>
 */
class LikeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Like::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $likeableType = fake()->randomElement([Post::class, Comment::class]);

        return [
            'user_id' => User::factory(),
            'likeable_id' => $likeableType === Post::class ? Post::factory() : Comment::factory(),
            'likeable_type' => $likeableType,
            'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
        ];
    }

    /**
     * Indicate that the like is for a post.
     */
    public function forPost(?string $postId = null): static
    {
        return $this->state(fn (array $attributes) => [
            'likeable_id' => $postId ?? Post::factory(),
            'likeable_type' => Post::class,
        ]);
    }

    /**
     * Indicate that the like is for a comment.
     */
    public function forComment(?string $commentId = null): static
    {
        return $this->state(fn (array $attributes) => [
            'likeable_id' => $commentId ?? Comment::factory(),
            'likeable_type' => Comment::class,
        ]);
    }
}
