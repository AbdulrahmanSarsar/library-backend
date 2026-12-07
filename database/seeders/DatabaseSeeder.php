<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    
    
        // 1. حساب أدمن تجريبي
        User::firstOrCreate(
            ['phone' => '0900000001'],
            [
                'name'     => 'مدير المكتبة',
                'password' => '12345678', // يتشفر تلقائياً بسبب cast('hashed')
                'role'     => UserRole::Admin,
                'locale'   => 'ar',
            ]
        );

        // 2. حساب مستعير تجريبي
        User::firstOrCreate(
            ['phone' => '0900000002'],
            [
                'name'         => 'أحمد المستعير',
                'password'     => '12345678',
                'role'         => UserRole::Customer,
                'locale'       => 'ar',
                'address_text' => 'دمشق - المزة - شارع الفيلات',
                'latitude'     => 33.5021000,
                'longitude'    => 36.2456000,
            ]
        );

        // 3. تعبئة التصنيفات والمؤلفين ثم الكتب
        $this->call([
            CategorySeeder::class,
            AuthorSeeder::class,
            BookSeeder::class,
        ]);
    }
}
