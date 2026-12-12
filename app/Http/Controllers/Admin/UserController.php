<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($this->text($request, 'q'));
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';

        return view('admin.users', [
            'search' => $search,
            'users' => User::whereNull('erased_at')
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("email LIKE ? ESCAPE '!'", [$like])))
                ->withCount(['discussions', 'comments'])
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    /**
     * Make a member an admin, or an admin a member.
     */
    public function role(Request $request, string $id)
    {
        $user = $this->findOther($request, $id);
        $user->forceFill(['role_id' => $user->isAdmin() ? 1 : 2])->save();

        return back()->with('status', $user->isAdmin() ? "{$user->name} is an admin now." : "{$user->name} is no longer an admin.");
    }

    public function suspend(Request $request, string $id)
    {
        $user = $this->findOther($request, $id);

        if ($user->isAdmin()) {
            return back()->with('error', 'Admins can’t be suspended. Take away the admin role first.');
        }

        $user->forceFill(['suspended_at' => $user->suspended_at ? null : now()])->save();

        return back()->with('status', $user->isSuspended() ? "{$user->name} can no longer log in." : "{$user->name} can log in again.");
    }

    /**
     * Admins can't change their own account here, so there is always one left.
     */
    private function findOther(Request $request, string $id): User
    {
        $user = User::whereNull('erased_at')->findOrFail($id);
        abort_if($user->is($request->user()), 403, 'You can’t change your own role or suspend yourself.');

        return $user;
    }
}
