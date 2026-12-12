<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Likes, saved discussions and reports.
 */
class ReactionController extends Controller
{
    public function like(Request $request, string $type, string $id)
    {
        $item = $this->find($type, $id);
        $this->authorize('react', $item);

        $active = $item->toggleLike($request->user());

        return $request->expectsJson()
            ? response()->json(['active' => $active, 'count' => $item->likes()->count()])
            : back();
    }

    public function save(Request $request, string $id)
    {
        $discussion = Discussion::findOrFail($id);
        $this->authorize('view', $discussion);

        $bookmarks = $request->user()->bookmarks();
        $active = !$bookmarks->where('discussion_id', $discussion->id)->delete();
        if ($active) {
            $request->user()->bookmarks()->firstOrCreate(['discussion_id' => $discussion->id]);
        }

        return $request->expectsJson() ? response()->json(['active' => $active]) : back();
    }

    public function saved(Request $request)
    {
        $user = $request->user();

        return view('saved', [
            'discussions' => Discussion::forCards($user)
                ->visibleTo($user)
                ->whereHas('bookmarks', fn ($query) => $query->where('user_id', $user->id))
                ->orderByDesc(Bookmark::select('id')->whereColumn('discussion_id', 'discussions.id')->where('user_id', $user->id))
                ->paginate(config('forum.per_page')),
        ]);
    }

    public function report(Request $request, string $type, string $id)
    {
        $item = $this->find($type, $id);
        $this->authorize('react', $item);

        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(Report::REASONS))],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        // Reporting the same thing again updates the first report and reopens it.
        $item->reports()->updateOrCreate(['user_id' => $request->user()->id], $data + ['resolved_at' => null]);

        return back()->with('status', 'Thank you. An admin will look at your report.');
    }

    private function find(string $type, string $id): Discussion|Comment
    {
        return match ($type) {
            'discussion' => Discussion::findOrFail($id),
            'comment' => Comment::findOrFail($id),
        };
    }
}
