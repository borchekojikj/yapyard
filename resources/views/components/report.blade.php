@props(['type', 'item'])
@if (Auth::user()?->can('react', $item))
    <details class="reveal">
        <summary class="link">Report</summary>
        <form class="panel stack" method="POST" action="{{ route('report', ['type' => $type, 'id' => $item->id]) }}">
            @csrf
            <x-field name="reason" id="reason-{{ $type }}-{{ $item->id }}" label="What is wrong?" type="select" :options="\App\Models\Report::REASONS" quiet />
            <x-field name="note" id="note-{{ $type }}-{{ $item->id }}" label="Anything to add? (optional)" type="textarea" rows="2" maxlength="500" quiet />
            <button type="submit" class="btn btn--small">Send report</button>
        </form>
    </details>
@endif
