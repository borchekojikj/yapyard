<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Discussion;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    private const SORTS = [
        'newest' => 'Newest',
        'active' => 'Recently active',
        'popular' => 'Most liked',
        'unanswered' => 'No comments yet',
    ];

    /**
     * List the discussions the visitor is allowed to see.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $category = Category::find((int) $this->text($request, 'category'));
        $search = trim(mb_substr($this->text($request, 'q'), 0, 100));
        $sort = array_key_exists($this->text($request, 'sort'), self::SORTS) ? $this->text($request, 'sort') : 'newest';

        // The plain home page leads with the photo of the week.
        $isFrontPage = !$category && $search === '' && $sort === 'newest';
        $featured = $isFrontPage ? $this->photoOfTheWeek($user) : null;

        $discussions = Discussion::forCards($user)
            ->visibleTo($user)
            ->when($category, fn ($query) => $query->where('category_id', $category->id))
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($featured, fn ($query) => $query->whereKeyNot($featured->id));

        match ($sort) {
            'active' => $discussions->withMax(['comments as last_comment_at' => fn ($query) => $query->visible()], 'created_at')
                ->orderByRaw('COALESCE(last_comment_at, discussions.created_at) DESC'),
            'popular' => $discussions->orderByDesc('likes_count')->orderByDesc('comments_count'),
            'unanswered' => $discussions->whereDoesntHave('comments', fn ($query) => $query->visible()),
            'newest' => $discussions->orderByRaw('CASE WHEN pinned_at IS NULL THEN 1 ELSE 0 END'),
        };

        return view('home', [
            'categories' => Category::orderBy('id')->get(),
            'category' => $category,
            'search' => $search,
            'sort' => $sort,
            'sorts' => self::SORTS,
            'isFrontPage' => $isFrontPage,
            'featured' => $featured,
            'discussions' => $discussions->latest()->latest('id')->paginate(config('forum.per_page'))->withQueryString(),
        ]);
    }

    /**
     * The discussion that got the most likes in the last seven days. In a quiet
     * week that is the newest one.
     */
    private function photoOfTheWeek($user): ?Discussion
    {
        return Discussion::forCards($user)
            ->approved()
            ->withCount(['likes as likes_this_week' => fn ($query) => $query->where('created_at', '>=', now()->subWeek())])
            ->orderByDesc('likes_this_week')
            ->latest()
            ->latest('id')
            ->first();
    }
}
