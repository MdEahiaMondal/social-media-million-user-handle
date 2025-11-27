<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            PostSeeder::class,
            FakeFeedSeeder::class, // 500 fake posts for testing infinite scroll
            CommentSeeder::class,
            LikeSeeder::class,
        ]);

        $this->command->info('Database seeded successfully!');
    }
}
