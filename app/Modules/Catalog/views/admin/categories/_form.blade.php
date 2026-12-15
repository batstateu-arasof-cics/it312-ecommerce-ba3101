<div>
    <label for="name" class="block text-sm font-medium mb-1">Name</label>
    <input id="name" name="name" type="text" maxlength="255" required
           value="{{ old('name', $category->name ?? '') }}"
           class="w-full border rounded px-3 py-2">
    @error('name')
        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="parent_id" class="block text-sm font-medium mb-1">Parent category (optional)</label>
    <select id="parent_id" name="parent_id" class="w-full border rounded px-3 py-2">
        <option value="">No parent</option>
        @foreach ($categories as $parentCategory)
            <option value="{{ $parentCategory->id }}"
                @selected((string) old('parent_id', $category->parent_id ?? '') === (string) $parentCategory->id)>
                {{ $parentCategory->name }}
            </option>
        @endforeach
    </select>
    @error('parent_id')
        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
    @enderror
</div>

<p class="text-sm text-gray-500">
    The URL slug is generated from the category name.
    @isset($category)
        Current slug: <span class="font-medium">{{ $category->slug }}</span>
    @endisset
</p>
