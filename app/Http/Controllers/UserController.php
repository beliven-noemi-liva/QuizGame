<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    // Get points and eliminated status
    public function status(Request $request)
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Return only the specific data needed by the frontend
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'points' => $user->points,
            'eliminated' => $user->eliminated,
        ]);
    }

    // get all the user
    public function getAllPlayers()
    {
        // Fetch only users with the 'player' role
        $players = User::where('role', 'player')
            ->select('id', 'name', 'points', 'eliminated')
            ->orderBy('points', 'desc')
            ->get();

        return response()->json(['players' => $players]);
    }
}
