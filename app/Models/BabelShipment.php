<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BabelShipment extends Model
{
    public const SUBMITTING = 'submitting';

    public const REGISTERED = 'registered';

    public const REJECTED = 'rejected';

    public const UNCERTAIN = 'uncertain';

    protected $fillable = [
        'order_id',
        'submitted_by',
        'reference',
        'state',
        'awb',
        'weight_kg',
        'pickup_type',
        'cod_amount',
        'is_new_syp',
        'http_status',
        'carrier_status',
        'tracking_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'cod_amount' => 'decimal:2',
            'is_new_syp' => 'boolean',
            'tracking_checked_at' => 'datetime',
        ];
    }
}
