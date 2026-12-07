<?php

namespace Database\Seeders;

use App\Models\Author;
use Illuminate\Database\Seeder;

class AuthorSeeder extends Seeder
{
    public function run(): void
    {
        $authors = [
            ['name' => 'عمرو عبد الحميد', 'bio' => 'كاتب وروائي مصري اشتهر بسلسلة قواعد جارتين وأرض زيكولا.'],
            ['name' => 'روبرت مارتن (Uncle Bob)', 'bio' => 'مهندس برمجيات ومؤلف كتاب Clean Code.'],
            ['name' => 'جيمس كلير', 'bio' => 'كاتب ومتحدث أمريكي متخصص في العادات وتطوير الذات.'],
            ['name' => 'نجيب محفوظ', 'bio' => 'أديب وروائي مصري حائز على جائزة نوبل في الأدب.'],
            ['name' => 'يوفال نوح هراري', 'bio' => 'مؤرخ وكاتب متخصص في تاريخ البشرية والعلوم.'],
        ];

        foreach ($authors as $author) {
            Author::firstOrCreate(['name' => $author['name']], $author);
        }
    }
}
