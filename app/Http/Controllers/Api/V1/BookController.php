<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'author_id'   => ['nullable', 'integer', 'exists:authors,id'],
            'available'   => ['nullable', 'in:0,1'],
            'sort'        => ['nullable', 'in:newest,title,price'],
            'q'           => ['nullable', 'string', 'min:1'],
        ]);

        $locale = $request->header('Accept-Language', 'ar');
        $available = $validated['available'] ?? 1;
        $sort = $validated['sort'] ?? 'newest';

        $query = Book::with(['author:id,name', 'category:id,name_ar,name_en'])
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $validated['category_id']))
            ->when($request->filled('author_id'), fn ($q) => $q->where('author_id', $validated['author_id']))
            ->when((int) $available === 1, fn ($q) => $q->where('quantity', '>', 0))
            ->when($request->filled('q'), fn ($q) => $q->search($validated['q']));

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
            'data'    => $books->getCollection()->map(fn (Book $book) => self::formatBook($book, $locale, $favoriteIds)),
            'meta'    => [
                'current_page' => $books->currentPage(),
                'last_page'    => $books->lastPage(),
                'per_page'     => $books->perPage(),
                'total'        => $books->total(),
            ],
        ]);
    }
public function show(Request $request, int $id): JsonResponse
    {
        $locale = $request->header('Accept-Language', 'ar');
        $book = Book::with(['author:id,name', 'category:id,name_ar,name_en'])->findOrFail($id);
        $favoriteIds = $request->user()?->favorites()->pluck('books.id')->toArray() ?? [];

        return response()->json([
            'success' => true,
            'message' => '',
            'data'    => self::formatBook($book, $locale, $favoriteIds),
        ]);
    }

    public static function formatBook(Book $book, string $locale = 'ar', array $favoriteIds = []): array
    {
        return [
            'id'           => $book->id,
            'title'        => $book->title,
            'description'  => $book->description ?? null,
            'price'        => (int) $book->price,
            'quantity'     => (int) $book->quantity,
            'is_available' => $book->quantity > 0,
            'cover_url'    => $book->cover_path ? asset('storage/' . $book->cover_path) : null,
            'is_favorite'  => in_array($book->id, $favoriteIds, true),
            'author'       => $book->author ? [
                'id'   => $book->author->id,
                'name' => $book->author->name,
            ] : null,
            'category'     => $book->category ? [
                'id'   => $book->category->id,
                'name' => $locale === 'en' ? ($book->category->name_en ?? $book->category->name_ar) : $book->category->name_ar,
            ] : null,
        ];
    }
}