<form method="POST" action="{{ route('discussions.approve', ['id' => $discussion->id]) }}">
    @csrf
    <button type="submit" class="btn btn--small">Approve</button>
</form>
<details class="reveal" @if ($errors->getBag("reject{$discussion->id}")->any()) open @endif>
    <summary class="link">Reject</summary>
    <form class="panel stack" method="POST" action="{{ route('admin.reject', ['id' => $discussion->id]) }}">
        @csrf
        <x-field name="reason" id="reject-{{ $discussion->id }}" bag="reject{{ $discussion->id }}" label="Reason" type="textarea" rows="2" maxlength="500" required
            hint="The author sees this and can send it in again." />
        <button type="submit" class="btn btn--small">Reject</button>
    </form>
</details>
