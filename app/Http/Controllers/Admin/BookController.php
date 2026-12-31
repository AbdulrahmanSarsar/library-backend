<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBookRequest;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $books = Book::with(['author', 'category'])
            ->when($search !== '', fn ($q) => $q->search($search))
            ->when(in_array($request->input('transaction_type'), ['rent', 'sale'], true), fn ($q) => $q->where('transaction_type', $request->input('transaction_type')))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->integer('category')))
            ->when($request->input('stock') === 'available', fn ($q) => $q->where('quantity', '>', 0))
            ->when($request->input('stock') === 'low', fn ($q) => $q->whereBetween('quantity', [1, 2]))
            ->when($request->input('stock') === 'attention', fn ($q) => $q->where('quantity', '<=', 2))
            ->when($request->input('stock') === 'out', fn ($q) => $q->where('quantity', 0))
            ->latest()->paginate(15)->withQueryString();
        $categories = Category::orderBy('name_ar')->get();

        return view('admin.books.index', compact('books', 'categories', 'search'));
    }

    public function create()
    {
        return $this->form(new Book);
    }

    public function edit(Book $book)
    {
        return $this->form($book->load('author'));
    }

    private function form(Book $book)
    {
        return view('admin.books.form', [
            'book' => $book,
            'categories' => Category::orderBy('name_ar')->get(),
            'authors' => Author::orderBy('name')->get(),
        ]);
    }

    public function show(Book $book)
    {
        $book->load(['author', 'category']);
        $borrows = $book->orderItems()->activeBorrows()->with('order.user')->orderBy('return_date')->paginate(15);

        return view('admin.books.show', compact('book', 'borrows'));
    }

    public function store(StoreBookRequest $request)
    {
        return $this->save($request, new Book);
    }

    public function update(StoreBookRequest $request, Book $book)
    {
        return $this->save($request, $book);
    }

    private function save(StoreBookRequest $request, Book $book)
    {
        $data = $request->validated();
        $cover = $request->file('cover')?->store('covers', 'public');
        try {
            DB::transaction(function () use (&$book, $data, $cover) {
                if ($book->exists) {
                    $book = Book::query()->lockForUpdate()->findOrFail($book->id);
                    if ($book->quantity !== (int) $data['original_quantity']) {
                        throw ValidationException::withMessages(
                            ['quantity' => __('messages.book_stock_changed'),
                            ]);
                    }
                }
                $author = Author::firstOrCreate(
                    ['name' => trim($data['author_name_ar'])],
                    ['name_en' => filled($data['author_name_en'] ?? null) ? trim($data['author_name_en']) : null]
                );
                if (blank($author->name_en) && filled($data['author_name_en'] ?? null)) {
                    $author->update(['name_en' => trim($data['author_name_en'])]);
                }
                $book->fill(collect($data)->except(['author_name_ar', 'author_name_en', 'cover', 'original_quantity'])->all());
                $book->author_id = $author->id;
                if ($cover) {
                    $book->cover_path = $cover;
                }
                $book->save();
            });
        } catch (\Throwable $e) {
            if ($cover) {
                Storage::disk('public')->delete($cover);
            }
            throw $e;
        }

        return redirect()->route('admin.books.show', $book)->with('success', __('messages.book_saved'));
    }

    public function destroy(Book $book)
    {
        DB::transaction(function () use ($book) {
            $book = Book::query()->lockForUpdate()->findOrFail($book->id);
            $outstanding = $book->orderItems()->where(function ($items) {
                $items->whereHas('order', fn ($q) => $q->whereIn('status', [OrderStatus::Preparing, OrderStatus::Sent]))
                    ->orWhere(fn ($q) => $q->where('transaction_type', 'rent')->whereNull('returned_at')
                        ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Received)));
            })->exists();
            if ($outstanding) {
                throw ValidationException::withMessages(['book' => __('messages.book_has_outstanding_orders'),
                ]);
            }
            $book->delete();
        });

        return redirect()->route('admin.books.index')->with('success', __('messages.book_deleted'));
    }
}
