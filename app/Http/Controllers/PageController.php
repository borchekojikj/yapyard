<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateDiscussionRequest;
use App\Http\Requests\UpdateDiscussionRequest;
use App\Models\Category;
use App\Models\Discussion;
use App\Support\Photos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PageController extends Controller
{
    public function create()
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', "You need to be logged in to do that!");
        }

        $categories = Category::all();

        return view('create-discussion', compact('categories'));
    }

    public function store(CreateDiscussionRequest $request)
    {
        $user = $request->user();

        $discussion = new Discussion($request->validated());
        $discussion->user_id = $user->id;
        $discussion->photo = Photos::store($request->file('photo'));
        $discussion->approved = $user->canPublishDirectly();
        $discussion->save();

        return $discussion->approved
            ? redirect()->route('discussions.show', ['id' => $discussion->id])->with('status', 'Your discussion is public.')
            : redirect()->route('home')->with('status', 'Your discussion was sent. An admin will look at it before it goes public.');
    }

    public function show(Request $request, string $id)
    {
        $user = $request->user();
        $discussion = Discussion::forCards($user)->findOrFail($id);
        $this->authorize('view', $discussion);

        $comments = $discussion->comments()->with('user')->withLikes($user)->oldest()->oldest('id')->get();
        // Saves a query for every comment when the page checks who may do what.
        $comments->each->setRelation('discussion', $discussion);

        $best = $comments->firstWhere('id', $discussion->best_comment_id);

        return view('show-discussion', [
            'discussion' => $discussion,
            'best' => $best,
            'threads' => $comments->whereNull('parent_id')->sortByDesc('id'),
            'replies' => $comments->whereNotNull('parent_id')->groupBy('parent_id'),
            // Numbered in the order people placed them, so a number never changes while the spot exists.
            'spots' => $comments->filter->hasSpot()->values()->mapWithKeys(fn ($comment, $i) => [$comment->id => $i + 1]),
            'spotComments' => $comments->filter->hasSpot(),
            'isSaved' => $user && $user->bookmarks()->where('discussion_id', $discussion->id)->exists(),
        ]);
    }

    public function edit(string $id)
    {
        $discussion = Discussion::findOrFail($id);
        $this->authorize('update', $discussion);

        $categories = Category::all();
        return view('edit-discussion', compact('categories', 'discussion'));
    }

    public function update(UpdateDiscussionRequest $request, string $id)
    {
        $discussion = Discussion::findOrFail($id);
        $oldPhoto = $discussion->photo;

        $discussion->fill($request->safe()->only(['title', 'desc', 'category_id']));
        if (!$request->has('keep_photo')) {
            $discussion->photo = Photos::store($request->file('photo'));
        }

        // A change has to be approved again, unless it comes from someone who may publish directly.
        if (!$request->user()->canPublishDirectly()) {
            $discussion->approved = false;
            $discussion->rejected_at = null;
            $discussion->rejection_reason = null;
        }
        $discussion->save();

        if ($discussion->photo !== $oldPhoto) {
            // Spots point at places on the old photo.
            $discussion->comments()->update(['spot_x' => null, 'spot_y' => null]);
            // Only remove the old photo once the new one is saved.
            Photos::delete($oldPhoto);
        }

        return $discussion->approved
            ? redirect()->route('discussions.show', ['id' => $discussion->id])->with('status', 'Your changes are public.')
            : redirect()->route('home')->with('status', 'Your changes were saved. An admin will look at them before they go public.');
    }

    public function destroy(string $id)
    {
        $discussion = Discussion::findOrFail($id);
        $this->authorize('delete', $discussion);

        DB::transaction(fn () => $discussion->delete());

        return redirect()->route('home')->with('status', 'The discussion was deleted.');
    }
}
