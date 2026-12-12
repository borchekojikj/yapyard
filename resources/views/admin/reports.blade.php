@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    <section class="wrap page stack stack--wide">
        <h1>Reports</h1>
        @include('partials.admin-tabs')

        <ul class="rows">
            @forelse ($reports as $report)
                @php($item = $report->reportable)
                @php($isComment = $item instanceof \App\Models\Comment)
                <li class="stack stack--tight">
                    <p><strong>{{ \App\Models\Report::REASONS[$report->reason] ?? $report->reason }}</strong>{{ $report->note ? ": {$report->note}" : '' }}</p>
                    <blockquote>
                        <p class="comment__text">{{ Str::limit($isComment ? $item->comment : "{$item->title}\n{$item->desc}", 400) }}</p>
                        <p class="muted">{{ $isComment ? 'Comment' : 'Discussion' }} by <x-member :user="$item->user" /></p>
                    </blockquote>
                    <p class="muted">Reported by <x-member :user="$report->user" />, {{ $report->updated_at->diffForHumans() }}</p>
                    <div class="tools">
                        <a class="link" href="{{ route('discussions.show', ['id' => $isComment ? $item->discussion_id : $item->id]) }}{{ $isComment ? "#comment-{$item->id}" : '' }}">Open</a>
                        <form method="POST" action="{{ route('admin.reports.dismiss', ['id' => $report->id]) }}">
                            @csrf
                            <button type="submit" class="link">Nothing wrong</button>
                        </form>
                        <form method="POST" action="{{ route('admin.reports.remove', ['id' => $report->id]) }}" onsubmit="return confirm('Remove this {{ $isComment ? 'comment' : 'discussion and its comments' }}?')">
                            @csrf
                            <button type="submit" class="link">Remove the {{ $isComment ? 'comment' : 'discussion' }}</button>
                        </form>
                    </div>
                </li>
            @empty
                <li>There are no open reports.</li>
            @endforelse
        </ul>
        {{ $reports->links() }}
    </section>
@endsection
