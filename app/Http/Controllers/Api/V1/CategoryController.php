<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CategoryBookRequest;
use App\Http\Resources\BookResource;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $locale = str_starts_with(strtolower($request->header('Accept-Language', 'ar')), 'en') ? 'en' : 'ar';
        app()->setLocale($locale);

        $categories = Category::withCount([
            'books as books_count' => fn ($q) => $q->where('quantity', '>', 0),
        ])->get();

        $data = $categories->map(fn (Category $cat) => (new CategoryResource($cat))->withLocale($locale));

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => $data,
        ]);
    }

    public function books(CategoryBookRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();

        $locale = str_starts_with(strtolower($request->header('Accept-Language', 'ar')), 'en') ? 'en' : 'ar';
        app()->setLocale($locale);

        $available = $validated['available'] ?? 1;
        $sort = $validated['sort'] ?? 'newest';

        $category = Category::findOrFail($id);

        $query = $category->books()
            ->with(['author:id,name_ar,name_en', 'category:id,name_ar,name_en'])
            ->when((int) $available === 1, fn ($q) => $q->where('quantity', '>', 0));

        match ($sort) {
            'title' => $query->orderBy($locale === 'en' ? 'title_en' : 'title_ar'),
            'price' => $query->orderBy('price'),
            default => $query->latest(),
        };

        $books = $query->paginate(20);
        // Favorites remain on-device until the backend feature is implemented.
        $favoriteIds = [];

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => $books->getCollection()->map(fn ($book) => (new BookResource($book))->withContext($locale, $favoriteIds)),
            'meta' => [
                'current_page' => $books->currentPage(),
                'last_page' => $books->lastPage(),
                'per_page' => $books->perPage(),
                'total' => $books->total(),
            ],
        ]);
    }
}