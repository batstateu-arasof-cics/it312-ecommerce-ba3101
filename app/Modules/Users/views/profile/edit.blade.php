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
        <button class="bg-gray-900 text-white rounded px-4 py-2">Save changes</button>
    </form>
</div>
@endsection
