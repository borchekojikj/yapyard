@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="wrap page narrow stack stack--wide">
        <h1>Settings</h1>

        <form class="stack" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            <h2>Profile</h2>
            <div class="profile">
                <x-avatar :user="$user" :size="88" />
                <div class="stack stack--tight">
                    <x-field name="avatar" label="Picture" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-resize="400" :data-max-bytes="\App\Support\Photos::maxKilobytes() * 1024" />
                    @if ($user->avatar)
                        <label class="check"><input type="checkbox" name="remove_avatar" value="1"> Remove the current picture</label>
                    @endif
                </div>
            </div>
            <x-field name="name" label="Name" :value="old('name', $user->name)" maxlength="255" autocomplete="name" required hint="Everyone can see your name." />
            <x-field name="email" label="Email address" type="email" :value="old('email', $user->email)" maxlength="255" autocomplete="email" required hint="Only you and the admins can see your email address." />
            <x-field name="bio" label="About you" type="textarea" rows="3" :value="old('bio', $user->bio)" maxlength="300" />
            <button type="submit" class="btn self-start">Save profile</button>
        </form>

        <form class="stack" method="POST" action="{{ route('profile.password') }}">
            @csrf
            <h2>Password</h2>
            <x-field name="current_password" bag="password" label="Current password" type="password" autocomplete="current-password" required />
            <x-field name="password" bag="password" label="New password" type="password" hint="At least 8 characters" minlength="8" autocomplete="new-password" required />
            <x-field name="password_confirmation" bag="password" label="Confirm new password" type="password" autocomplete="new-password" required />
            <button type="submit" class="btn self-start">Change password</button>
        </form>

        <form class="stack" method="POST" action="{{ route('profile.destroy') }}" onsubmit="return confirm('Delete your account, your discussions and your comments? This can’t be undone.')">
            @csrf
            @method('DELETE')
            <h2>Delete account</h2>
            <p>This removes your account, your discussions with their photos and comments, and the comments you wrote. Replies from others stay. It can’t be undone.</p>
            <x-field name="confirm_password" bag="userDeletion" label="Your password" type="password" autocomplete="current-password" required />
            <button type="submit" class="btn btn--danger self-start">Delete my account</button>
        </form>
    </div>
@endsection
