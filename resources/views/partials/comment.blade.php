{{-- Expects $comment, $discussion and $spots. $isReply is set for replies. --}}
@php($isReply = $isReply ?? false)
@php($isBest = $discussion->best_comment_id == $comment->id)

<article class="comment {{ $isBest ? 'comment--best' : '' }}" id="comment-{{ $comment->id }}" @if ($spots->has($comment->id)) data-spot-comment="{{ $comment->id }}" @endif>
    @if ($comment->removed_at)
        <p class="muted">This comment was deleted.</p>
    @else
        <x-avatar :user="$comment->user" :size="40" />
        <div class="comment__body">
            @if ($isBest)
                <span class="badge badge--best"><x-icon name="check" /> Best answer</span>
            @endif
            <p class="muted">
                <strong><x-member :user="$comment->user" /></strong>
                <time datetime="{{ $comment->created_at->toIso8601String() }}" title="{{ $comment->created_at->format('j F Y, H:i') }}">{{ $comment->created_at->diffForHumans() }}</time>{{ $comment->edited_at ? ', edited' : '' }}
            </p>
            @if ($spots->has($comment->id))
                <a class="spot-link" href="#photo" data-spot-show="{{ $comment->id }}"><span class="spot-number">{{ $spots[$comment->id] }}</span> Show on the photo</a>
            @endif
            <p class="comment__text">{{ \App\Support\Text::html($comment->comment) }}</p>

            <div class="tools">
                <x-like type="comment" :item="$comment" />

                @can('pickBestAnswer', $discussion)
                    <form method="POST" action="{{ route('comments.best', ['id' => $comment->id]) }}">
                        @csrf
                        <button type="submit" class="link">{{ $isBest ? 'Not the best answer' : 'Pick as best answer' }}</button>
                    </form>
                @endcan

                @can('comment', $discussion)
                    <details class="reveal" @if (old('parent_id') == $comment->id) open @endif>
                        <summary class="link">Reply</summary>
                        <form class="panel stack" action="{{ route('post.comment', ['id' => $discussion->id]) }}" method="post">
                            @csrf
                            <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                            <x-field name="comment" id="reply-{{ $comment->id }}" label="Reply to {{ $comment->user->name }}" type="textarea" rows="3" maxlength="2000" required
                                :value="old('parent_id') == $comment->id ? old('comment') : null" :quiet="old('parent_id') != $comment->id" />
                            <button type="submit" class="btn btn--small">Post reply</button>
                        </form>
                    </details>
                @endcan

                @can('update', $comment)
                    <details class="reveal" @if ($errors->getBag("edit{$comment->id}")->any()) open @endif>
                        <summary class="link">Edit</summary>
                        <form class="panel stack" action="{{ route('comments.update', ['id' => $comment->id]) }}" method="post">
                            @csrf
                            @method('PATCH')
                            <x-field name="comment" id="edit-{{ $comment->id }}" bag="edit{{ $comment->id }}" label="Change your comment" type="textarea" rows="3" maxlength="2000" required :value="$comment->comment" />
                            <button type="submit" class="btn btn--small">Save</button>
                        </form>
                    </details>
                @endcan

                @can('delete', $comment)
                    @include('partials.delete-button', [
                        'action' => route('delete.comment', ['id' => $comment->id]),
                        'question' => 'Delete this comment?',
                    ])
                @endcan

                <x-report type="comment" :item="$comment" />
            </div>
        </div>
    @endif
</article>
