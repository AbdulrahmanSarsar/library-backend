<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Http\Resources\CategoryResource;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        $locale = $request->header('Accept-Language', 'ar');
        $term = $validated['q'];
        // Favorites remain on-device until the backend feature is implemented.
        $favoriteIds = [];

        $categories = Category::withCount([
            'books as books_count' => fn ($q) => $q->where('quantity', '>', 0),
        ])
            ->where('name_ar', 'like', "%{$term}%")
            ->orWhere('name_en', 'like', "%{$term}%")
            ->limit(5)
            ->get()
            ->map(fn (Category $cat) => (new CategoryResource($cat))->withLocale($locale));

        $books = Book::with(['author:id,name,name_en', 'category:id,name_ar,name_en'])
            ->search($term)
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (Book $book) => (new BookResource($book))->withContext($locale, $favoriteIds));

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => [
                'categories' => $categories,
                'books' => $books,
            ],
        ]);
    }
}
