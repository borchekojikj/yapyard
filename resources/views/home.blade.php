@extends('layouts.app')

@if (!$isFrontPage)
    @section('title', $search !== '' ? "Results for “{$search}”" : ($category?->title ?? $sorts[$sort]))
@endif

@section('content')
    @php($link = fn (array $changes) => route('home', array_filter(array_merge(
        ['q' => $search, 'category' => $category?->id, 'sort' => $sort === 'newest' ? null : $sort], $changes))))

    @if ($isFrontPage && $discussions->onFirstPage())
        <section class="hero">
            <div class="wrap hero__row {{ $featured ? 'hero--lead' : '' }}">
                <h1>The forum where every topic starts with a photo</h1>
                <p>Post a picture and ask your question. Others can answer, or pin a comment to the exact spot they mean.</p>
                <a class="btn" href="{{ route('discussions.create') }}">Start a discussion</a>

                @if ($featured)
                    <a class="hero__photo" href="{{ route('discussions.show', ['id' => $featured->id]) }}" tabindex="-1" aria-hidden="true">
                        <img src="{{ $featured->photoUrl() }}" alt="">
                    </a>
                @endif
            </div>
        </section>

        @if ($featured)
            <article class="wrap lead">
                <div class="lead__row">
                    <div class="stack stack--tight">
                        @if ($featured->likes_this_week)
                            <span class="badge">Photo of the week</span>
                        @endif
                        <h2><a href="{{ route('discussions.show', ['id' => $featured->id]) }}">{{ $featured->title }}</a></h2>
                    </div>
                    @include('partials.discussion-meta', ['discussion' => $featured])
                </div>
            </article>
        @endif
    @endif

    <section class="wrap list">
        @if (!$isFrontPage)
            <div class="list__head">
                <h1>{{ $search !== '' ? "Results for “{$search}”" : ($category?->title ?? $sorts[$sort]) }}</h1>
                <a class="btn" href="{{ route('discussions.create') }}">Start a discussion</a>
            </div>
        @endif

        <div class="filters">
            <nav class="pills" aria-label="Categories">
                <a class="pill" href="{{ $link(['category' => null]) }}" @if (!$category) aria-current="true" @endif>All</a>
                @foreach ($categories as $item)
                    <a class="pill" href="{{ $link(['category' => $item->id]) }}" @if ($category?->is($item)) aria-current="true" @endif>{{ $item->title }}</a>
                @endforeach
            </nav>
            <nav class="tabs" aria-label="Order">
                @foreach ($sorts as $key => $label)
                    <a href="{{ $link(['sort' => $key === 'newest' ? null : $key]) }}" @if ($sort === $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        <div class="cards">
            @forelse ($discussions as $discussion)
                @include('partials.discussion-card')
            @empty
                @if ($search !== '')
                    <p>Nothing matches “{{ $search }}”{{ $category ? " in {$category->title}" : '' }}. Try fewer or other words.</p>
                @elseif ($featured)
                    <p>That is the only discussion so far. <a href="{{ route('discussions.create') }}">Start another one</a></p>
                @else
                    <p>No discussions here yet. <a href="{{ route('discussions.create') }}">Start one</a></p>
                @endif
            @endforelse
        </div>

        {{ $discussions->links() }}
    </section>
@endsection
