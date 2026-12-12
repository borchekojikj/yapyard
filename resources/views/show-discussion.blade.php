@extends('layouts.app')

@section('title', $discussion->title)

@push('head')
    <meta property="og:title" content="{{ $discussion->title }}">
    <meta property="og:description" content="{{ Str::limit($discussion->desc, 150) }}">
    <meta property="og:image" content="{{ $discussion->photoUrl() }}">
@endpush

@section('content')
    <div class="wrap page stack">
        <a class="link back" href="{{ route('home') }}">All discussions</a>

        @if ($discussion->isRejected())
            <div class="notice">
                <p><strong>This discussion was not approved.</strong> {{ $discussion->rejection_reason }}</p>
                @if (Auth::id() == $discussion->user_id)
                    <p>Only you can see it. <a href="{{ route('discussions.edit', ['id' => $discussion->id]) }}">Change it</a> to send it in again.</p>
                @endif
            </div>
        @endif

        <div class="columns">
            <article class="columns__main topic stack">
                @include('partials.discussion-badges')
                <h1>{{ $discussion->title }}</h1>
                <p class="muted">
                    <a class="member" href="{{ route('home', ['category' => $discussion->category_id]) }}">{{ $discussion->category->title }}</a> · <x-member :user="$discussion->user" />, {{ $discussion->created_at->format('j F Y') }}
                </p>

                <div class="photo" id="photo" data-photo>
                    <img src="{{ $discussion->photoUrl() }}" alt="Photo for {{ $discussion->title }}">
                    @foreach ($spotComments as $comment)
                        <a class="spot" href="#comment-{{ $comment->id }}" data-spot="{{ $comment->id }}" style="left: {{ $comment->spot_x }}%; top: {{ $comment->spot_y }}%"
                            aria-label="Spot {{ $spots[$comment->id] }}, {{ $comment->user->name }}: {{ Str::limit($comment->comment, 80) }}">{{ $spots[$comment->id] }}</a>
                    @endforeach
                    <span class="spot spot--new" data-spot-new hidden aria-hidden="true"></span>
                </div>

                <div class="tools">
                    <x-like type="discussion" :item="$discussion" />
                    @auth
                        <form method="POST" action="{{ route('discussions.save', ['id' => $discussion->id]) }}" data-toggle data-on="Saved" data-off="Save">
                            @csrf
                            <button type="submit" class="react" aria-pressed="{{ $isSaved ? 'true' : 'false' }}"><x-icon name="bookmark" /> <span data-label>{{ $isSaved ? 'Saved' : 'Save' }}</span></button>
                        </form>
                    @endauth
                    <button type="button" class="react" data-copy="{{ route('discussions.show', ['id' => $discussion->id]) }}" hidden><x-icon name="link" /> <span>Copy link</span></button>
                    @if ($spots->isNotEmpty())
                        <button type="button" class="react" data-spots-toggle aria-pressed="false" hidden><x-icon name="spot" /> <span>Hide spots</span></button>
                    @endif
                    <x-report type="discussion" :item="$discussion" />
                </div>

                <p class="topic__text">{{ \App\Support\Text::html($discussion->desc) }}</p>

                @include('partials.discussion-tools')

                @if (Auth::user()?->isAdmin())
                    <div class="tools tools--admin">
                        @if (!$discussion->approved)
                            @include('partials.review-buttons')
                        @else
                            <form method="POST" action="{{ route('admin.pin', ['id' => $discussion->id]) }}">
                                @csrf
                                <button type="submit" class="link">{{ $discussion->pinned_at ? 'Stop keeping at the top' : 'Keep at the top' }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.lock', ['id' => $discussion->id]) }}">
                            @csrf
                            <button type="submit" class="link">{{ $discussion->isLocked() ? 'Unlock' : 'Lock comments' }}</button>
                        </form>
                    </div>
                @endif
            </article>

            <section class="columns__side stack" aria-labelledby="comments-title">
                <h2 id="comments-title">{{ $discussion->comments_count }} {{ Str::plural('comment', $discussion->comments_count) }}</h2>

                @guest
                    <div class="panel stack">
                        <p>Log in to comment or pin a spot on the photo.</p>
                        <a class="btn btn--small" href="{{ route('login') }}">Log in</a>
                    </div>
                @else
                    @can('comment', $discussion)
                        <form class="panel stack" action="{{ route('post.comment', ['id' => $discussion->id]) }}" method="post" data-comment-form>
                            @csrf
                            <x-field name="comment" label="Your comment" type="textarea" rows="3" maxlength="2000" required
                                :value="old('parent_id') ? null : old('comment')" :quiet="(bool) old('parent_id')" />
                            <input type="hidden" name="spot_x" value="{{ old('spot_x') }}">
                            <input type="hidden" name="spot_y" value="{{ old('spot_y') }}">
                            <div class="actions" data-spot-tools hidden>
                                <button type="button" class="react" data-spot-pick aria-pressed="false"><x-icon name="spot" /> <span>Pin to a spot on the photo</span></button>
                                <button type="button" class="link" data-spot-clear hidden>Remove spot</button>
                            </div>
                            <p class="muted" data-spot-help role="status"></p>
                            <button type="submit" class="btn btn--small">Post comment</button>
                        </form>
                    @else
                        <p class="notice">This discussion is locked, so nobody can add comments.</p>
                    @endcan
                @endguest

                @if ($best)
                    <div class="best-link panel">
                        <p><strong>Best answer by {{ $best->user->name }}:</strong> {{ Str::limit($best->comment, 160) }}</p>
                        <a class="link" href="#comment-{{ $best->id }}">Go to the answer</a>
                    </div>
                @endif

                <div class="comments">
                    @foreach ($threads as $thread)
                        <div class="thread">
                            @include('partials.comment', ['comment' => $thread])
                            @if ($replies->has($thread->id))
                                <div class="thread__replies">
                                    @foreach ($replies[$thread->id] as $reply)
                                        @include('partials.comment', ['comment' => $reply, 'isReply' => true])
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
@endsection
