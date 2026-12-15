@extends('layouts.app')

@section('title', 'Edit profile')

@section('content')
<div class="max-w-lg mx-auto bg-white rounded shadow p-6">
    <h1 class="text-xl font-bold mb-4">Edit profile</h1>
    <form method="POST" action="{{ route('account.update') }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label for="name" class="block text-sm mb-1">Name</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255"
                class="w-full border rounded px-3 py-2 @error('name') border-red-500 @enderror">
            @error('name')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="email" class="block text-sm mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255"
                class="w-full border rounded px-3 py-2 @error('email') border-red-500 @enderror">
            @error('email')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>
        <div class="border-t pt-4">
            <h2 class="font-semibold mb-1">Change password</h2>
            <p class="text-sm text-gray-600 mb-3">Leave these fields blank to keep your current password.</p>
            <div class="space-y-3">
                <div>
                    <label for="current_password" class="block text-sm mb-1">Current password</label>
                    <input id="current_password" type="password" name="current_password" autocomplete="current-password"
                        class="w-full border rounded px-3 py-2 @error('current_password') border-red-500 @enderror">
                    @error('current_password')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="password" class="block text-sm mb-1">New password</label>
                    <input id="password" type="password" name="password" autocomplete="new-password"
                        class="w-full border rounded px-3 py-2 @error('password') border-red-500 @enderror">
                    @error('password')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm mb-1">Confirm new password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password"
                        class="w-full border rounded px-3 py-2">
                </div>
            </div>
        </div>
        <button class="bg-gray-900 text-white rounded px-4 py-2">Save changes</button>
    </form>
</div>
@endsection
