<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2'],
        ]);

        $locale = $request->header('Accept-Language', 'ar');
        $term = $validated['q'];
        $favoriteIds = $request->user()?->favorites()->pluck('books.id')->toArray() ?? [];

        $categories = Category::withCount([
            'books as books_count' => fn ($q) => $q->where('quantity', '>', 0),
        ])
            ->where('name_ar', 'like', "%{$term}%")
            ->orWhere('name_en', 'like', "%{$term}%")
            ->limit(5)
            ->get()
            ->map(fn (Category $cat) => [
                'id'          => $cat->id,
                'name'        => $locale === 'en' ? ($cat->name_en ?? $cat->name_ar) : $cat->name_ar,
                'slug'        => $cat->slug,
                'icon'        => $cat->icon ?? null,
                'books_count' => $cat->books_count,
            ]);

        $books = Book::with(['author:id,name', 'category:id,name_ar,name_en'])
            ->search($term)
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (Book $book) => BookController::formatBook($book, $locale, $favoriteIds));

        return response()->json([
            'success' => true,
            'message' => '',
            'data'    => [
                'categories' => $categories,
                'books' => $books,
            ],
        ]);
    }
}