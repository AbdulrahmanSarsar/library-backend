<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo data may only be seeded in local and testing environments.');
        }

        // 1. حساب أدمن تجريبي
        User::firstOrCreate(
            ['phone' => '+963900000001'],
            [
                'name' => 'مدير المكتبة',
                'email' => 'library-admin@example.test',
                'password' => '12345678', // يتشفر تلقائياً بسبب cast('hashed')
                'role' => UserRole::Admin,
                'locale' => 'ar',
            ]
        );

        // 2. حساب مستعير تجريبي
        User::firstOrCreate(
            ['phone' => '+963900000002'],
            [
                'name' => 'أحمد المستعير',
                'email' => 'library-reader@example.test',
                'password' => '12345678',
                'locale' => 'ar',
                'address_text' => 'دمشق - المزة - شارع الفيلات',
                'latitude' => 33.5021000,
                'longitude' => 36.2456000,
            ]
        );

        // 3. تعبئة التصنيفات والمؤلفين
        $this->call([
            CategorySeeder::class,
            AuthorSeeder::class,
        ]);
    }
}
