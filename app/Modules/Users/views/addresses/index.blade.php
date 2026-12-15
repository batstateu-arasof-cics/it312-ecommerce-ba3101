@extends('layouts.app')

@section('title', 'Address book')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Address book</h1>
    <a href="{{ route('account.addresses.create') }}" class="bg-gray-900 text-white rounded px-4 py-2">Add address</a>
</div>

@if ($addresses->isEmpty())
    <p class="bg-white rounded shadow p-6">You haven’t added an address yet.</p>
@else
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($addresses as $address)
            <section class="bg-white rounded shadow p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="font-bold">{{ $address->recipient }}</h2>
                        <p class="text-sm text-gray-600">{{ $address->phone }}</p>
                        <p class="mt-2">{{ $address->fullAddress() }}</p>
                        @if ($address->region)
                            <p>{{ $address->region }}</p>
                        @endif
                    </div>
                    @if ($address->is_default)
                        <span class="rounded bg-green-100 px-2 py-1 text-xs text-green-800">Default</span>
                    @endif
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-3 text-sm">
                    <a href="{{ route('account.addresses.edit', $address) }}" class="underline">Edit</a>
                    @unless ($address->is_default)
                        <form method="POST" action="{{ route('account.addresses.default', $address) }}">
                            @csrf
                            @method('PATCH')
                            <button class="underline">Set as default</button>
                        </form>
                    @endunless
                    <form method="POST" action="{{ route('account.addresses.destroy', $address) }}"
                        onsubmit="return confirm('Delete this address?')">
                        @csrf
                        @method('DELETE')
                        <button class="text-red-700 underline">Delete</button>
                    </form>
                </div>
            </section>
        @endforeach
    </div>
@endif
@endsection
