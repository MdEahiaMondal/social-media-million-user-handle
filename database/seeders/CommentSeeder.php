<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class CommentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        $posts = Post::where('visibility', 'public')->get();

        if ($users->isEmpty() || $posts->isEmpty()) {
            $this->command->error('No users or posts found. Please run UserSeeder and PostSeeder first.');
            return;
        }

        $comments = [
            'Great post!',
            'I totally agree with this.',
            'Thanks for sharing!',
            'This is very helpful.',
            'Interesting perspective!',
            'Love it!',
            'Well said!',
            'Could you elaborate more on this?',
            'Awesome content!',
            'Keep up the good work!',
        ];

        // Create top-level comments
        foreach ($posts as $post) {
            $numComments = rand(2, 5);

            for ($i = 0; $i < $numComments; $i++) {
                $comment = Comment::create([
                    'user_id' => $users->random()->id,
                    'post_id' => $post->id,
                    'parent_id' => null,
                    'comment_text' => $comments[array_rand($comments)],
                ]);

                // Create 1-2 replies for some comments
                if (rand(0, 1)) {
                    $numReplies = rand(1, 2);

                    for ($j = 0; $j < $numReplies; $j++) {
                        Comment::create([
                            'user_id' => $users->random()->id,
                            'post_id' => $post->id,
                            'parent_id' => $comment->id,
                            'comment_text' => $comments[array_rand($comments)],
                        ]);
                    }
                }
            }
        }

        $this->command->info('Comments seeded successfully!');
    }
}
