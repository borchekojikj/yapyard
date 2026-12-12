@php($url = route('discussions.show', ['id' => $discussion->id]))

<article class="card" data-linked>
    <a class="card__photo" href="{{ $url }}" tabindex="-1" aria-hidden="true">
        <img src="{{ $discussion->photoUrl() }}" alt="" loading="lazy">
    </a>
    <div class="card__body">
        @include('partials.discussion-badges')
        <h3><a href="{{ $url }}">{{ $discussion->title }}</a></h3>
        <p class="card__text">{{ $discussion->desc }}</p>
        @include('partials.discussion-meta')
    </div>
</article>
