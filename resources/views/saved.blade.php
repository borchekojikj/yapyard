@extends('layouts.app')

@section('title', 'Saved discussions')

@section('content')
    <section class="wrap list">
        <h1>Saved discussions</h1>
        <div class="cards">
            @forelse ($discussions as $discussion)
                @include('partials.discussion-card')
            @empty
                <p>Press Save on a discussion to find it here later. <a href="{{ route('home') }}">See all discussions</a></p>
            @endforelse
        </div>
        {{ $discussions->links() }}
    </section>
@endsection
