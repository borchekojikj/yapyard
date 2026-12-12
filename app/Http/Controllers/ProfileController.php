<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Discussion;
use App\Models\User;
use App\Support\Photos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request, string $id): View
    {
        $member = User::whereNull('erased_at')->findOrFail($id);

        return view('profile.show', [
            'member' => $member,
            'stats' => [
                'discussion' => $member->discussions()->approved()->count(),
                'comment' => $member->comments()->visible()->count(),
                'like' => $member->receivedLikes(),
                'best answer' => Discussion::whereIn('best_comment_id', $member->comments()->select('id'))->count(),
            ],
            'discussions' => Discussion::forCards($request->user())
                ->visibleTo($request->user())
                ->where('user_id', $member->id)
                ->latest()
                ->latest('id')
                ->paginate(config('forum.per_page')),
        ]);
    }

    /**
     * Display the user's settings.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $oldAvatar = $user->avatar;

        $user->fill($request->safe()->only(['name', 'email', 'bio']));
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->hasFile('avatar')) {
            $user->avatar = Photos::store($request->file('avatar'));
        } elseif ($request->boolean('remove_avatar')) {
            $user->avatar = null;
        }

        $user->save();

        if ($user->avatar !== $oldAvatar) {
            Photos::delete($oldAvatar);
        }

        return redirect()->route('profile.edit')->with('status', 'Your profile was saved.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();

        return redirect()->route('profile.edit')->with('status', 'Your password was changed.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'confirm_password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->isAdmin() && User::where('role_id', 2)->count() === 1) {
            return back()->with('error', 'You are the only admin. Make someone else an admin first.');
        }

        Auth::logout();

        $user->erase();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Your account was deleted.');
    }
}
