@php
    $badges = array_filter([
        $discussion->isRejected() ? 'Not approved' : (!$discussion->approved ? 'Waiting for approval' : null),
        $discussion->pinned_at ? 'Kept at the top' : null,
        $discussion->best_comment_id ? 'Answered' : null,
        $discussion->isLocked() ? 'Locked' : null,
    ]);
@endphp
@if ($badges)
    <p class="badges">
        @foreach ($badges as $badge)
            <span class="badge">{{ $badge }}</span>
        @endforeach
    </p>
@endif
