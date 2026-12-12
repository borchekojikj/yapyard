<p class="muted">
    {{ $discussion->category->title }} · <x-member :user="$discussion->user" />, {{ $discussion->created_at->format('j F Y') }}
    · {{ $discussion->comments_count }}&nbsp;{{ Str::plural('comment', $discussion->comments_count) }}@if ($discussion->likes_count)
    · {{ $discussion->likes_count }}&nbsp;{{ Str::plural('like', $discussion->likes_count) }}@endif
</p>
