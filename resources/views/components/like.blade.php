@props(['type', 'item'])
{{-- Members can like what others wrote. Everyone else sees the number. --}}
@if (Auth::user()?->can('react', $item))
    <form method="POST" action="{{ route('like', ['type' => $type, 'id' => $item->id]) }}" data-toggle>
        @csrf
        <button type="submit" class="react" aria-pressed="{{ $item->liked_by_me ? 'true' : 'false' }}">
            <x-icon name="heart" /> <span>Like</span> <span data-count>{{ $item->likes_count ?: '' }}</span>
        </button>
    </form>
@elseif ($item->likes_count)
    <span class="react react--still"><x-icon name="heart" /> {{ $item->likes_count }} {{ Str::plural('like', $item->likes_count) }}</span>
@endif
