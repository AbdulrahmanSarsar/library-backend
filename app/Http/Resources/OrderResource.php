<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\BabelShipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $shipment = $this->relationLoaded('babelShipment') ? $this->babelShipment : null;

        return [
            'id' => $this->id,
            'code' => $this->code,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
            ],
            'payment_status' => [
                'value' => $this->payment_status->value,
                'label' => $this->payment_status->label(),
            ],
            'payment_method' => [
                'value' => $this->payment_method->value,
                'label' => __("statuses.payment_method.{$this->payment_method->value}"),
            ],
            'total_price' => (int) $this->total_price,
            'address_text' => $this->address_text,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'notes' => $this->notes,
            'shipping' => $shipment?->state === BabelShipment::REGISTERED && filled($shipment->awb)
                ? ['carrier' => 'babel', 'tracking_number' => $shipment->awb, 'status' => $shipment->carrier_status]
                : null,
            'can_confirm_receipt' => $user ? $this->canConfirmReceiptBy($user) : false,
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'timeline' => $this->whenLoaded('histories', function () {
                return $this->histories->where('field', 'status')->values()->map(function ($history) {
                    $statusEnum = OrderStatus::tryFrom($history->to_value);

                    return [
                        'status' => $history->to_value,
                        'label' => $statusEnum ? $statusEnum->label() : $history->to_value,
                        'at' => $history->created_at?->toIso8601String(),
                    ];
                });
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
