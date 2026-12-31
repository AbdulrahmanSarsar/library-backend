<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FavoriteController extends Controller
{
    public static function ids(Request $request): array
    {
        $user = $request->bearerToken() ? $request->user('sanctum') : null;

        return $user
            ? $user->favorites()->pluck('books.id')->map(fn ($id) => (int) $id)->all()
            : [];
    }

    public function index(Request $request): JsonResponse
    {
        $locale = $request->header('Accept-Language', 'ar');
        $books = $request->user()->favorites()
            ->with(['author:id,name,name_en', 'category:id,name_ar,name_en'])
            ->orderByPivot('created_at', 'desc')
            ->orderByDesc('books.id')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => $books->getCollection()->map(fn (Book $book) => (new BookResource($book))->withContext($locale, [(int) $book->id])),
            'meta' => [
                'current_page' => $books->currentPage(),
                'last_page' => $books->lastPage(),
                'per_page' => $books->perPage(),
                'total' => $books->total(),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Book $book): JsonResponse
    {
        DB::table('favorites')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'book_id' => $book->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => '', 'data' => null]);
    }

    public function destroy(Request $request, Book $book): JsonResponse
    {
        $request->user()->favorites()->detach($book->id);

        return response()->json(['success' => true, 'message' => '', 'data' => null]);
    }
}
