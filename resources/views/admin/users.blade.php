@extends('layouts.app')

@section('title', 'Members')

@section('content')
    <section class="wrap page stack stack--wide">
        <h1>Members</h1>
        @include('partials.admin-tabs')

        <form class="inline-form" action="{{ route('admin.users') }}">
            <x-field name="q" id="member-search" label="Find by name or email address" type="search" :value="$search" />
            <button type="submit" class="btn">Find</button>
        </form>

        <ul class="rows">
            @forelse ($users as $user)
                <li class="member-row">
                    <x-avatar :user="$user" />
                    <div class="member-row__who">
                        <p><strong><x-member :user="$user" /></strong>
                            @if ($user->isAdmin()) <span class="badge">Admin</span> @endif
                            @if ($user->isSuspended()) <span class="badge">Suspended</span> @endif
                        </p>
                        <p class="muted">{{ $user->email }} · joined {{ $user->created_at->format('j F Y') }} · {{ $user->discussions_count }} {{ Str::plural('discussion', $user->discussions_count) }}, {{ $user->comments_count }} {{ Str::plural('comment', $user->comments_count) }}</p>
                    </div>
                    @if (Auth::id() !== $user->id)
                        <div class="tools">
                            <form method="POST" action="{{ route('admin.users.role', ['id' => $user->id]) }}" onsubmit="return confirm(this.dataset.question)" data-question="{{ $user->isAdmin() ? "Take away {$user->name}’s admin role?" : "Make {$user->name} an admin? Admins can remove content and members." }}">
                                @csrf
                                <button type="submit" class="link">{{ $user->isAdmin() ? 'Remove as admin' : 'Make admin' }}</button>
                            </form>
                            @unless ($user->isAdmin())
                                <form method="POST" action="{{ route('admin.users.suspend', ['id' => $user->id]) }}">
                                    @csrf
                                    <button type="submit" class="link">{{ $user->isSuspended() ? 'Lift suspension' : 'Suspend' }}</button>
                                </form>
                            @endunless
                        </div>
                    @endif
                </li>
            @empty
                <li>No member matches “{{ $search }}”.</li>
            @endforelse
        </ul>
        {{ $users->links() }}
    </section>
@endsection
