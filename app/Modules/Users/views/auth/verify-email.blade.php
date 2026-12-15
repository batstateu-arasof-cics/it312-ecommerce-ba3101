@extends('layouts.app')

@section('title', 'Verify your email')

@section('content')
<div class="max-w-lg mx-auto bg-white rounded shadow p-6">
    <h1 class="text-xl font-bold mb-3">Verify your email address</h1>
    <p class="text-sm text-gray-600 mb-4">
        Open the verification link we sent to {{ auth()->user()->email }} to finish setting up your account.
    </p>
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button class="bg-gray-900 text-white rounded px-4 py-2">Resend verification email</button>
    </form>
</div>
@endsection
