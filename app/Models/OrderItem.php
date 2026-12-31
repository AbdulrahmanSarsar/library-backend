<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'book_id',
        'quantity',
        'unit_price',
        'transaction_type',
        'return_date',
        'returned_at',
        'last_reminded_at',
    ];

    protected function transactionType(): Attribute
    {
        // Keep the accessor default on unsaved instances without causing
        // pre-feature historical seed migrations to insert a missing column.
        return Attribute::get(fn (?string $value) => $value ?? 'rent');
    }

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'return_date' => 'date',
            'returned_at' => 'datetime',
            'last_reminded_at' => 'date',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }

    public function scopeActiveBorrows(Builder $query): Builder
    {
        return $query->where('transaction_type', 'rent')->whereNotNull('return_date')->whereNull('returned_at')
            ->whereHas('order', fn (Builder $q) => $q->where('status', 'received'));
    }

    public function isRental(): bool
    {
        return $this->transaction_type === 'rent';
    }

    public function daysLeft(): ?int
    {
        if (! $this->isRental() || ! $this->return_date) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->return_date->startOfDay(), false);
    }

    public function subtotal(): float
    {
        return (float) $this->unit_price * $this->quantity;
    }
}
