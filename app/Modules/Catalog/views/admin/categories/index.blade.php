@extends('layouts.app')

@section('title', 'Admin categories')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Categories</h1>
    <a href="{{ route('admin.categories.create') }}" class="bg-gray-900 text-white rounded px-4 py-2">
        Add category
    </a>
</div>

<div class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="border-b text-left">
            <tr>
                <th class="p-4">Name</th>
                <th class="p-4">Slug</th>
                <th class="p-4">Parent category</th>
                <th class="p-4">Products</th>
                <th class="p-4 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($categories as $category)
                <tr class="border-b last:border-b-0">
                    <td class="p-4 font-medium">{{ $category->name }}</td>
                    <td class="p-4">{{ $category->slug }}</td>
                    <td class="p-4">{{ $category->parent?->name ?? 'Root category' }}</td>
                    <td class="p-4">{{ $category->products_count }}</td>
                    <td class="p-4">
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('admin.categories.edit', $category) }}" class="underline">Edit</a>
                            @if ($category->products_count === 0)
                                <form method="POST"
                                      action="{{ route('admin.categories.destroy', $category) }}"
                                      onsubmit="return confirm('Delete this category? Child categories will become root categories.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-700 underline">Delete</button>
                                </form>
                            @else
                                <span class="text-xs text-gray-500">Reassign products before deleting</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="p-6 text-center text-gray-500">No categories yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $categories->links() }}</div>
@endsection
