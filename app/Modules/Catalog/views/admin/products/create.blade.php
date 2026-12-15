@extends('layouts.app')

@section('title', 'Create product')

@section('content')
<h1 class="text-2xl font-bold mb-6">Create product</h1>

<form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" class="bg-white rounded shadow p-6 space-y-5">
    @csrf
    @include('catalog::admin.products._form')

    <div class="flex gap-3">
        <button type="submit" class="bg-gray-900 text-white rounded px-4 py-2">Create product</button>
        <a href="{{ route('admin.products.index') }}" class="border rounded px-4 py-2">Cancel</a>
    </div>
</form>
@endsection
