@extends('layouts.app')

@section('title', 'House rules')

@section('content')
    <div class="wrap page narrow stack">
        <h1>House rules</h1>
        <h2>Photos</h2>
        <p>Post photos you took yourself or are allowed to use. Ask people before you post a photo they can be recognized in.</p>
        <h2>Comments</h2>
        <p>Disagree with the opinion, not the person. Insults, threats and advertising are removed.</p>
        <h2>Approval</h2>
        <p>
            An admin reads new discussions before they go public. If yours is not approved you get a reason, and you can change it and send it in again.
            @if (config('forum.trusted_after') > 0)
                After {{ config('forum.trusted_after') }} approved discussions, yours go public right away.
            @endif
        </p>
        <h2>Reports</h2>
        <p>Press Report under a discussion or comment that breaks these rules. Only the admins see who reported it.</p>
    </div>
@endsection
