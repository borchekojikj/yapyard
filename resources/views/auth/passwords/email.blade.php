@extends('layouts.auth')

@section('title', 'Reset your password')

@section('content')
    <h1>Reset your password</h1>
    <p>Enter your email address and we will send you a reset link.</p>

    <form class="stack" method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-field name="email" label="Email address" type="email" :value="old('email')" autocomplete="email" required autofocus />
        <button type="submit" class="btn">Send reset link</button>
    </form>

    <a class="link" href="{{ route('login') }}" style="align-self: flex-start">Back to log in</a>
@endsection
