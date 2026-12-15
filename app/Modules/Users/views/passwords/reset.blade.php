@extends('layouts.app')

@section('title', 'Reset password')

@section('content')
<div class="max-w-sm mx-auto bg-white rounded shadow p-6">
    <h1 class="text-xl font-bold mb-4">Reset password</h1>

    @if ($errors->any())
        <ul class="text-sm text-red-700 mb-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="block text-sm mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label for="password" class="block text-sm mb-1">New password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm mb-1">Confirm new password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="w-full border rounded px-3 py-2">
        </div>
        <button class="w-full bg-gray-900 text-white rounded py-2">Reset password</button>
    </form>
</div>
@endsection
