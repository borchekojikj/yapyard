@extends('layouts.auth')

@section('title', 'Choose a new password')

@section('content')
    <h1>Choose a new password</h1>

    <form class="stack" method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email address" type="email" :value="$email ?? old('email')" autocomplete="email" required autofocus />
        <x-field name="password" label="New password" type="password" hint="At least 8 characters" autocomplete="new-password" minlength="8" required />
        <x-field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
        <button type="submit" class="btn">Save new password</button>
    </form>
@endsection
