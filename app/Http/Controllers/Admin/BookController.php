<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $books = Book::with(['author', 'category'])
            ->when($search !== '', fn ($q) => $q->search($search))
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
            'authors' => Author::orderBy('name_ar')->get(),
        ]);
    }

    public function show(Book $book)
    {
        $book->load(['author', 'category']);
        $borrows = $book->orderItems()->activeBorrows()->with('order.user')->orderBy('return_date')->paginate(15);

        return view('admin.books.show', compact('book', 'borrows'));
    }

    public function store(Request $request)
    {
        return $this->save($request, new Book);
    }

    public function update(Request $request, Book $book)
    {
        return $this->save($request, $book);
    }

    private function save(Request $request, Book $book)
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'author_name_ar' => ['required', 'string', 'max:120'],
            'author_name_en' => ['nullable', 'string', 'max:120'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'original_quantity' => [Rule::requiredIf($book->exists), 'nullable', 'integer', 'min:0'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'description_ar' => ['required', 'string', 'max:10000'],
            'description_en' => ['nullable', 'string', 'max:10000'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'publish_year' => ['nullable', 'integer', 'min:1901', 'max:'.min(2155, now()->year)],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $cover = $request->file('cover')?->store('covers', 'public');
        try {
            DB::transaction(function () use (&$book, $data, $cover) {
                if ($book->exists) {
                    $book = Book::query()->lockForUpdate()->findOrFail($book->id);
                    if ($book->quantity !== (int) $data['original_quantity']) {
                        throw ValidationException::withMessages(['quantity' => 'تغيّر المخزون منذ فتح الصفحة؛ أعد تحميلها قبل الحفظ.']);
                    }
                }
                $author = Author::firstOrCreate(
                    ['name_ar' => trim($data['author_name_ar'])],
                    ['name_en' => filled($data['author_name_en'] ?? null) ? trim($data['author_name_en']) : null]
                );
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

        return redirect()->route('admin.books.show', $book)->with('success', 'تم حفظ الكتاب.');
    }

    public function destroy(Book $book)
    {
        DB::transaction(function () use ($book) {
            $book = Book::query()->lockForUpdate()->findOrFail($book->id);
            $outstanding = $book->orderItems()->whereNull('returned_at')->whereHas('order', fn ($q) => $q->whereIn('status', OrderStatus::cases()))->exists();
            if ($outstanding) {
                throw ValidationException::withMessages(['book' => 'لا يمكن حذف كتاب مرتبط بطلب لم يُرجع بعد.']);
            }
            $book->delete();
        });

        return redirect()->route('admin.books.index')->with('success', 'تم حذف الكتاب من القائمة مع حفظ تاريخ الطلبات.');
    }
}