<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FakeFeedSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Creates 500 fake posts for testing infinite scroll
     */
    public function run(): void
    {
        $users = User::all();

        if ($users->isEmpty()) {
            $this->command->info('No users found. Creating test users first...');
            $this->call(UserSeeder::class);
            $users = User::all();
        }

        // Sample content templates
        $contentTemplates = [
            "Just had an amazing day! 🌟 #blessed #goodvibes",
            "Working on a new project. Can't wait to share it with you all! 💻",
            "Coffee and code - the perfect combination ☕️ #developer #coding",
            "Beautiful sunset today! Nature never disappoints 🌅",
            "Finally finished reading that book I started months ago 📚",
            "Weekend vibes! Who else is enjoying their day off? 🎉",
            "Learning something new every day. Growth mindset! 📈",
            "Grateful for all the support from my friends and family ❤️",
            "Just discovered an amazing new restaurant in town 🍕",
            "Morning workout done! Starting the day right 💪",
            "Can't believe it's already {month}! Time flies so fast ⏰",
            "Sharing my thoughts on the latest tech trends 🚀",
            "Music is the universal language of mankind 🎵",
            "Exploring new places and making memories 🗺️",
            "Sometimes you just need a break. Self-care is important! 🧘",
            "Excited about the upcoming project launch! Stay tuned 📢",
            "The best investment you can make is in yourself 💎",
            "Happiness is homemade 🏠",
            "Dream big, work hard, stay focused 🎯",
            "Every day is a new opportunity to grow 🌱",
            "Throwback to that amazing trip! Missing those days 📸",
            "Success is not final, failure is not fatal 💫",
            "Living my best life one day at a time ✨",
            "Just had the most productive meeting ever! 📊",
            "Cooking something special tonight 👨‍🍳",
            "The journey of a thousand miles begins with a single step 👣",
            "Celebrating small wins today 🏆",
            "Innovation distinguishes between a leader and a follower 💡",
            "Good friends are like stars - always there for you ⭐",
            "Making progress on my fitness goals! 🏃",
            "Technology is changing the world 🌍",
            "Quality time with family is priceless 👨‍👩‍👧‍👦",
            "Learning to code was the best decision I ever made 👨‍💻",
            "The only way to do great work is to love what you do 💼",
            "Spreading positivity one post at a time 😊",
            "New month, new goals, new achievements 📅",
            "Art is not what you see, but what you make others see 🎨",
            "Health is wealth - never forget that! 🍎",
            "Building something amazing with my team 🤝",
            "Persistence is the key to success 🔑",
        ];

        $months = ['January', 'February', 'March', 'April', 'May', 'June',
                   'July', 'August', 'September', 'October', 'November', 'December'];

        $this->command->info('Creating 500 fake posts...');

        $bar = $this->command->getOutput()->createProgressBar(500);
        $bar->start();

        for ($i = 0; $i < 500; $i++) {
            $user = $users->random();
            $content = $contentTemplates[array_rand($contentTemplates)];

            // Replace {month} placeholder if exists
            $content = str_replace('{month}', $months[array_rand($months)], $content);

            // Add some variation to content
            if (rand(0, 1)) {
                $content .= "\n\nWhat do you think? Let me know in the comments! 👇";
            }

            // Random date within last 30 days
            $createdAt = now()->subDays(rand(0, 30))->subHours(rand(0, 23))->subMinutes(rand(0, 59));

            Post::create([
                'user_id' => $user->id,
                'content_text' => $content,
                'content_image' => null,
                'visibility' => rand(0, 10) > 2 ? 'public' : 'private', // 80% public, 20% private
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $bar->advance();
        }

        $bar->finish();
        $this->command->newLine();
        $this->command->info('✅ 500 fake posts created successfully!');
    }
}
