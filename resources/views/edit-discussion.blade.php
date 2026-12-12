@extends('layouts.app')

@section('title', 'Edit discussion')

@section('content')
    @include('partials.discussion-form', [
        'heading' => 'Edit discussion',
        'action' => route('discussions.update', ['id' => $discussion->id]),
        'button' => 'Save changes',
    ])
@endsection
