<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo books may only be seeded locally or in tests.');
        }
        $authors = Author::all()->keyBy('name_ar');
        $categories = Category::all();

        if ($authors->isEmpty() || $categories->isEmpty()) {
            return;
        }

        $fallbackCategoryId = $categories->first()->id;

        $books = [
            [
                'title_ar' => 'أرض زيكولا',
                'title_en' => 'Land of Zikola',
                'author_ar' => 'عمرو عبد الحميد',
                'category_id' => $fallbackCategoryId,
                'description_ar' => 'رواية خيالية تدور أحداثها في أرض تتعامل بوحدات الذكاء بدل المال.',
                'description_en' => 'A fantasy novel set in a land where intelligence units are used as currency instead of money.',
                'price' => 45.00,
                'quantity' => 12,
                'isbn' => '9789774087201',
                'publish_year' => 2010,
            ],
            [
                'title_ar' => 'قواعد جارتين',
                'title_en' => 'Rules of Jartin',
                'author_ar' => 'عمرو عبد الحميد',
                'category_id' => $fallbackCategoryId,
                'description_ar' => 'رواية فانتازيا عربية حول مدينة تحكمها قواعد صارمة.',
                'description_en' => 'An Arabic fantasy novel about a city governed by strict rules.',
                'price' => 50.00,
                'quantity' => 8,
                'isbn' => '9789774087202',
                'publish_year' => 2018,
            ],
            [
                'title_ar' => 'الشيفرة النظيفة',
                'title_en' => 'Clean Code',
                'author_ar' => 'روبرت مارتن (Uncle Bob)',
                'category_id' => $categories->skip(1)->first()?->id ?? $fallbackCategoryId,
                'description_ar' => 'مرجع عملي لكتابة كود برمجي نظيف وسهل الصيانة.',
                'description_en' => 'A practical handbook for writing clean, maintainable software code.',
                'price' => 120.00,
                'quantity' => 10,
                'isbn' => '9780132350884',
                'publish_year' => 2008,
            ],
            [
                'title_ar' => 'العادات الذرية',
                'title_en' => 'Atomic Habits',
                'author_ar' => 'جيمس كلير',
                'category_id' => $categories->skip(2)->first()?->id ?? $fallbackCategoryId,
                'description_ar' => 'طريقة عملية وبسيطة لبناء عادات إيجابية والتخلص من العادات السلبية.',
                'description_en' => 'A simple and practical framework for building good habits and breaking bad ones.',
                'price' => 80.00,
                'quantity' => 15,
                'isbn' => '9780735211292',
                'publish_year' => 2018,
            ],
            [
                'title_ar' => 'أولاد حارتنا',
                'title_en' => 'Children of Gebelawi',
                'author_ar' => 'نجيب محفوظ',
                'category_id' => $fallbackCategoryId,
                'description_ar' => 'واحدة من أشهر الروايات العربية لنجيب محفوظ.',
                'description_en' => 'One of the most celebrated Arabic novels by Naguib Mahfouz.',
                'price' => 60.00,
                'quantity' => 5,
                'isbn' => '9789770910001',
                'publish_year' => 1959,
            ],
            [
                'title_ar' => 'العاقل: تاريخ مختصر للجنس البشري',
                'title_en' => 'Sapiens: A Brief History of Humankind',
                'author_ar' => 'يوفال نوح هراري',
                'category_id' => $categories->skip(3)->first()?->id ?? $fallbackCategoryId,
                'description_ar' => 'نظرة شاملة على تطور الإنسان وتاريخ الحضارات.',
                'description_en' => 'A comprehensive look at human evolution and the history of civilizations.',
                'price' => 95.00,
                'quantity' => 0,
                'isbn' => '9780062316097',
                'publish_year' => 2014,
            ],
        ];

        foreach ($books as $item) {
            $author = $authors->get($item['author_ar']) ?? $authors->first();

            Book::firstOrCreate(
                ['title' => $item['title_ar']],
                [
                    'category_id' => $item['category_id'],
                    'author_id' => $author->id,
                    'title_ar' => $item['title_ar'],
                    'title_en' => $item['title_en'],
                    'description_ar' => $item['description_ar'],
                    'description_en' => $item['description_en'],
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'isbn' => $item['isbn'],
                    'publish_year' => $item['publish_year'],
                ]
            );
        }
    }
}
