@extends('layouts.app')
@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">
    <h1 class="text-2xl font-bold text-gray-900 mb-2">Forgot your password?</h1>
    <p class="text-gray-500 text-sm mb-6">Enter your email and we'll send you a link to reset it.</p>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
            @error('email')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
            class="w-full bg-blue-600 text-white py-2.5 rounded-lg text-sm font-medium hover:bg-blue-700 transition">
            Send Reset Link
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-500">
        Remember your password? <a href="{{ route('login') }}" class="text-blue-600 hover:underline">Log in</a>
    </p>
</div>
@endsection
