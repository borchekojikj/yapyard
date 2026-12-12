<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Report;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reports', [
            'reports' => Report::open()
                ->with(['user', 'reportable' => fn (MorphTo $morphTo) => $morphTo->morphWith([
                    Comment::class => ['user', 'discussion'],
                    \App\Models\Discussion::class => ['user'],
                ])])
                ->oldest()
                ->paginate(15),
        ]);
    }

    /**
     * Nothing wrong with it: close every open report about the same thing.
     */
    public function dismiss(string $id)
    {
        Report::findOrFail($id)->reportable->reports()->open()->update(['resolved_at' => now()]);

        return back()->with('status', 'The report was closed. Nothing was removed.');
    }

    /**
     * Remove what was reported. Its reports go with it.
     */
    public function remove(string $id)
    {
        $item = Report::findOrFail($id)->reportable;

        DB::transaction(fn () => $item instanceof Comment ? $item->remove() : $item->delete());

        return back()->with('status', $item instanceof Comment ? 'The comment was removed.' : 'The discussion was removed.');
    }
}
