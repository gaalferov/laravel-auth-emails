@extends('layouts.app')
@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">
    <div class="w-14 h-14 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <svg class="w-7 h-7 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
        </svg>
    </div>

    <h1 class="text-2xl font-bold text-gray-900 mb-2 text-center">Welcome, {{ Auth::user()->name }}!</h1>
    <p class="text-gray-500 text-sm text-center mb-6">
        Your email is verified. This is a protected route only accessible to verified users.
    </p>

    <div class="bg-gray-50 rounded-lg p-4 text-sm space-y-2">
        <div class="flex justify-between">
            <span class="text-gray-500">Email</span>
            <span class="text-gray-900">{{ Auth::user()->email }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-gray-500">Verified at</span>
            <span class="text-gray-900">{{ Auth::user()->email_verified_at->format('M j, Y g:i A') }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-gray-500">Registered</span>
            <span class="text-gray-900">{{ Auth::user()->created_at->format('M j, Y g:i A') }}</span>
        </div>
    </div>
</div>
@endsection
