<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $categories = Category::withCount('books')->orderBy('name_ar')->paginate(15, ['*'], 'categories_page')->withQueryString();
        $authors = Author::withCount('books')->when($q !== '', fn ($query) => $query->search($q))->orderBy('name')->paginate(15, ['*'], 'authors_page')->withQueryString();

        return view('admin.catalog', compact('categories', 'authors', 'q'));
    }

    public function saveCategory(Request $request, ?Category $category = null)
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:100', Rule::unique('categories', 'name_ar')->ignore($category)],
            'name_en' => ['required', 'string', 'max:100'],
        ]);
        if ($category?->exists) {
            $category->update($data);
        } else {
            Category::create($data + ['slug' => (Str::slug($data['name_en']) ?: 'category').'-'.Str::lower(Str::random(8))]);
        }

        return back()->with('success', __('messages.category_saved'));
    }

    public function deleteCategory(Category $category)
    {
        if (Book::withTrashed()->where('category_id', $category->id)->exists()) {
            throw ValidationException::withMessages(['category' => __('messages.category_has_books')]);
        }
        $category->delete();

        return back()->with('success', __('messages.category_deleted'));
    }

    public function saveAuthor(Request $request, ?Author $author = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('authors', 'name')->ignore($author)],
            'bio' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($author?->exists) {
            $author->update($data);
        } else {
            Author::create($data);
        }

        return back()->with('success', __('messages.author_saved'));
    }

    public function deleteAuthor(Author $author)
    {
        if (Book::withTrashed()->where('author_id', $author->id)->exists()) {
            throw ValidationException::withMessages(['author' => __('messages.author_has_books')]);
        }
        $author->delete();

        return back()->with('success', __('messages.author_deleted'));
    }
}
