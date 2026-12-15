<form method="POST"
    action="{{ $address ? route('account.addresses.update', $address) : route('account.addresses.store') }}"
    class="space-y-4">
    @csrf
    @if ($address)
        @method('PUT')
    @endif

    @foreach ([
        'recipient' => ['Recipient name', true],
        'phone' => ['Phone', true],
        'street' => ['Street address', true],
        'barangay' => ['Barangay', false],
        'city' => ['City / municipality', true],
        'province' => ['Province', true],
        'region' => ['Region', false],
        'postal_code' => ['Postal code', false],
    ] as $field => [$label, $required])
        <div>
            <label for="{{ $field }}" class="block text-sm mb-1">{{ $label }}</label>
            <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $address?->{$field}) }}"
                @if ($required) required @endif
                @if ($field === 'phone') type="tel" maxlength="20" @endif
                @if ($field === 'postal_code') maxlength="10" @endif
                class="w-full border rounded px-3 py-2 @error($field) border-red-500 @enderror">
            @error($field)
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>
    @endforeach

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $address?->is_default ?? false))>
        Set as default address
    </label>

    <div class="flex items-center gap-4">
        <button class="bg-gray-900 text-white rounded px-4 py-2">Save address</button>
        <a href="{{ route('account.addresses.index') }}" class="underline">Cancel</a>
    </div>
</form>
