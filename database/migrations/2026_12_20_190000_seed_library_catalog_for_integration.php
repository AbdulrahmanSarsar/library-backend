<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Database\Seeders\AuthorSeeder;
use Database\Seeders\CategorySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    { /*
        DB::transaction(function (): void {
            app(CategorySeeder::class)->run();
            app(AuthorSeeder::class)->run();

            $author = Author::firstOrCreate(['name' => 'فريق المكتبة التجريبي']);
            $books = [
                ['novels-literature', 'رحلة بين الصفحات', 10000, 6],
                ['novels-literature', 'رسائل من المكتبة', 12000, 0],
                ['programming-tech', 'مدخل إلى البرمجة', 15000, 5],
                ['self-development', 'خطوة صغيرة كل يوم', 8000, 4],
                ['history-civilization', 'مدن على طريق الحرير', 13000, 3],
                ['science-philosophy', 'أسئلة عن الكون', 11000, 2],
            ];

            foreach ($books as [$categorySlug, $title, $price, $quantity]) {
                $categoryId = Category::where('slug', $categorySlug)->firstOrFail()->id;

                Book::withTrashed()->firstOrCreate(
                    ['title' => '[تجريبي] '.$title, 'author_id' => $author->id],
                    [
                        'category_id' => $categoryId,
                        'description' => 'بيانات تجريبية لاختبار البحث والفلترة والاستعارة في تطبيق المكتبة.',
                        'price' => $price,
                        'quantity' => $quantity,
                    ],
                );
            }
        });
*/    }

    public function down(): void
    {
        // Preserve catalog records and any orders referring to them.
    }
};
