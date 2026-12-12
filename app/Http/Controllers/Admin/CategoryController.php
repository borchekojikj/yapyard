<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories', ['categories' => Category::withCount('discussions')->orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        Category::create($request->validate(['title' => ['required', 'string', 'max:40', Rule::unique('categories')]]));

        return back()->with('status', 'The category was added.');
    }

    public function update(Request $request, string $id)
    {
        $category = Category::findOrFail($id);
        $category->update($request->validateWithBag("category$id", [
            'title' => ['required', 'string', 'max:40', Rule::unique('categories')->ignore($category->id)],
        ]));

        return back()->with('status', 'The category was renamed.');
    }

    public function destroy(string $id)
    {
        $category = Category::withCount('discussions')->findOrFail($id);

        if ($category->discussions_count) {
            return back()->with('error', "“{$category->title}” still has discussions. Move or delete them first.");
        }

        $category->delete();

        return back()->with('status', 'The category was deleted.');
    }
}
