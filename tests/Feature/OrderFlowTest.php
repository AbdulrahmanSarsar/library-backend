<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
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
        $first = $this->postJson('/api/v1/orders', $payload)
            ->assertCreated()
            ->assertJsonPath('data.items.0.book.id', $book->id)
            ->assertJsonPath('data.items.0.book.title', $book->title);
        $second = $this->postJson('/api/v1/orders', $payload)->assertCreated();
        $this->assertNotSame($first->json('data.code'), $second->json('data.code'));
        $this->assertMatchesRegularExpression('/^ORD-[0-9A-HJKMNP-TV-Z]{26}$/', $first->json('data.code'));

        $order = Order::findOrFail($first->json('data.id'));
        $staleCopy = Order::findOrFail($order->id);
        $this->assertSame('simulation', $order->payment_reference);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);

        foreach (['card', 'e_wallet'] as $method) {
            $simulated = $this->postJson('/api/v1/orders', array_merge(Arr::except($payload, ['card_holder', 'card_last4']), ['payment_method' => $method]))
                ->assertCreated()
                ->assertJsonPath('data.payment_status.value', 'unpaid')
                ->assertJsonPath('data.payment_method.value', $method);
            $simulatedOrder = Order::findOrFail($simulated->json('data.id'));
            $this->assertSame('simulation', $simulatedOrder->payment_reference);
            Sanctum::actingAs($admin);
            app(OrderService::class)->changePaymentStatus($simulatedOrder, PaymentStatus::Paid, $admin);
            $this->assertSame(PaymentStatus::Paid, $simulatedOrder->fresh()->payment_status);
            Sanctum::actingAs($customer);
        }

        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/orders/{$order->id}/status", ['status' => 'sent'])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'sent');

        $retried = app(OrderService::class)->changeStatus($staleCopy, OrderStatus::Sent, $admin);
        $this->assertSame(OrderStatus::Sent, $retried->status);

        $this->assertSame(4, $book->fresh()->quantity);
        $this->assertSame(1, $order->histories()->where('to_value', 'sent')->count());
    }
}
