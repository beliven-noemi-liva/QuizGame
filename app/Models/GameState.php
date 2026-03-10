<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GameState extends Model
{
    use HasFactory;

    // Specify the table name explicitly
    protected $table = 'game_state';

    protected $fillable = [
        'is_game_over',
        'winner_id',
        'winner_name',
    ];

    protected $casts = [
        'is_game_over' => 'boolean',
    ];

    // get the user that won the game
    public function winner()
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    // get the game
    public static function getGameState()
    {
        // Ensure there's always a record with ID 1
        return static::firstOrCreate(['id' => 1], [
            'is_game_over' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
