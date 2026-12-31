<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\BabelShipment;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Services\BabelClient;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BabelShipmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        config([
            'services.babel.enabled' => true,
            'services.babel.username' => 'library-test-account',
            'services.babel.password' => 'test-password',
            'services.firebase.credentials' => null,
        ]);
    }

    private function fixture(): array
    {
        $admin = User::create(['name' => 'Admin', 'phone' => '+963990221101', 'password' => 'test-password']);
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $reader = User::create(['name' => 'Recipient Test', 'phone' => '+963990221102', 'password' => 'test-password']);
        $category = Category::create(['name_ar' => 'تصنيف شحن اختبار', 'name_en' => 'Shipping test category', 'slug' => 'shipping-test']);
        $author = Author::create(['name' => 'Test author']);
        $book = Book::create([
            'title' => 'Sensitive book title not for carrier',
            'description' => 'Test book',
            'category_id' => $category->id,
            'author_id' => $author->id,
            'price' => 1250,
            'quantity' => 5,
            'transaction_type' => 'rent',
        ]);
        $order = app(OrderService::class)->place($reader, [
            'items' => [['book_id' => $book->id, 'quantity' => 2, 'return_date' => today()->addDays(3)->toDateString()]],
            'payment_method' => 'cash_on_delivery',
            'address_text' => 'Test destination',
            'latitude' => 33.5,
            'longitude' => 36.3,
            'notes' => 'Sensitive internal note not for carrier',
        ]);

        return [$admin, $reader, $order, $book];
    }

    private function confirmation(array $overrides = []): array
    {
        return array_replace([
            'weight_kg' => 2,
            'pickup_type' => 'hub',
            'cod_amount' => '2500.00',
            'syp_denomination' => 'old',
            'confirm_receiver' => '1',
            'confirm_library_pays' => '1',
            'confirm_no_existing_shipment' => '1',
        ], $overrides);
    }

    public function test_disabled_service_and_non_admin_do_not_make_a_shipment(): void
    {
        [$admin, $reader, $order] = $this->fixture();
        Http::fake();
        $url = route('admin.orders.babel.store', $order);
        $this->post($url, $this->confirmation())->assertRedirect(route('admin.login'));
        $this->actingAs($reader)->post($url, $this->confirmation())->assertForbidden();
        config(['services.babel.enabled' => false]);
        $this->actingAs($admin)->post($url, $this->confirmation())->assertSessionHasErrors('babel');
        Http::assertNothingSent();
        $this->assertDatabaseCount('babel_shipments', 0);
    }

    public function test_registers_verified_wire_contract_without_changing_order_or_stock(): void
    {
        [$admin, , $order, $book] = $this->fixture();
        Http::fake([BabelClient::BASE_URL.'/createShipment' => Http::response(['status' => 'success', 'awb' => 'TEST-AWB-001'])]);
        $url = route('admin.orders.babel.store', $order);
        $this->actingAs($admin)->post($url, $this->confirmation())->assertSessionHas('success');
        $shipment = BabelShipment::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame(BabelShipment::REGISTERED, $shipment->state);
        $this->assertSame('TEST-AWB-001', $shipment->awb);
        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
        $this->assertSame(5, $book->fresh()->quantity);
        $this->assertSame('2500.00', $shipment->cod_amount);
        $this->assertFalse($shipment->is_new_syp);
        Http::assertSent(function (Request $request) use ($shipment): bool {
            $payload = $request->data();
            $body = $payload['shipment'];
            $this->assertSame(BabelClient::BASE_URL.'/createShipment', $request->url());
            $this->assertSame('POST', $request->method());
            $this->assertTrue($request->hasHeader('Authorization', 'Basic '.base64_encode('library-test-account:test-password')));
            $this->assertEquals([
                'receiver' => [
                    'name' => 'Recipient Test',
                    'phone' => ['country' => '963', 'phone' => '990221102'],
                    'address' => 'Test destination',
                    'neighbourhood' => ['coordinates' => ['lat' => 33.5, 'lng' => 36.3]],
                ],
                'type' => 'box',
                'parts' => [['weight' => 2]],
                'contents' => 'كتب مكتبة',
                'reference' => $shipment->reference,
                'deliveryType' => 'address',
                'pickupType' => 'hub',
                'cod' => ['amount' => 2500, 'currency' => 'SYP', 'isNewSYP' => false],
                'payer' => 'reseller',
            ], $body);

            return true;
        });
        $this->post($url, $this->confirmation())->assertSessionHasErrors('babel');
        Http::assertSentCount(1);
        $this->assertDatabaseCount('babel_shipments', 1);
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('TEST-AWB-001');
        $this->assertNotNull($shipment->submitted_by);
    }

    public function test_rejects_cod_changed_or_unspecified_and_missing_consent_before_http(): void
    {
        [$admin, , $order, $book] = $this->fixture();
        Http::fake();
        $url = route('admin.orders.babel.store', $order);
        $this->actingAs($admin)->post($url, $this->confirmation(['cod_amount' => '1.00']))->assertSessionHasErrors('babel');
        $this->post($url, $this->confirmation(['syp_denomination' => null]))->assertSessionHasErrors('babel');
        $this->post($url, $this->confirmation(['confirm_library_pays' => null]))->assertSessionHasErrors('confirm_library_pays');
        $book->update(['quantity' => 1]);
        $this->post($url, $this->confirmation())->assertSessionHasErrors('babel');
        Http::assertNothingSent();
        $this->assertDatabaseCount('babel_shipments', 0);
    }

    public function test_paid_orders_charge_zero_and_never_collect_the_existing_total_again(): void
    {
        [$admin, , $order] = $this->fixture();
        app(OrderService::class)->changePaymentStatus($order, PaymentStatus::Paid, $admin);
        Http::fake([BabelClient::BASE_URL.'/createShipment' => Http::response(['status' => 'success', 'awb' => 'PAID-1'])]);
        $this->actingAs($admin)->post(route('admin.orders.babel.store', $order), $this->confirmation([
            'cod_amount' => '0.00', 'syp_denomination' => null,
        ]))->assertSessionHas('success');
        Http::assertSent(fn (Request $r) => $r->data()['shipment']['cod'] == ['amount' => 0, 'currency' => 'SYP', 'isNewSYP' => true]);
        $this->assertSame('0.00', BabelShipment::firstOrFail()->cod_amount);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_ambiguous_success_blocks_all_automatic_or_manual_retries(): void
    {
        [$admin, , $order] = $this->fixture();
        Http::fake([BabelClient::BASE_URL.'/createShipment' => Http::response(['status' => 'success'])]);
        $url = route('admin.orders.babel.store', $order);
        $this->actingAs($admin)->post($url, $this->confirmation())->assertSessionHasErrors('babel');
        $shipment = BabelShipment::firstOrFail();
        $this->assertSame(BabelShipment::UNCERTAIN, $shipment->state);
        $this->assertNull($shipment->awb);
        $this->post($url, $this->confirmation())->assertSessionHasErrors('babel');
        Http::assertSentCount(1);
        $this->assertDatabaseCount('babel_shipments', 1);
    }

    public function test_transport_failure_keeps_reference_and_rejects_repeat_post(): void
    {
        [$admin, , $order] = $this->fixture();
        $attempts = 0;
        Http::fake([BabelClient::BASE_URL.'/createShipment' => function () use (&$attempts) {
            $attempts++;

            return Http::failedConnection();
        }]);
        $url = route('admin.orders.babel.store', $order);
        $this->actingAs($admin)->post($url, $this->confirmation())->assertSessionHasErrors('babel');
        $shipment = BabelShipment::firstOrFail();
        $this->assertSame(BabelShipment::UNCERTAIN, $shipment->state);
        $this->assertStringStartsWith('LIB-', $shipment->reference);
        $this->post($url, $this->confirmation())->assertSessionHasErrors('babel');
        $this->assertSame(1, $attempts);
    }

    public function test_rejected_response_never_stores_raw_private_data(): void
    {
        [$admin, , $order] = $this->fixture();
        Http::fake([BabelClient::BASE_URL.'/createShipment' => Http::response([
            'status' => 'error', 'errorMessage' => 'Sensitive provider details not for logs',
        ], 400)]);
        $this->actingAs($admin)->post(route('admin.orders.babel.store', $order), $this->confirmation())->assertSessionHasErrors('babel');
        $shipment = BabelShipment::firstOrFail();
        $this->assertSame(BabelShipment::REJECTED, $shipment->state);
        $this->assertSame(400, $shipment->http_status);
        $this->assertStringNotContainsString('Sensitive provider details', json_encode($shipment->getAttributes()));
        $this->get(route('admin.orders.show', $order))->assertOk()->assertDontSee('Sensitive provider details');
    }

    public function test_tracking_refresh_only_updates_known_carrier_status_without_order_mutation(): void
    {
        [$admin, , $order, $book] = $this->fixture();
        Http::fake([
            BabelClient::BASE_URL.'/createShipment' => Http::response(['status' => 'success', 'awb' => 'TRACK-123']),
            BabelClient::BASE_URL.'/trackShipment' => Http::response([
                'status' => 'success',
                'tracking' => ['shipmentStatus' => ['code' => 'Delivered'], 'updates' => [], 'private' => 'Do not persist'],
            ]),
        ]);
        $this->actingAs($admin)->post(route('admin.orders.babel.store', $order), $this->confirmation())->assertSessionHas('success');
        $this->post(route('admin.orders.babel.track', $order))->assertSessionHas('success');
        $shipment = BabelShipment::firstOrFail();
        $this->assertSame('Delivered', $shipment->carrier_status);
        $this->assertNotNull($shipment->tracking_checked_at);
        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
        $this->assertSame(5, $book->fresh()->quantity);
        $this->assertStringNotContainsString('Do not persist', json_encode($shipment->getAttributes()));
        Http::assertSent(fn (Request $r) => $r->url() === BabelClient::BASE_URL.'/trackShipment'
            && $r->data() === ['awb' => 'TRACK-123']);
    }
}
