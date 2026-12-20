<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'author_id',
        'title',
        'description',
        'price',
        'quantity',
        'cover_path',
        'isbn',
        'publish_year',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    // public function orderItems(): HasMany
    // {
    //     return $this->hasMany(orderItem::class);
    // }

    public function favoredBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function scopeAvailable(Builder $q): Builder
    {
        return $q->where('quantity', '>', 0);
    }

    public function scopeSearch(Builder $q, string $term): Builder
    {
        return $q->where(function (Builder $query) use ($term) {
            $query->where('title', 'like', "%{$term}%")
                ->orWhereHas('author', fn (Builder $a) => $a->where('name', 'like', "%{$term}%"))
                ->orWhereHas('category', fn (Builder $c) => $c->where('name_ar', 'like', "%{$term}%")
                    ->orWhere('name_en', 'like', "%{$term}%"));
        });
    }

    public function scopeInCategory(Builder $q, int $id): Builder
    {
        return $q->where('category_id', $id);
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->cover_path ? asset('storage/'.$this->cover_path) : null
        );
    }

    public function isAvailable(): bool
    {
        return $this->quantity > 0;
    }

    public function activeBorrowsCount(): int
    {
        return (int) $this->orderItems()->activeBorrows()->sum('quantity');
    }
}
