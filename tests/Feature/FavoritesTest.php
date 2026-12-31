<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoritesTest extends TestCase
{
    use RefreshDatabase;

    public function test_favorites_are_idempotent_private_and_reflected_in_catalog(): void
    {
        $book = Book::query()->firstOrFail();
        $reader = User::factory()->create();
        $other = User::factory()->create();
        $url = '/api/v1/favorites/'.$book->id;
        $this->getJson('/api/v1/favorites')->assertUnauthorized();
        $this->postJson($url)->assertUnauthorized();

        $headers = ['Authorization' => 'Bearer '.$reader->createToken('favorites-test')->plainTextToken];
        $this->postJson($url, [], $headers)->assertOk()->assertJsonPath('data', null);
        $this->postJson($url, [], $headers)->assertOk();
        $this->assertDatabaseCount('favorites', 1);
        $this->getJson('/api/v1/favorites', $headers)->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $book->id)
            ->assertJsonPath('data.0.is_favorite', true);
        $this->getJson('/api/v1/books/'.$book->id, $headers)->assertOk()
            ->assertJsonPath('data.is_favorite', true);

        $this->app['auth']->forgetGuards();
        $otherHeaders = ['Authorization' => 'Bearer '.$other->createToken('favorites-test')->plainTextToken];
        $this->getJson('/api/v1/favorites', $otherHeaders)->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/books/'.$book->id, $otherHeaders)->assertOk()
            ->assertJsonPath('data.is_favorite', false);
        $this->deleteJson($url, [], $otherHeaders)->assertOk();
        $this->assertDatabaseCount('favorites', 1);

        $this->app['auth']->forgetGuards();
        $this->deleteJson($url, [], $headers)->assertOk();
        $this->deleteJson($url, [], $headers)->assertOk();
        $this->assertDatabaseCount('favorites', 0);
        $this->postJson('/api/v1/favorites/9999999', [], $headers)->assertNotFound();
    }
}
