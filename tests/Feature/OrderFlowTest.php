<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeat_dispatch_from_a_stale_order_does_not_deduct_stock_twice(): void
    {
        $customer = User::create(['name' => 'Reader', 'phone' => '+963991234567', 'password' => 'test-password']);
        $admin = User::create(['name' => 'Admin', 'phone' => '+963991234568', 'password' => 'test-password']);
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $author = Author::create(['name' => 'Author']);
        $category = Category::create(['name_ar' => 'كتب', 'name_en' => 'Books', 'slug' => 'books']);
        $book = Book::create([
            'title' => 'Test book', 'description' => 'Example',
            'author_id' => $author->id, 'category_id' => $category->id,
            'quantity' => 5, 'price' => 500,
        ]);

        Sanctum::actingAs($customer);
        $payload = [
            'items' => [['book_id' => $book->id, 'quantity' => 1, 'return_date' => now()->addDays(3)->toDateString()]],
            'payment_method' => 'card', 'card_holder' => str_repeat('a', 80), 'card_last4' => '1234',
            'address_text' => 'Test address', 'latitude' => 33.5, 'longitude' => 36.3,
        ];
        $first = $this->postJson('/api/v1/orders', $payload)->assertCreated();
        $second = $this->postJson('/api/v1/orders', $payload)->assertCreated();
        $this->assertNotSame($first->json('data.code'), $second->json('data.code'));
        $this->assertMatchesRegularExpression('/^ORD-[0-9A-HJKMNP-TV-Z]{26}$/', $first->json('data.code'));

        $order = Order::findOrFail($first->json('data.id'));
        $staleCopy = Order::findOrFail($order->id);
        $this->assertSame(str_repeat('a', 80).' - ****1234', $order->payment_reference);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/orders/{$order->id}/status", ['status' => 'sent'])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'sent');

        try {
            app(OrderService::class)->changeStatus($staleCopy, OrderStatus::Sent, $admin);
            $this->fail('A stale order must not be dispatched again.');
        } catch (InvalidStatusTransitionException $exception) {
            $this->assertSame(OrderStatus::Sent, $exception->from);
        }

        $this->assertSame(4, $book->fresh()->quantity);
        $this->assertSame(1, $order->histories()->where('to_value', 'sent')->count());
    }
}
