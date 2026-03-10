<?php

namespace App\Http\Controllers;

use App\Events\GameUpdated;
use App\Models\GameState;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GameController extends Controller
{
    /**
     * Handle the request to restart the game.
     * Resets player points, eliminations, and most questions.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function restart(Request $request)
    {
        // Require admin role
        if (! $request->user() || $request->user()->role !== 'admin') {
            abort(403, 'Unauthorized. Only admins can restart the game.');
        }

        // Using DB::transaction
        DB::transaction(function () {
            // 1. Reset all player points and eliminated status
            User::where('role', 'player')->update([
                'points' => 0,
                'eliminated' => false,
            ]);

            // 2. Reset the global game state to not game over
            $gameState = GameState::getGameState();
            $gameState->update([
                'is_game_over' => false,
                'winner_id' => null,
                'winner_name' => null,
            ]);

            // 3. Delete all questions EXCEPT those with status 'waiting'
            Question::where('status', '!=', 'waiting')->delete();

            // 4. Ensure any remaining 'waiting' questions are clean
            Question::where('status', 'waiting')->update([
                'claimed_by' => null,
                'claimed_at' => null,
                'answer' => null,
                'verified' => null,
                'winner_id' => null,
                'timer' => 30, // Reset timer to default
            ]);
        });
        broadcast(new GameUpdated);

        return response()->json(['message' => 'Game has been restarted successfully.']);
    }

    // Get gamestatus
    public function status(Request $request)
    {
        $gameState = GameState::getGameState();

        // Return only the specific data needed by the frontend
        return response()->json([
            'is_game_over' => $gameState->is_game_over,
            'winner_id' => $gameState->winner_id,
            'winner_name' => $gameState->winner_name,
        ]);
    }
}
