<div>
    <label for="category_id" class="block text-sm font-medium mb-1">Category</label>
    <select id="category_id" name="category_id" required class="w-full border rounded px-3 py-2">
        <option value="">Select a category</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id ?? '') === (string) $category->id)>
                {{ $category->name }}
            </option>
        @endforeach
    </select>
    @error('category_id')
        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="name" class="block text-sm font-medium mb-1">Name</label>
    <input id="name" name="name" type="text" maxlength="255" required
           value="{{ old('name', $product->name ?? '') }}"
           class="w-full border rounded px-3 py-2">
    @error('name')
        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="description" class="block text-sm font-medium mb-1">Description</label>
    <textarea id="description" name="description" rows="5"
              class="w-full border rounded px-3 py-2">{{ old('description', $product->description ?? '') }}</textarea>
    @error('description')
        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="price" class="block text-sm font-medium mb-1">Price</label>
    <input id="price" name="price" type="number" min="0.01" step="0.01" required
           value="{{ old('price', isset($product) ? number_format($product->price, 2, '.', '') : '') }}"
           class="w-full border rounded px-3 py-2">
    @error('price')
        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="is_active" class="block text-sm font-medium mb-1">Status</label>
    <select id="is_active" name="is_active" required class="w-full border rounded px-3 py-2">
        <option value="1" @selected((string) old('is_active', isset($product) ? (int) $product->is_active : 1) === '1')>
            Active
        </option>
        <option value="0" @selected((string) old('is_active', isset($product) ? (int) $product->is_active : 1) === '0')>
            Inactive
        </option>
    </select>
    @error('is_active')
        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
    @enderror
</div>
