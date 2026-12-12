@extends('layouts.auth')

@section('title', 'Check your email')

@section('content')
    <h1>Check your email</h1>

    @if (session('resent'))
        <p class="flash" role="status">We sent a new verification link to your email address.</p>
    @endif

    <p>Open the verification link we sent you to continue.</p>

    <form method="POST" action="{{ route('verification.resend') }}">
        @csrf
        <button type="submit" class="btn">Send a new link</button>
    </form>
@endsection
