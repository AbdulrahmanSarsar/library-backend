<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['phone' => '+963934901674'],
            [
                'name' => 'Admin',
                'password' => Hash::make('56478uhjn'),
            ]
        );

        if ($user->wasRecentlyCreated) {
            $user->forceFill([
                'role' => 'admin',
            ])->save();
        }
    }
}
