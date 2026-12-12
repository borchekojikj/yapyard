@extends('layouts.app')

@section('title', $member->name)

@section('content')
    <section class="wrap list">
        <header class="profile">
            <x-avatar :user="$member" :size="112" />
            <div class="stack stack--tight">
                <h1>{{ $member->name }}</h1>
                <p class="muted">
                    {{ $member->isAdmin() ? 'Admin' : 'Member' }} since {{ $member->created_at->format('F Y') }}{{ $member->isSuspended() ? ', suspended' : '' }}
                </p>
                @if ($member->bio)
                    <p class="profile__bio">{{ \App\Support\Text::html($member->bio) }}</p>
                @endif
                <p>
                    @foreach ($stats as $name => $count)
                        <strong>{{ $count }}</strong> {{ Str::plural($name, $count) }}{{ $loop->last ? '' : ' · ' }}
                    @endforeach
                </p>
                @if (Auth::id() === $member->id)
                    <a class="link" href="{{ route('profile.edit') }}">Edit your profile</a>
                @endif
            </div>
        </header>

        <h2>Discussions</h2>
        <div class="cards">
            @forelse ($discussions as $discussion)
                @include('partials.discussion-card')
            @empty
                <p>{{ Auth::id() === $member->id ? 'You haven’t' : "{$member->name} hasn’t" }} started a discussion yet.</p>
            @endforelse
        </div>
        {{ $discussions->links() }}
    </section>
@endsection
