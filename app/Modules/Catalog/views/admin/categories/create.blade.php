@extends('layouts.app')

@section('title', 'Create category')

@section('content')
<h1 class="text-2xl font-bold mb-6">Create category</h1>

<form method="POST" action="{{ route('admin.categories.store') }}" class="bg-white rounded shadow p-6 space-y-5">
    @csrf
    @include('catalog::admin.categories._form')

    <div class="flex gap-3">
        <button type="submit" class="bg-gray-900 text-white rounded px-4 py-2">Create category</button>
        <a href="{{ route('admin.categories.index') }}" class="border rounded px-4 py-2">Cancel</a>
    </div>
</form>
@endsection
