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
        $books = [
            [
                'title' => 'أرض زيكولا',
                'category_slug' => 'novels-literature',
                'author_name' => 'عمرو عبد الحميد',
                'description' => 'رواية خيالية تدور أحداثها في أرض يُتداول فيها الذكاء بدلاً من المال.',
                'price' => 15000,
                'quantity' => 5,
                'isbn' => '9789776541234',
                'publish_year' => 2010,
            ],
            [
                'title' => 'Clean Code',
                'category_slug' => 'programming-tech',
                'author_name' => 'روبرت مارتن (Uncle Bob)',
                'description' => 'دليل عملي لكتابة شيفرة برمجية نظيفة وقابلة للصيانة.',
                'price' => 35000,
                'quantity' => 4,
                'isbn' => '9780132350884',
                'publish_year' => 2008,
            ],
            [
                'title' => 'العادات الذرية',
                'category_slug' => 'self-development',
                'author_name' => 'جيمس كلير',
                'description' => 'طريقة سهلة ومثبتة لبناء عادات إيجابية والتخلص من العادات السيئة.',
                'price' => 25000,
                'quantity' => 6,
                'isbn' => '9780735211292',
                'publish_year' => 2018,
            ],
            [
                'title' => 'قصر الشوق',
                'category_slug' => 'history-civilization',
                'author_name' => 'نجيب محفوظ',
                'description' => 'الجزء الثاني من ثلاثية القاهرة الشهيرة.',
                'price' => 18000,
                'quantity' => 3,
                'isbn' => '9789770923451',
                'publish_year' => 1957,
            ],
            [
                'title' => 'العاقل: تاريخ مختصر للنوع البشري',
                'category_slug' => 'science-philosophy',
                'author_name' => 'يوفال نوح هراري',
                'description' => 'استعراض شامل لتطور الإنسان عبر التاريخ والعلوم والثقافة.',
                'price' => 30000,
                'quantity' => 4,
                'isbn' => '9780062316097',
                'publish_year' => 2011,
            ],
        ];

        foreach ($books as $book) {
            $category = Category::where('slug', $book['category_slug'])->firstOrFail();
            $author = Author::where('name', $book['author_name'])->firstOrFail();

            Book::firstOrCreate(
                ['title' => $book['title']],
                [
                    'category_id' => $category->id,
                    'author_id' => $author->id,
                    'description' => $book['description'],
                    'price' => $book['price'],
                    'quantity' => $book['quantity'],
                    'isbn' => $book['isbn'],
                    'publish_year' => $book['publish_year'],
                ]
            );
        }
    }
}