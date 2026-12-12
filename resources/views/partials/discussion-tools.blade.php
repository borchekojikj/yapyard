@can('update', $discussion)
    <div class="tools">
        <a class="link" href="{{ route('discussions.edit', ['id' => $discussion->id]) }}">Edit</a>
        @include('partials.delete-button', [
            'action' => route('discussions.delete', ['id' => $discussion->id]),
            'question' => 'Delete this discussion and its comments?',
        ])
    </div>
@endcan
