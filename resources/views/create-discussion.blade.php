@extends('layouts.app')

@section('title', 'Start a discussion')

@section('content')
    @include('partials.discussion-form', [
        'heading' => 'Start a discussion',
        'action' => route('discussions.store'),
        'button' => 'Publish',
    ])
@endsection
