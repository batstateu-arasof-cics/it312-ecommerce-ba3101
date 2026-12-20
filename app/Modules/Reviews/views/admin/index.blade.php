@extends('layouts.app')

@section('title', 'Review moderation')

@section('content')
<div class="max-w-5xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">Review moderation</h1>

    @if (session('status'))
        <p role="status" class="mb-4 rounded bg-green-50 p-3 text-green-800">{{ session('status') }}</p>
    @endif

    <div class="space-y-4">
        @forelse ($reviews as $review)
            <article class="rounded border bg-white p-4">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="font-semibold">{{ $review->product->name }}</h2>
                        <p class="text-sm text-gray-600">
                            {{ $review->user->name }} · {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                            · {{ $review->created_at->format('M j, Y') }}
                        </p>
                        <p class="mt-2 whitespace-pre-line">{{ $review->comment }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-sm {{ $review->is_approved ? 'text-green-700' : 'text-gray-500' }}">
                            {{ $review->is_approved ? 'Visible' : 'Hidden' }}
                        </span>
                        <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded border px-3 py-2 text-sm">
                                {{ $review->is_approved ? 'Hide review' : 'Show review' }}
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <p class="rounded border bg-white p-4 text-gray-600">There are no reviews to moderate.</p>
        @endforelse
    </div>

    <div class="mt-6">{{ $reviews->links() }}</div>
</div>
@endsection
