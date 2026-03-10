<?php

namespace App\Http\Controllers;

use App\Events\GameUpdated;
use App\Models\GameState;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class QuizController extends Controller
{
    // get the question maybe to delete
    public function index()
    {
        $user = Auth::user();

        $questions = Question::with(['claimedBy', 'winner'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($question) {
                // Add non-persistent attributes
                $question->claimed_by_name = $question->claimedBy?->name;
                $question->winner_name = $question->winner?->name;

                return $question;
            });

        return Inertia::render('Home', [
            'user' => $user,
            'questions' => $questions,
        ]);
    }

    // API: get the question
    public function getQuestionsApi()
    {
        $questions = Question::with(['claimedBy', 'winner'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($question) {
                // Add non-persistent attributes
                $question->claimed_by_name = $question->claimedBy?->name;
                $question->winner_name = $question->winner?->name;

                return $question;
            });

        return response()->json(['questions' => $questions]);
    }

    // PLAYER: claim a action
    public function claimQuestion(Question $question)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'player') {
            abort(403, 'Only players can claim questions.');
        }

        // Race condition check: ensure it's active AND not yet claimed by anyone
        $latestQuestionState = Question::find($question->id);

        if ($latestQuestionState->status !== 'active' || $latestQuestionState->claimed_by !== null) {
            return back()->with('error', 'Question is not active or already claimed.');
        }
        // update status and the user claimed and stop the timer
        $latestQuestionState->update([
            'status' => 'claimed',
            'claimed_by' => $user->id,
            'claimed_at' => now(),
            'started_at' => null,
        ]);
        broadcast(new GameUpdated);

        return back()->with('success', 'Question claimed!');
    }

    // PLAYER: Submit an answer for a claimed question.
    public function submitAnswer(Request $request, Question $question)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'player') {
            abort(403, 'Only players can submit answers.');
        }

        $validated = $request->validate([
            'answer_text' => ['required', 'string', 'max:500'],
        ]);

        // Ensure the question is in 'claimed' status and claimed by the current user.
        if ($question->status !== 'claimed' || $question->claimed_by !== $user->id) {
            return back()->with('error', 'You cannot submit an answer for this question at this time.');
        }

        // Store the player's answer and update the question status.
        $question->update([
            'answer' => $validated['answer_text'],
            'status' => 'answered',
        ]);
        broadcast(new GameUpdated);

        return back()->with('success', 'Answer submitted! Waiting for admin verification.');
    }

    // ADMIN cretae a question
    public function store(Request $request)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            abort(403, 'Only admins can create questions.');
        }

        $validated = $request->validate([
            'text' => ['required', 'string', 'max:255'],
        ]);

        Question::create([
            'text' => $validated['text'],
            'status' => 'waiting',
            'timer' => 30,
            'started_at' => null,
            'claimed_by' => null,
            'claimed_at' => null,
            'answer' => null,
            'verified' => null,
            'winner_id' => null,
        ]);
        broadcast(new GameUpdated);

        return redirect()->route('quiz.home')->with('success', 'Question created successfully!');
    }

    // ADMIN: activate a question
    public function activateQuestion(Question $question)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            abort(403, 'Only admins can activate questions.');
        }

        // check for question status
        if ($question->status !== 'waiting') {
            return back()->with('error', 'Question is not in "waiting" status and cannot be activated.');
        }

        // Ensure there's only one active question at a time if that's a rule
        Question::where('status', 'active')->update(['status' => 'finished', 'started_at' => null]);
        Question::where('status', 'claimed')->update(['status' => 'finished', 'started_at' => null]);

        $question->update([
            'status' => 'active',
            'started_at' => now(),
        ]);
        broadcast(new GameUpdated);

        return back()->with('success', 'Question activated and timer started!');
    }

    // ADMIN: Verify a question and award point to claimed player
    public function verifyAnswer(Request $request, Question $question)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            abort(403, 'Only admins can verify answers.');
        }

        if ($question->status !== 'answered') {
            return back()->with('error', 'Question is not in "answered" status.');
        }

        $validated = $request->validate([
            'is_correct' => ['required', 'boolean'],
        ]);

        $question->update([
            'verified' => $validated['is_correct'],
        ]);

        // If correct, award point to claimed player
        if ($validated['is_correct'] && $question->claimedBy) {
            $claimedPlayer = $question->claimedBy;
            $claimedPlayer->increment('points');
            $question->update([
                'winner_id' => $claimedPlayer->id,
                'status' => 'finished',
            ]);

            // Check if player reached 5 points to end the game
            if ($claimedPlayer->points >= 5) {
                $gameState = GameState::getGameState();
                $gameState->update([
                    'is_game_over' => true,
                    'winner_id' => $claimedPlayer->id,
                    'winner_name' => $claimedPlayer->name,
                ]);
            }
        } elseif (! $validated['is_correct'] && $question->claimedBy) {
            // If incorrect, eliminate the player
            $claimedPlayer = $question->claimedBy;
            $claimedPlayer->update(['eliminated' => true]);
            // 10s to other player to claim
            $question->update([
                'status' => 'active',
                'started_at' => now(),
                'timer' => '10',
                'claimed_by' => null,
                'claimed_at' => null,
                'answer' => null,
            ]);
        }
        broadcast(new GameUpdated);

        return back()->with('success', 'Answer verified!');
    }

    // ADMIN: function to finished a answe when the timer is out or the answer is correct
    // maybe to delete
    public function concludeQuestion(Question $question)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            abort(403, 'Only admins can conclude questions.');
        }

        if (in_array($question->status, ['answered', 'finished'])) {
            return back()->with('error', 'Question is already concluded or answered.');
        }

        $question->update([
            'status' => 'finished',
            'started_at' => null,

        ]);
        broadcast(new GameUpdated);

        return back()->with('success', 'Question concluded.');
    }
}
