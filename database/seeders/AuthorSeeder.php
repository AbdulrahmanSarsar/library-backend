<?php

namespace Database\Seeders;

use App\Models\Author;
use Illuminate\Database\Seeder;

class AuthorSeeder extends Seeder
{
    public function run(): void
    {
        $authors = [
            ['name_ar' => 'عمرو عبد الحميد', 'bio_ar' => 'كاتب وروائي مصري اشتهر بسلسلة قواعد جارتين وأرض زيكولا.'],
            ['name_ar' => 'روبرت مارتن (Uncle Bob)', 'bio_ar' => 'مهندس برمجيات ومؤلف كتاب Clean Code.'],
            ['name_ar' => 'جيمس كلير', 'bio_ar' => 'كاتب ومتحدث أمريكي متخصص في العادات وتطوير الذات.'],
            ['name_ar' => 'نجيب محفوظ', 'bio_ar' => 'أديب وروائي مصري حائز على جائزة نوبل في الأدب.'],
            ['name_ar' => 'يوفال نوح هراري', 'bio_ar' => 'مؤرخ وكاتب متخصص في تاريخ البشرية والعلوم.'],
        ];

        foreach ($authors as $author) {
            Author::firstOrCreate(['name_ar' => $author['name_ar']], $author);
        }
    }
}