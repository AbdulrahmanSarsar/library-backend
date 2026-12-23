<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UniversityCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_preserves_seeded_books_and_has_distinct_authors_and_descriptions(): void
    {
        $this->assertDatabaseHas('categories', ['slug' => 'novels-literature', 'name_ar' => 'روايات وأدب']);
        $this->assertDatabaseHas('authors', ['name' => 'نجيب محفوظ']);
        $this->assertDatabaseHas('authors', ['name' => 'فريق المكتبة']);

        $titles = [
            'رحلة بين الصفحات' => 'ليان سامر الحمصي',
            'رسائل من المكتبة' => 'رامي نزار الخطيب',
            'مدخل إلى البرمجة' => 'مروان أيمن النجار',
            'خطوة صغيرة كل يوم' => 'سلمى فؤاد العلي',
            'مدن على طريق الحرير' => 'كريم وائل منصور',
            'أسئلة عن الكون' => 'هبة نادر عيسى',
        ];

        $books = Book::whereIn('title', array_keys($titles))->with('author')->get();
        $this->assertCount(6, $books);
        $this->assertCount(6, $books->pluck('author_id')->unique());
        $this->assertSame(0, $books->firstWhere('title', 'رسائل من المكتبة')->quantity);
        $this->assertSame(15000.0, (float) $books->firstWhere('title', 'مدخل إلى البرمجة')->price);

        foreach ($books as $book) {
            $this->assertSame($titles[$book->title], $book->author->name);
            $this->assertNotEmpty($book->description);
            $this->assertNull($book->cover_path);
            $this->assertFalse(str_contains($book->title.' '.$book->description, 'تجريبي'));
        }
    }

    public function test_catalog_enrichment_does_not_overwrite_subsequent_edits(): void
    {
        $book = Book::where('title', 'رحلة بين الصفحات')->firstOrFail();
        $book->update(['description' => 'وصف حدّثه مدير المكتبة لاحقاً']);
        $authorCount = Author::count();

        $migration = require database_path('migrations/2026_12_23_080000_enrich_university_catalog.php');
        $migration->up();

        $this->assertSame('وصف حدّثه مدير المكتبة لاحقاً', $book->fresh()->description);
        $this->assertSame($authorCount, Author::count());
    }
}
