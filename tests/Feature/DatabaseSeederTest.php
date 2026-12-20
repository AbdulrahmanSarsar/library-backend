<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_can_be_run_twice_without_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $counts = [User::count(), Category::count(), Author::count()];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, [User::count(), Category::count(), Author::count()]);
        $this->assertSame(2, $counts[0]);
        $this->assertGreaterThan(0, $counts[1]);
        $this->assertGreaterThan(0, $counts[2]);
        $this->assertSame(UserRole::Admin, User::where('phone', '+963900000001')->firstOrFail()->role);
        $this->assertSame(UserRole::Customer, User::where('phone', '+963900000002')->firstOrFail()->role);

        $this->postJson('/api/v1/auth/login', ['phone' => '0900000002', 'password' => '12345678'])
            ->assertOk()
            ->assertJsonPath('data.user.phone', '+963900000002')
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_demo_seeder_refuses_to_run_in_production(): void
    {
        $this->app->instance('env', 'production');

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Demo data may only be seeded in local and testing environments.');

            (new DatabaseSeeder)->run();
        } finally {
            $this->app->instance('env', 'testing');
        }
    }
}
