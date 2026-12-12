@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <section class="wrap page narrow stack">
        <div class="list__head">
            <h1>Notifications</h1>
            @if ($unreadCount ?? $notifications->whereNull('read_at')->isNotEmpty())
                <form method="POST" action="{{ route('notifications.read') }}">
                    @csrf
                    <button type="submit" class="link">Mark all as read</button>
                </form>
            @endif
        </div>

        <ul class="rows">
            @forelse ($notifications as $notification)
                <li class="{{ $notification->read_at ? '' : 'is-new' }}">
                    <a href="{{ route('notifications.open', ['id' => $notification->id]) }}">
                        <strong>{{ \App\Notifications\ForumActivity::describe($notification->data) }}</strong>
                        @if ($notification->data['text'])
                            <span>{{ $notification->data['text'] }}</span>
                        @endif
                        <span class="muted">{{ $notification->created_at->diffForHumans() }}</span>
                    </a>
                </li>
            @empty
                <li>Nothing yet. You hear about comments, replies, approvals and best answers here.</li>
            @endforelse
        </ul>
        {{ $notifications->links() }}
    </section>
@endsection
