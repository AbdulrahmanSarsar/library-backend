<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(BookRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $locale = $request->header('Accept-Language', 'ar');
        $available = $validated['available'] ?? 1;
        $sort = $validated['sort'] ?? 'newest';

        $query = Book::with(['author:id,name,name_en', 'category:id,name_ar,name_en'])
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $validated['category_id']))
            ->when($request->filled('author_id'), fn ($q) => $q->where('author_id', $validated['author_id']))
            ->when((int) $available === 1, fn ($q) => $q->where('quantity', '>', 0))
            ->when($request->filled('q'), fn ($q) => $q->search($validated['q']));

        match ($sort) {
            'title' => $query->orderByRaw($locale === 'en' ? 'COALESCE(title_en, title)' : 'title'),
            'price' => $query->orderBy('price'),
            default => $query->latest(),
        };

        $books = $query->paginate(20);
        // Favorites remain on-device until the backend feature is implemented.
        $favoriteIds = [];

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => $books->getCollection()->map(fn (Book $book) => (new BookResource($book))->withContext($locale, $favoriteIds)),
            'meta' => [
                'current_page' => $books->currentPage(),
                'last_page' => $books->lastPage(),
                'per_page' => $books->perPage(),
                'total' => $books->total(),
            ],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $locale = $request->header('Accept-Language', 'ar');
        $book = Book::with(['author:id,name,name_en', 'category:id,name_ar,name_en'])->findOrFail($id);
        // Favorites remain on-device until the backend feature is implemented.
        $favoriteIds = [];

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => (new BookResource($book))->withContext($locale, $favoriteIds),
        ]);
    }
}
