<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name_ar' => 'روايات وأدب', 'name_en' => 'Novels & Literature', 'slug' => 'novels-literature', 'icon' => 'book-open'],
            ['name_ar' => 'برمجة وتقنية', 'name_en' => 'Programming & Tech', 'slug' => 'programming-tech', 'icon' => 'code'],
            ['name_ar' => 'تطوير الذات', 'name_en' => 'Self Development', 'slug' => 'self-development', 'icon' => 'sparkles'],
            ['name_ar' => 'تاريخ وحضارة', 'name_en' => 'History & Civilization', 'slug' => 'history-civilization', 'icon' => 'landmark'],
            ['name_ar' => 'علوم وفلسفة', 'name_en' => 'Science & Philosophy', 'slug' => 'science-philosophy', 'icon' => 'atom'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
