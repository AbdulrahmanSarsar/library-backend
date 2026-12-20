<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBookRequest;
use App\Models\Book;

class BookController extends Controller
{
    public function store(StoreBookRequest $request)
    {
        $data = $request->validated();
        $book = Book::create($data);

        return response()->json([
            'success' => true,
            'message' => 'تم اضافة الكتاب بنجاح',
            'data' => $book,
            201,
        ]);
    }
}
