<?php

namespace Database\Factories;

use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuestionFactory extends Factory
{
    protected $model = Question::class;

    public function definition()
    {
        return [
            'text' => $this->faker->sentence(6),
            'status' => 'waiting',
            'timer' => 30,
            'claimed_by' => null,
            'claimed_at' => null,
            'answer' => null,
            'verified' => null,
            'winner_id' => null,
        ];
    }
}
