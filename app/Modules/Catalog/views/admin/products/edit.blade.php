@extends('layouts.app')

@section('title', 'Edit '.$product->name)

@section('content')
<h1 class="text-2xl font-bold mb-6">Edit product</h1>

<form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="bg-white rounded shadow p-6 space-y-5">
    @csrf
    @method('PUT')
    @include('catalog::admin.products._form')

    <div class="flex gap-3">
        <button type="submit" class="bg-gray-900 text-white rounded px-4 py-2">Update product</button>
        <a href="{{ route('admin.products.show', $product) }}" class="border rounded px-4 py-2">Cancel</a>
    </div>
</form>
@endsection
