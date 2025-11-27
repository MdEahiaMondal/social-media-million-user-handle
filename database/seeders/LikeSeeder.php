<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class LikeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        $posts = Post::where('visibility', 'public')->get();
        $comments = Comment::all();

        if ($users->isEmpty() || $posts->isEmpty()) {
            $this->command->error('No users or posts found. Please run previous seeders first.');
            return;
        }

        // Like posts
        foreach ($posts as $post) {
            $numLikes = rand(1, 5);
            $likers = $users->random($numLikes);

            foreach ($likers as $user) {
                Like::create([
                    'user_id' => $user->id,
                    'likeable_id' => $post->id,
                    'likeable_type' => Post::class,
                ]);
            }
        }

        // Like comments
        foreach ($comments as $comment) {
            if (rand(0, 1)) { // 50% chance to get likes
                $numLikes = rand(1, 3);
                $likers = $users->random(min($numLikes, $users->count()));

                foreach ($likers as $user) {
                    try {
                        Like::create([
                            'user_id' => $user->id,
                            'likeable_id' => $comment->id,
                            'likeable_type' => Comment::class,
                        ]);
                    } catch (\Exception $e) {
                        // Skip duplicate likes (unique constraint)
                        continue;
                    }
                }
            }
        }

        $this->command->info('Likes seeded successfully!');
    }
}
