<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();

        if ($users->isEmpty()) {
            $this->command->error('No users found. Please run UserSeeder first.');
            return;
        }

        $posts = [
            [
                'content_text' => 'Hello world! This is my first post.',
                'visibility' => 'public',
            ],
            [
                'content_text' => 'Just finished building an amazing Laravel backend!',
                'visibility' => 'public',
            ],
            [
                'content_text' => 'This is a private post only I can see.',
                'visibility' => 'private',
            ],
            [
                'content_text' => 'Learning about clean architecture and repository pattern.',
                'visibility' => 'public',
            ],
            [
                'content_text' => 'PostgreSQL + Laravel = Perfect combination!',
                'visibility' => 'public',
            ],
            [
                'content_text' => 'Working on a social feed system with 20M+ users capacity.',
                'visibility' => 'public',
            ],
            [
                'content_text' => 'JWT authentication is working perfectly!',
                'visibility' => 'public',
            ],
            [
                'content_text' => 'My secret project... shh!',
                'visibility' => 'private',
            ],
            [
                'content_text' => 'Service layer pattern makes code so clean and maintainable.',
                'visibility' => 'public',
            ],
            [
                'content_text' => 'Testing the feed with cursor pagination.',
                'visibility' => 'public',
            ],
        ];

        foreach ($posts as $index => $postData) {
            $user = $users->random();

            Post::create([
                'user_id' => $user->id,
                'content_text' => $postData['content_text'],
                'visibility' => 'public',
            ]);
        }

        $this->command->info('Posts seeded successfully!');
    }
}
