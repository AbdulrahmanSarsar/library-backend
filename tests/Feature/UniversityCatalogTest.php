<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UniversityCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_keeps_seeded_categories_and_authors_without_integration_labels(): void
    {
        $this->assertDatabaseHas('categories', ['slug' => 'novels-literature', 'name_ar' => 'روايات وأدب']);
        $this->assertDatabaseHas('authors', ['name' => 'نجيب محفوظ']);

        $author = Author::where('name', 'فريق المكتبة')->firstOrFail();
        $books = Book::where('author_id', $author->id)->get();
        $this->assertCount(6, $books);
        $this->assertSame(0, $books->firstWhere('title', 'رسائل من المكتبة')->quantity);
        $this->assertSame(15000.0, (float) $books->firstWhere('title', 'مدخل إلى البرمجة')->price);
        $this->assertFalse($books->contains(fn (Book $book): bool => str_contains($book->title.' '.$book->description, 'تجريبي')));
    }
}
