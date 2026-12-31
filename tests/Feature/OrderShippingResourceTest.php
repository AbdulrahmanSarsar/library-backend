<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\BabelShipment;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderShippingResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_confirmed_tracking_is_returned_to_the_order_owner(): void
    {
        $reader = User::factory()->create(['phone' => '+963991234567']);
        $other = User::factory()->create(['phone' => '+963991234568']);
        $admin = User::factory()->create(['phone' => '+963991234569']);
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $order = Order::create([
            'user_id' => $reader->id,
            'status' => OrderStatus::Preparing,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'total_price' => 5000,
            'address_text' => 'Synthetic address',
            'latitude' => 33.5,
            'longitude' => 36.3,
        ]);
        Sanctum::actingAs($reader);
        $this->getJson('/api/v1/orders/'.$order->id)->assertOk()->assertJsonPath('data.shipping', null);
        $shipment = BabelShipment::create([
            'order_id' => $order->id,
            'submitted_by' => $admin->id,
            'reference' => 'TEST-REFERENCE',
            'state' => BabelShipment::UNCERTAIN,
            'weight_kg' => 1,
            'pickup_type' => 'hub',
            'cod_amount' => 5000,
            'is_new_syp' => true,
        ]);
        $this->getJson('/api/v1/orders/'.$order->id)->assertOk()->assertJsonPath('data.shipping', null);
        $shipment->update(['state' => BabelShipment::REGISTERED, 'awb' => 'TEST-AWB', 'carrier_status' => null]);
        $this->getJson('/api/v1/orders/'.$order->id)->assertOk()->assertJsonPath('data.shipping', [
            'carrier' => 'babel',
            'tracking_number' => 'TEST-AWB',
            'status' => null,
        ])->assertJsonMissingPath('data.shipping.submitted_by')->assertJsonMissingPath('data.shipping.cod_amount');
        $this->getJson('/api/v1/orders')->assertOk()->assertJsonPath('data.0.shipping.tracking_number', 'TEST-AWB');
        Sanctum::actingAs($other);
        $this->getJson('/api/v1/orders/'.$order->id)->assertForbidden();
    }
}
