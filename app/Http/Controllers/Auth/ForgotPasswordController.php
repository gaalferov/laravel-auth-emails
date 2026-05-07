<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate(['email' => 'required|email']);

        try {
            Password::sendResetLink(['email' => Str::lower($request->input('email'))]);
        } catch (\Throwable $e) {
            Log::error('Password reset email dispatch failed', ['exception' => $e]);
        }

        return back()->with('status', __('If that email is registered, we\'ve sent a reset link.'));
    }
}
