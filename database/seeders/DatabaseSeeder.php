<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. حساب الأدمن الرئيسي ثم التصنيفات والمؤلفين والكتب
        $this->call([
            AdminSeeder::class,
            CategorySeeder::class,
            AuthorSeeder::class,
           BookSeeder::class, 
        ]);

        // 2. حساب مستعير تجريبي
        $customer = User::firstOrCreate(
            ['phone' => '+963900000002'],
            [
                'name' => 'أحمد المستعير',
                'password' => Hash::make('12345678'),
                'address_text' => 'دمشق - المزة - شارع الفيلات',
                'latitude' => 33.5021000,
                'longitude' => 36.2456000,
                 'locale' => 'ar'
            ]
        );

        if ($customer->wasRecentlyCreated) {
            $customer->forceFill([
                'role' => UserRole::Customer,
            ])->save();
        }
    }
}