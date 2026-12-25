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
        $authors = Author::withCount('books')->when($q !== '', fn ($query) => $query->search($q))->orderBy('name_ar')->paginate(15, ['*'], 'authors_page')->withQueryString();

        return view('admin.catalog', compact('categories', 'authors', 'q'));
    }

    public function saveCategory(Request $request, ?Category $category = null)
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:100', Rule::unique('categories', 'name_ar')->ignore($category)],
            'name_en' => ['nullable', 'string', 'max:100'],
        ]);
        if ($category?->exists) {
            $category->update($data);
        } else {
            $slugBase = filled($data['name_en'] ?? null) ? Str::slug($data['name_en']) : 'category';
            Category::create($data + ['slug' => ($slugBase ?: 'category').'-'.Str::lower(Str::random(8))]);
        }

        return back()->with('success', 'تم حفظ التصنيف.');
    }

    public function deleteCategory(Category $category)
    {
        if (Book::withTrashed()->where('category_id', $category->id)->exists()) {
            throw ValidationException::withMessages(['category' => 'لا يمكن حذف تصنيف مرتبط بكتب.']);
        }
        $category->delete();

        return back()->with('success', 'تم حذف التصنيف.');
    }

    public function saveAuthor(Request $request, ?Author $author = null)
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:120', Rule::unique('authors', 'name_ar')->ignore($author)],
            'name_en' => ['nullable', 'string', 'max:120'],
            'bio_ar' => ['nullable', 'string', 'max:2000'],
            'bio_en' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($author?->exists) {
            $author->update($data);
        } else {
            Author::create($data);
        }

        return back()->with('success', 'تم حفظ المؤلف.');
    }

    public function deleteAuthor(Author $author)
    {
        if (Book::withTrashed()->where('author_id', $author->id)->exists()) {
            throw ValidationException::withMessages(['author' => 'لا يمكن حذف مؤلف مرتبط بكتب.']);
        }
        $author->delete();

        return back()->with('success', 'تم حذف المؤلف.');
    }
}