<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/welcome', function () {
    return view('welcome');
});

Route::get('/', function () {
    if (auth()->check()) {
        // pass the user because the share function doesnt not work
        return Inertia::render('Home', [
            'user' => auth()->user(),
        ]);
    }

    return Inertia::render('Auth/Login');
})->name('home');

// auth
Route::get('/login', [AuthController::class, 'loginCreate'])->middleware('guest');
Route::post('/login-ajax', [AuthController::class, 'loginAjax'])->middleware('guest');
Route::get('/register', [AuthController::class, 'registerCreate'])->middleware('guest');
Route::post('/register-ajax', [AuthController::class, 'registerAjax'])->middleware('guest');
Route::delete('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Authenticated quiz routes
Route::middleware(['auth'])->group(function () {
    Route::get('/quiz', [QuizController::class, 'index'])->name('quiz.home');

    // API endpoint for fetching questions and userstatus
    Route::get('/api/questions', [QuizController::class, 'getQuestionsApi'])->name('api.questions');
    Route::get('/user-status', [UserController::class, 'status'])->name('api.user-status');
    Route::get('/api/leaderboard', [UserController::class, 'getAllPlayers'])->name('api.leaderboard');
    Route::get('/game-state', [GameController::class, 'status'])->name('api.game-state');

    // Admin-specific actions
    Route::post('/admin/questions', [QuizController::class, 'store'])->name('admin.questions.store');
    Route::post('/admin/questions/{question}/activate', [QuizController::class, 'activateQuestion'])->name('admin.questions.activate');
    Route::post('/admin/questions/{question}/verify-answer', [QuizController::class, 'verifyAnswer'])->name('admin.questions.verify');
    Route::post('/admin/questions/{question}/conclude', [QuizController::class, 'concludeQuestion'])->name('admin.questions.conclude');
    Route::post('/game-restart', [GameController::class, 'restart'])->name('admin.game-restart');
    // Player-specific actions
    Route::post('/player/questions/{question}/claim', [QuizController::class, 'claimQuestion'])->name('player.questions.claim');
    Route::post('/player/questions/{question}/submit-answer', [QuizController::class, 'submitAnswer'])->name('player.questions.submit-answer');
});
