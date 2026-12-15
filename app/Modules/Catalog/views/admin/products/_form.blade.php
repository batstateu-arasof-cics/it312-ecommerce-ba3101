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

<div>
    @isset($product)
        <p class="block text-sm font-medium mb-2">Current images</p>
        @if ($product->imagePaths() !== [])
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-3">
                @foreach ($product->imagePaths() as $imagePath)
                    @php($imageUrl = $product->imageUrlFor($imagePath))
                    <label class="block border rounded p-2">
                        @if ($imageUrl)
                            <img src="{{ $imageUrl }}" alt="{{ $product->name }} image"
                                 class="w-full h-28 object-cover rounded">
                        @else
                            <span class="flex items-center justify-center w-full h-28 text-xs text-gray-500">
                                Image unavailable
                            </span>
                        @endif
                        <span class="flex items-center gap-2 mt-2 text-sm">
                            <input type="checkbox" name="remove_images[]" value="{{ $imagePath }}"
                                   @checked(is_array(old('remove_images')) && in_array($imagePath, old('remove_images'), true))>
                            Remove this image
                        </span>
                    </label>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-500 mb-3">No images currently stored.</p>
        @endif
    @endisset

    <label for="images" class="block text-sm font-medium mb-1">Product images (optional)</label>
    <input id="images" name="images[]" type="file" multiple
           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
           class="w-full border rounded px-3 py-2">
    <p class="text-xs text-gray-500 mt-1">
        JPG, JPEG, PNG, or WEBP; maximum 2 MB each and 3 images total.
    </p>
    @error('images')
        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
    @enderror
    @error('images.*')
        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
    @enderror
    @error('image')
        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
    @enderror
</div>
