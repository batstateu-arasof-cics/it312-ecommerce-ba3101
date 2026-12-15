@extends('layouts.app')

@section('title', 'Forgot password')

@section('content')
<div class="max-w-sm mx-auto bg-white rounded shadow p-6">
    <h1 class="text-xl font-bold mb-4">Forgot password</h1>

    @if (session('status'))
        <p role="status" class="text-sm mb-4">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <ul class="text-sm text-red-700 mb-4" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="w-full border rounded px-3 py-2">
        </div>
        <button class="w-full bg-gray-900 text-white rounded py-2">Send reset link</button>
    </form>

    <p class="text-sm mt-4"><a href="{{ route('login') }}" class="underline">Back to login</a></p>
</div>
@endsection
