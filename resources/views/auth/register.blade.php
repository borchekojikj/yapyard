@extends('layouts.auth')

@section('title', 'Create an account')

@section('content')
    <h1>Create an account</h1>

    <form class="stack" method="POST" action="{{ route('register') }}">
        @csrf
        <x-field name="name" label="Name" :value="old('name')" autocomplete="name" maxlength="255" required autofocus />
        <x-field name="email" label="Email address" type="email" :value="old('email')" autocomplete="email" required />
        <x-field name="password" label="Password" type="password" hint="At least 8 characters" autocomplete="new-password" minlength="8" required />
        <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />
        <button type="submit" class="btn">Create account</button>
    </form>

    <a class="link" href="{{ route('login') }}" style="align-self: flex-start">I already have an account</a>
@endsection
