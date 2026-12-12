@extends('layouts.auth')

@section('title', 'Log in')

@section('content')
    <h1>Log in</h1>

    <form class="stack" method="POST" action="{{ route('login') }}">
        @csrf
        <x-field name="email" label="Email address" type="email" :value="old('email')" autocomplete="email" required autofocus />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
        <label class="check">
            <input type="checkbox" name="remember" @checked(old('remember'))>
            Remember me
        </label>
        <button type="submit" class="btn">Log in</button>
    </form>

    <div class="auth__foot">
        <a class="link" href="{{ route('password.request') }}">Forgot your password?</a>
        <a class="link" href="{{ route('register') }}">Create an account</a>
    </div>
@endsection
