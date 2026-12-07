<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $locale = $request->header('Accept-Language', 'ar');

        $categories = Category::withCount([
            'books as books_count' => fn ($q) => $q->where('quantity', '>', 0),
        ])->get();

        $data = $categories->map(fn (Category $cat) => [
            'id'          => $cat->id,
            'name'        => $locale === 'en' ? ($cat->name_en ?? $cat->name_ar) : $cat->name_ar,
            'slug'        => $cat->slug,
            'icon'        => $cat->icon ?? null,
            'books_count' => $cat->books_count,
        ]);

        return response()->json([
            'success' => true,
            'message' => '',
            'data'    => $data,
        ]);
    }

    public function books(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'available' => ['nullable', 'in:0,1'],
            'sort'      => ['nullable', 'in:newest,title,price'],
        ]);

        $locale = $request->header('Accept-Language', 'ar');
        $available = $validated['available'] ?? 1;
        $sort = $validated['sort'] ?? 'newest';

        $category = Category::findOrFail($id);

        $query = $category->books()
            ->with(['author:id,name', 'category:id,name_ar,name_en'])
            ->when((int) $available === 1, fn ($q) => $q->where('quantity', '>', 0));

        match ($sort) {
            'title' => $query->orderBy('title'),
            'price' => $query->orderBy('price'),
            default => $query->latest(),
        };

        $books = $query->paginate(20);
        $favoriteIds = $request->user()?->favorites()->pluck('books.id')->toArray() ?? [];

        return response()->json([
            'success' => true,
            'message' => '',
            'data'    => $books->getCollection()->map(fn ($book) => BookController::formatBook($book, $locale, $favoriteIds)),
            'meta'    => [
                'current_page' => $books->currentPage(),
                'last_page'    => $books->lastPage(),
                'per_page'     => $books->perPage(),
                'total'        => $books->total(),
            ],
        ]);
    }
}