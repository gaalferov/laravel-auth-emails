<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => Str::lower($validated['email']),
            'password' => $validated['password'],
        ]);

        Auth::login($user);

        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            Log::error('Verification email dispatch failed', ['user_id' => $user->getKey(), 'exception' => $e]);

            return redirect()->route('verification.notice')->with(
                'error',
                'We could not send your verification email. Use the Resend button to try again.'
            );
        }

        return redirect()->route('verification.notice');
    }
}
