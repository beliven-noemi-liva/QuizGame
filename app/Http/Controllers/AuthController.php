<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function registerCreate()
    {
        return Inertia::render('Auth/Register');
    }

    public function loginCreate()
    {
        return Inertia::render('Auth/Login');
    }

    public function registerAjax(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'unique:users'],
            'password' => ['required', \Illuminate\Validation\Rules\Password::min(6)],
            'role' => ['required', 'in:player,admin'],
        ]);

        $user = \App\Models\User::create([
            'name' => $data['name'],
            'password' => \Hash::make($data['password']),
            'role' => $data['role'],
        ]);

        \Auth::login($user);

        return response()->json(['success' => true], 200);
    }

    public function loginAjax(Request $request)
    {
        $attributes = $request->validate([
            'name' => ['required'],
            'password' => ['required'],
        ]);

        if (! \Auth::attempt($attributes)) {
            return response()->json([
                'errors' => [
                    'name' => ['Sorry, those credentials do not match.'],
                ],
            ], 422);
        }

        $request->session()->regenerate();

        return response()->json(['success' => true], 200);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');

    }
}
