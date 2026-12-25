<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    { /*
        DB::transaction(function (): void {
            $author = DB::table('authors')
                ->where('name', 'فريق المكتبة التجريبي')
                ->first();

            if ($author !== null) {
                $titles = [
                    'رحلة بين الصفحات',
                    'رسائل من المكتبة',
                    'مدخل إلى البرمجة',
                    'خطوة صغيرة كل يوم',
                    'مدن على طريق الحرير',
                    'أسئلة عن الكون',
                ];
                foreach ($titles as $title) {
                    $book = DB::table('books')
                        ->where('author_id', $author->id)
                        ->where('title', '[تجريبي] '.$title);
                    $book->whereNull('deleted_at')
                        ->where('description', 'بيانات تجريبية لاختبار البحث والفلترة والاستعارة في تطبيق المكتبة.')
                        ->update(['description' => '']);
                    DB::table('books')
                        ->where('author_id', $author->id)
                        ->where('title', '[تجريبي] '.$title)
                        ->whereNull('deleted_at')
                        ->update(['title' => $title]);
                }

                DB::table('authors')
                    ->where('id', $author->id)
                    ->update(['name' => 'فريق المكتبة']);
            }

            DB::table('users')
                ->whereIn('phone', ['+963900009901', '+963900009902', '+963900009903'])
                ->where('role', 'customer')
                ->where('name', 'قارئ تجريبي للمكتبة')
                ->update(['name' => 'قارئ المكتبة']);
        });
 */   }

    public function down(): void
    {
        // Display cleanup must not overwrite titles or names edited after release.
    }
};
