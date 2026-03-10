<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class GameStateFactory extends Factory
{
    public function definition()
    {
        return [
            'id' => 0,
            'is_game_over' => false,
            'winner_id' => null,
        ];
    }
}
