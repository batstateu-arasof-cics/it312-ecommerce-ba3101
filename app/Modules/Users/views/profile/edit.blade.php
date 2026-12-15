@extends('layouts.app')

@section('title', 'Edit profile')

@section('content')
<div class="max-w-lg mx-auto bg-white rounded shadow p-6">
    <h1 class="text-xl font-bold mb-4">Edit profile</h1>
    <form method="POST" action="{{ route('account.update') }}" class="space-y-4">
        @csrf
        @method('PATCH')
        <div>
            <label for="name" class="block text-sm mb-1">Name</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label for="email" class="block text-sm mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email" class="w-full border rounded px-3 py-2">
        </div>
        <button class="w-full bg-gray-900 text-white rounded py-2">Save changes</button>
    </form>
</div>
@endsection
