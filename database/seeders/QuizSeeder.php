<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Seeder;

class QuizSeeder extends Seeder
{
    public function run()
    {
        // Create 1 admin
        User::factory()->create([
            'name' => 'Admin',
            'role' => 'admin',
        ]);

        // Create 8 player
        User::factory()->count(8)->create();

        // Create 10 question
        Question::factory()->count(10)->create();
    }
}
