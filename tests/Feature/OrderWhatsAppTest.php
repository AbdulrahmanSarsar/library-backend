<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Jobs\SendOrderWhatsApp;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Services\FcmService;
use App\Services\OrderService;
use App\Services\YaSendClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class OrderWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private int $providerStatus = 200;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.yasend.enabled' => true,
            'services.yasend.base_url' => 'https://yasend.test',
            'services.yasend.api_key' => 'synthetic-session-key',
        ]);

        Http::preventStrayRequests();
        Http::fake(['https://yasend.test/api/send-message' => fn () => Http::response(['id' => 'synthetic-message', 'status' => 'sent'], $this->providerStatus)]);
    }

    private function fixture(bool $consented = true, string $locale = 'en'): array
    {
        $reader = User::create([
            'name' => 'Synthetic Reader',
            'phone' => '+963991211181',
            'password' => 'password-test',
            'locale' => $locale,
        ]);
        $reader->forceFill([
            'whatsapp_notifications_enabled' => $consented,
            'whatsapp_verified_at' => $consented ? now()->subMinute() : null,
        ])->save();
        $admin = User::create([
            'name' => 'Synthetic Admin',
            'phone' => '+963991211182',
            'password' => 'password-test',
        ]);
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $category = Category::create(['name_ar' => 'اختبار رسائل', 'slug' => 'order-whatsapp-test']);
        $author = Author::create(['name_ar' => 'مؤلف']);
        $book = Book::create([
            'title_ar' => 'كتاب الاختبار',
            'description_ar' => 'وصف',
            'author_id' => $author->id,
            'category_id' => $category->id,
            'quantity' => 12,
            'price' => 1000,
        ]);

        return [$reader, $admin, $book];
    }

    private function payload(Book $book): array
    {
        return [
            'items' => [['book_id' => $book->id, 'quantity' => 2, 'return_date' => today()->addDays(3)->toDateString()]],
            'payment_method' => 'cash_on_delivery',
            'address_text' => 'Synthetic address must never leave the server',
            'latitude' => 33.5,
            'longitude' => 36.3,
        ];
    }

    public function test_order_confirmations_and_real_transitions_are_queued_without_regressing_existing_notifications(): void
    {
        Queue::fake([SendOrderWhatsApp::class]);
        [$reader, $admin, $book] = $this->fixture();
        $reader->forceFill(['fcm_token' => 'synthetic-device-token'])->save();
        $this->mock(FcmService::class, fn ($mock) => $mock->shouldReceive('send')->times(5)->andReturn(true));

        Sanctum::actingAs($reader);
        $orderId = $this->postJson('/api/v1/orders', $this->payload($book))
            ->assertCreated()->assertJsonPath('data.status.value', 'preparing')->json('data.id');
        $this->assertSame(1, $reader->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());

        $service = app(OrderService::class);
        $order = $reader->orders()->findOrFail($orderId);
        $service->changeStatus($order, OrderStatus::Sent, $admin);
        $service->changeStatus($order, OrderStatus::Sent, $admin); // no-op
        $service->changeStatus($order, OrderStatus::Received, $reader);

        $cancelled = $service->place($reader, $this->payload($book));
        $this->postJson("/api/v1/orders/{$cancelled->id}/cancel")
            ->assertOk()->assertJsonPath('data.status.value', 'cancelled');
        $this->assertSame(5, $reader->notifications()->count());

        Queue::assertPushedTimes(SendOrderWhatsApp::class, 5);
        Queue::assertPushed(SendOrderWhatsApp::class, fn ($job) => $job->connection === 'database');
        Http::assertNothingSent();

        $jobs = Queue::pushed(SendOrderWhatsApp::class);
        foreach ($jobs as $job) {
            $job->handle(app(YaSendClient::class));
            $job->handle(app(YaSendClient::class)); // duplicate/uncertain retry is terminal
        }

        Http::assertSentCount(5);
        foreach (['has been confirmed', 'has been sent', 'Receipt of your order', 'has been cancelled'] as $fragment) {
            Http::assertSent(fn (Request $request) => $request->url() === 'https://yasend.test/api/send-message' &&
                $request->hasHeader('X-Api-Key', 'synthetic-session-key') &&
                $request['to'] === '963991211181' &&
                str_contains($request['text'], $fragment) &&
                ! str_contains($request['text'], 'Synthetic Reader') &&
                ! str_contains($request['text'], 'Synthetic address') &&
                ! isset($request['templateKey']));
        }
        $this->assertSame(5, DB::table('order_status_histories')->whereNotNull('whatsapp_attempted_at')->count());
    }

    public function test_historical_orders_are_not_replayed_when_a_reader_opts_in(): void
    {
        Queue::fake([SendOrderWhatsApp::class]);
        [$reader, $admin, $book] = $this->fixture(consented: false, locale: 'ar');
        $service = app(OrderService::class);
        $order = $service->place($reader, $this->payload($book));
        Queue::assertNothingPushed();

        $this->travel(2)->minutes();
        $reader->forceFill(['whatsapp_notifications_enabled' => true, 'whatsapp_verified_at' => now()])->save();
        $service->changeStatus($order, OrderStatus::Sent, $admin);

        Queue::assertPushedTimes(SendOrderWhatsApp::class, 1);
        $job = Queue::pushed(SendOrderWhatsApp::class)->first();
        $job->handle(app(YaSendClient::class));
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => str_contains($request['text'], 'تم إرسال طلبك') &&
            ! str_contains($request['text'], 'تم تأكيد طلبك'));
        $this->assertNull($order->histories()->where('to_value', 'preparing')->firstOrFail()->whatsapp_attempted_at);
    }

    public function test_queued_messages_require_uninterrupted_verified_consent_and_the_same_phone(): void
    {
        Queue::fake([SendOrderWhatsApp::class]);
        [$reader, , $book] = $this->fixture();
        app(OrderService::class)->place($reader, $this->payload($book));
        $job = Queue::pushed(SendOrderWhatsApp::class)->first();
        $originalVerification = $reader->whatsapp_verified_at;

        config(['services.yasend.enabled' => false]);
        $job->handle(app(YaSendClient::class));
        config(['services.yasend.enabled' => true]);

        $reader->forceFill(['role' => UserRole::Admin])->save();
        $job->handle(app(YaSendClient::class));
        $reader->forceFill(['role' => UserRole::Customer])->save();

        $reader->forceFill(['whatsapp_notifications_enabled' => false])->save();
        $job->handle(app(YaSendClient::class));

        $this->travel(2)->minutes();
        $reader->forceFill([
            'whatsapp_notifications_enabled' => true,
            'whatsapp_verified_at' => now(),
        ])->save();
        $job->handle(app(YaSendClient::class)); // old consent generation

        $reader->forceFill(['whatsapp_verified_at' => $originalVerification])->save();
        $reader->forceFill(['phone' => '+963991211183'])->save();
        $job->handle(app(YaSendClient::class)); // different phone
        Http::assertNothingSent();
    }

    public function test_provider_disabled_unverified_and_rolled_back_orders_do_not_enqueue(): void
    {
        Queue::fake([SendOrderWhatsApp::class]);
        [$reader, , $book] = $this->fixture();
        $service = app(OrderService::class);

        config(['services.yasend.enabled' => false]);
        $service->place($reader, $this->payload($book));
        config(['services.yasend.enabled' => true]);
        $reader->forceFill(['whatsapp_verified_at' => null])->save();
        $service->place($reader, $this->payload($book));

        $reader->forceFill(['whatsapp_verified_at' => now()->subMinute()])->save();
        try {
            DB::transaction(function () use ($service, $reader, $book) {
                $service->place($reader, $this->payload($book));

                throw new RuntimeException('simulated rollback');
            });
        } catch (RuntimeException $error) {
            $this->assertSame('simulated rollback', $error->getMessage());
        }

        Queue::assertNothingPushed();
        Http::assertNothingSent();
        $this->assertSame(2, $reader->orders()->count());
    }

    public function test_provider_failure_never_retries_or_changes_a_committed_order(): void
    {
        Queue::fake([SendOrderWhatsApp::class]);
        $this->providerStatus = 503;
        [$reader, , $book] = $this->fixture();
        $order = app(OrderService::class)->place($reader, $this->payload($book));
        $job = Queue::pushed(SendOrderWhatsApp::class)->first();
        $job->handle(app(YaSendClient::class));
        $job->handle(app(YaSendClient::class));

        Http::assertSentCount(1);
        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
        $this->assertSame(1, $reader->notifications()->count());
        $this->assertNotNull($order->histories()->firstOrFail()->whatsapp_attempted_at);
    }

    public function test_database_queue_delivers_only_when_processed_even_if_default_queue_is_sync(): void
    {
        config(['queue.default' => 'sync']);
        [$reader, , $book] = $this->fixture();
        $order = app(OrderService::class)->place($reader, $this->payload($book));
        Http::assertNothingSent();
        $this->assertDatabaseCount('jobs', 1);

        $record = app('queue')->connection('database')->pop();
        $this->assertNotNull($record);
        $record->fire();

        Http::assertSentCount(1);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertNotNull($order->histories()->firstOrFail()->whatsapp_attempted_at);
    }
}
