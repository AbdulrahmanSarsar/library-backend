<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_order_lifecycle_and_stock_rejection(): void
    {
        [$reader, $admin, $book] = $this->fixture();
        $other = User::create(['name' => 'Other reader', 'phone' => '+963991234561', 'password' => 'test-password']);
        Sanctum::actingAs($reader);

        $tooMany = $this->payload($book);
        $tooMany['items'][0]['quantity'] = 3;
        $this->postJson('/api/v1/orders', $tooMany)
            ->assertConflict()
            ->assertJsonPath('code', 'insufficient_stock')
            ->assertJsonPath('message', __('exceptions.insufficient_stock', [
                'title' => 'Test book',
                'quantity' => '2',
            ]));
        $this->assertDatabaseMissing('orders', ['user_id' => $reader->id]);

        $created = $this->postJson('/api/v1/orders', $this->payload($book))
            ->assertCreated()
            ->assertJsonPath('data.status.value', 'preparing')
            ->assertJsonPath('data.payment_method.value', 'cash_on_delivery')
            ->assertJsonPath('data.total_price', 1000)
            ->assertJsonPath('data.items.0.book.author.name', 'Author')
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.can_confirm_receipt', false)
            ->assertJsonPath('data.latitude', 33.5);
        $id = $created->json('data.id');

        $this->getJson('/api/v1/orders?status=preparing')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->getJson("/api/v1/orders/{$id}")->assertOk()->assertJsonPath('data.id', $id);
        $this->patchJson("/api/v1/orders/{$id}/status", ['status' => 'received'])->assertConflict();
        $this->assertSame(2, $book->fresh()->quantity);

        Sanctum::actingAs($other);
        $this->getJson("/api/v1/orders/{$id}")->assertForbidden();
        $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(0, 'data');

        $this->actingAs($admin, 'web')->patch("/admin/orders/{$id}", [
            'status' => 'sent',
            'payment_status' => 'paid',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(0, $book->fresh()->quantity);

        Sanctum::actingAs($reader);
        $this->getJson("/api/v1/orders/{$id}")->assertOk()
            ->assertJsonPath('data.can_confirm_receipt', true)
            ->assertJsonPath('data.payment_status.value', 'paid');
        $received = $this->patchJson("/api/v1/orders/{$id}/status", ['status' => 'received'])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'received')
            ->assertJsonPath('data.can_confirm_receipt', false);
        $this->assertSame(['preparing', 'sent', 'received'], array_column($received->json('data.timeline'), 'status'));
        $this->assertSame(0, $book->fresh()->quantity);
        $this->getJson('/api/v1/orders?status=received')->assertOk()->assertJsonPath('data.0.id', $id);
    }

    public function test_admin_order_update_rolls_back_when_payment_save_fails(): void
    {
        [$reader, $admin, $book] = $this->fixture();
        Sanctum::actingAs($reader);
        $id = $this->postJson('/api/v1/orders', $this->payload($book))->assertCreated()->json('data.id');

        DB::unprepared("CREATE TRIGGER test_payment_error BEFORE UPDATE OF payment_status ON orders WHEN NEW.payment_status = 'paid' BEGIN SELECT RAISE(ABORT, 'simulated payment write failure'); END;");

        $this->actingAs($admin, 'web')->patch("/admin/orders/{$id}", [
            'status' => 'sent',
            'payment_status' => 'paid',
        ])->assertRedirect()->assertSessionHas('error');

        $order = Order::findOrFail($id);
        $this->assertSame('preparing', $order->status->value);
        $this->assertSame('unpaid', $order->payment_status->value);
        $this->assertSame(2, $book->fresh()->quantity);
        $this->assertSame(['preparing'], $order->histories()->pluck('to_value')->all());
    }

    private function fixture(): array
    {
        $reader = User::create(['name' => 'Reader', 'phone' => '+963991234560', 'password' => 'test-password']);
        $admin = User::create(['name' => 'Admin', 'phone' => '+963991234562', 'password' => 'test-password']);
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $author = Author::create(['name' => 'Author']);
        $category = Category::create(['name_ar' => 'فحص الربط', 'name_en' => 'Integration Check', 'slug' => 'integration-check']);
        $book = Book::create([
            'title' => 'Test book', 'description' => 'Synthetic book',
            'author_id' => $author->id, 'category_id' => $category->id,
            'quantity' => 2, 'price' => 500,
        ]);

        return [$reader, $admin, $book];
    }

    private function payload(Book $book): array
    {
        return [
            'items' => [['book_id' => $book->id, 'quantity' => 2, 'return_date' => now()->addDays(3)->toDateString()]],
            'payment_method' => 'cash_on_delivery',
            'address_text' => 'Test address',
            'latitude' => 33.5,
            'longitude' => 36.3,
        ];
    }
}
