<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Services\AdminReportService;
use App\Services\FcmService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LibraryPullRequestRepairTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $reader = User::create(['name' => 'Reader One', 'phone' => '+963991211111', 'password' => 'password-test', 'locale' => 'en']);
        $other = User::create(['name' => 'Other Reader', 'phone' => '+963991211112', 'password' => 'password-test']);
        $admin = User::create(['name' => 'Admin', 'phone' => '+963991211113', 'password' => 'password-test']);
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $category = Category::create(['name_ar' => 'اختبار', 'slug' => 'repair-test-category']);
        $author = Author::create(['name_ar' => 'المؤلف', 'name_en' => 'Author']);
        $book = Book::create([
            'title_ar' => 'كتاب اختبار', 'title_en' => 'Test book',
            'description_ar' => 'وصف', 'description_en' => 'Description', 'author_id' => $author->id,
            'category_id' => $category->id, 'quantity' => 12, 'price' => 1000,
        ]);

        return [$reader, $other, $admin, $book];
    }

    private function payload(Book $book, int $quantity = 2): array
    {
        return [
            'items' => [['book_id' => $book->id, 'quantity' => $quantity, 'return_date' => today()->addDays(3)->toDateString()]],
            'payment_method' => 'cash_on_delivery', 'address_text' => 'Test address',
            'latitude' => 33.5, 'longitude' => 36.3,
        ];
    }

    public function test_catalog_fallback_and_search_preserve_original_arabic_fields(): void
    {
        [, , , $book] = $this->fixture();
        $this->assertSame('كتاب اختبار', $book->fresh()->title);
        $this->withHeader('Accept-Language', 'en')->getJson("/api/v1/books/{$book->id}")
            ->assertOk()->assertJsonPath('data.title', 'Test book')
            ->assertJsonPath('data.author.name', 'Author')
            ->assertJsonPath('data.category.name', 'اختبار');
        $this->getJson('/api/v1/search?q=Test%20book')->assertOk()->assertJsonPath('data.books.0.id', $book->id);
        $book->update(['title_en' => null, 'description_en' => null]);
        $this->getJson("/api/v1/books/{$book->id}")->assertOk()->assertJsonPath('data.title', 'كتاب اختبار');
        $this->withHeader('Accept-Language', 'ar')->getJson("/api/v1/books/{$book->id}")
            ->assertOk()->assertJsonPath('data.author.name', 'المؤلف');
    }

    public function test_order_notifications_use_real_transition_and_cancel_is_authorized(): void
    {
        [$reader, $other, $admin, $book] = $this->fixture();
        $this->mock(FcmService::class, function ($mock) {
            $mock->shouldReceive('send')->times(3)->withArgs(fn ($token, $title, $body, $data) => $token === 'synthetic-device-token' && filled($title) && filled($body) && isset($data['order_id']))->andReturn(true);
        });
        Sanctum::actingAs($reader);
        $this->postJson('/api/v1/profile/fcm-token', ['fcm_token' => 'synthetic-device-token'])->assertOk();
        $first = $this->postJson('/api/v1/orders', $this->payload($book))->assertCreated()->json('data.id');
        $this->assertSame(1, $reader->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());
        Sanctum::actingAs($other);
        $this->postJson("/api/v1/orders/{$first}/cancel")->assertForbidden();
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($reader);
        $this->postJson("/api/v1/orders/{$first}/cancel")->assertOk()->assertJsonPath('data.status.value', 'cancelled');
        $this->assertSame(12, $book->fresh()->quantity);
        $this->assertSame(2, $reader->notifications()->count());
        $this->assertSame(2, $admin->notifications()->count());
        $this->patchJson("/api/v1/orders/{$first}/status", ['status' => 'cancelled'])->assertOk();
        $this->assertSame(2, $reader->notifications()->count());

        $second = $this->postJson('/api/v1/orders', $this->payload($book))->assertCreated()->json('data.id');
        $this->assertSame(3, $reader->notifications()->count());
        $this->assertSame(3, $admin->notifications()->count());
        $this->getJson('/api/v1/notifications/unread-count')->assertOk()->assertJsonPath('data.count', 3);
        $foreign = $admin->notifications()->first()->id;
        $this->patchJson("/api/v1/notifications/{$foreign}/read")->assertNotFound();
        $own = $reader->notifications()->first()->id;
        $this->patchJson("/api/v1/notifications/{$own}/read")->assertOk();
        $this->patchJson('/api/v1/notifications/read-all')->assertOk();
        $this->getJson('/api/v1/notifications/unread-count')->assertOk()->assertJsonPath('data.count', 0);

        // Further assertions do not send real push messages.
        $reader->update(['fcm_token' => null]);
        $this->withoutVite()->actingAs($admin, 'web');
        $this->get('/admin/notifications')->assertOk();
        $this->getJson('/admin/notifications/poll')->assertOk()->assertJsonPath('data.unread_count', 3);
        $this->patch("/admin/orders/{$second}", ['status' => 'sent'])->assertSessionHas('success');
        $this->assertSame(4, $reader->notifications()->count());
        $this->patch("/admin/orders/{$second}", ['status' => 'sent'])->assertSessionHas('success');
        $this->assertSame(4, $reader->notifications()->count());
        $this->assertSame(10, $book->fresh()->quantity);
        Sanctum::actingAs($reader);
        $this->postJson("/api/v1/orders/{$second}/cancel")->assertForbidden();
    }

    public function test_rollback_does_not_send_status_notification_or_deduct_stock(): void
    {
        [$reader, , $admin, $book] = $this->fixture();
        $order = app(OrderService::class)->place($reader, $this->payload($book));
        $before = $reader->notifications()->count();
        DB::unprepared("CREATE TRIGGER test_notification_rollback BEFORE UPDATE OF payment_status ON orders WHEN NEW.payment_status = 'paid' BEGIN SELECT RAISE(ABORT, 'simulated failure'); END;");
        $this->actingAs($admin)->patch("/admin/orders/{$order->id}", ['status' => 'sent', 'payment_status' => 'paid'])->assertSessionHas('error');
        $this->assertSame($before, $reader->notifications()->count());
        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
        $this->assertSame(12, $book->fresh()->quantity);
    }

    public function test_reports_distinguish_shipping_returns_and_payment_dates_and_csv(): void
    {
        [$reader, , $admin, $book] = $this->fixture();
        $service = app(OrderService::class);
        $this->travelTo(now()->parse('2026-12-20 12:00:00'));
        $sent = $service->place($reader, $this->payload($book));
        $received = $service->place($reader, $this->payload($book, 3));
        $preparing = $service->place($reader, $this->payload($book));
        $cancelled = $service->place($reader, $this->payload($book));
        $service->changeStatus($sent, OrderStatus::Sent, $admin);
        $received = $service->changeStatus($received, OrderStatus::Sent, $admin);
        $service->changeStatus($received, OrderStatus::Received, $reader);
        $service->changeStatus($cancelled, OrderStatus::Cancelled, $reader);
        $this->travelTo(now()->parse('2026-12-22 12:00:00'));
        $service->changePaymentStatus($sent, PaymentStatus::Paid, $admin);

        $report = app(AdminReportService::class);
        $day20 = $report->build(now()->parse('2026-12-20')->startOfDay(), now()->parse('2026-12-20')->endOfDay());
        $this->assertSame(4, $day20['total_orders']);
        $this->assertSame(5, $day20['total_books']);
        $this->assertSame(3, $day20['unreturned_books']);
        $this->assertSame(0.0, $day20['paid_revenue']);
        $day22 = $report->build(now()->startOfDay(), now()->endOfDay());
        $this->assertSame(0, $day22['total_orders']);
        $this->assertSame(2000.0, $day22['paid_revenue']);
        $this->assertNotNull($sent->fresh()->paid_at);

        $this->withoutVite()->actingAs($admin);
        $this->get('/admin/reports?to=2026-12-20&export=1')->assertOk()->assertSee('حتى 2026-12-20');
        $csv = $this->get('/admin/reports/export?from=2026-12-22&to=2026-12-22')->assertOk()->assertDownload();
        $this->assertStringContainsString('"Payments in selected period",2000.00', $csv->streamedContent());
    }

    public function test_translation_is_optional_and_failure_preserves_catalog(): void
    {
        [, , , $book] = $this->fixture();
        $book->update(['title_en' => null, 'description_en' => 'Manual description']);
        $available = false;
        Http::fake(function () use (&$available) {
            return $available
                ? Http::response(['data' => ['translations' => [['translatedText' => 'English title']]]])
                : Http::response(['error' => 'unavailable'], 503);
        });
        $this->artisan('catalog:translate-missing')->assertSuccessful();
        Http::assertNothingSent();
        config(['services.translation.key' => 'synthetic-key']);
        $this->artisan('catalog:translate-missing')->assertSuccessful();
        $this->assertNull($book->fresh()->title_en);
        $this->assertSame('Manual description', $book->fresh()->description_en);
        $available = true;
        $this->artisan('catalog:translate-missing', ['--limit' => 200])->assertSuccessful();
        $this->assertSame('English title', $book->fresh()->title_en);
        $this->assertSame('Manual description', $book->fresh()->description_en);
    }

    public function test_return_reminder_does_not_duplicate_or_include_unreceived_orders(): void
    {
        [$reader, , $admin, $book] = $this->fixture();
        $service = app(OrderService::class);
        $received = $service->place($reader, $this->payload($book));
        $service->place($reader, $this->payload($book));
        $received = $service->changeStatus($received, OrderStatus::Sent, $admin);
        $service->changeStatus($received, OrderStatus::Received, $reader);
        $before = $reader->notifications()->count();
        $this->artisan('books:send-return-reminders')->assertSuccessful();
        $this->assertSame($before + 1, $reader->notifications()->count());
        $this->artisan('books:send-return-reminders')->assertSuccessful();
        $this->assertSame($before + 1, $reader->notifications()->count());
    }
}
