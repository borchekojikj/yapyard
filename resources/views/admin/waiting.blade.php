@extends('layouts.app')

@section('title', 'Approvals')

@section('content')
    <section class="wrap page stack stack--wide">
        <h1>Approvals</h1>
        @include('partials.admin-tabs')

        <ul class="rows">
            @forelse ($discussions as $discussion)
                <li class="review">
                    <a class="review__photo" href="{{ route('discussions.show', ['id' => $discussion->id]) }}"><img src="{{ $discussion->photoUrl() }}" alt="Photo for {{ $discussion->title }}"></a>
                    <div class="stack stack--tight">
                        <h3><a href="{{ route('discussions.show', ['id' => $discussion->id]) }}">{{ $discussion->title }}</a></h3>
                        <p class="topic__text topic__text--small">{{ $discussion->desc }}</p>
                        <p class="muted">{{ $discussion->category->title }} · <x-member :user="$discussion->user" />, sent {{ $discussion->updated_at->diffForHumans() }}</p>
                        <div class="tools">
                            @include('partials.review-buttons')
                            <a class="link" href="{{ route('discussions.edit', ['id' => $discussion->id]) }}">Edit</a>
                        </div>
                    </div>
                </li>
            @empty
                <li>Nothing is waiting for approval.</li>
            @endforelse
        </ul>
        {{ $discussions->links() }}
    </section>
@endsection
