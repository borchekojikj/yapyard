@extends('layouts.auth')

@section('title', 'Confirm your password')

@section('content')
    <h1>Confirm your password</h1>
    <p>Enter your password again to continue.</p>

    <form class="stack" method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required autofocus />
        <button type="submit" class="btn">Confirm password</button>
    </form>

    <a class="link" href="{{ route('password.request') }}" style="align-self: flex-start">Forgot your password?</a>
@endsection
