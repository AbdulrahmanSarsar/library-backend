<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Author extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'name_ar', 'name_en', 'bio', 'bio_ar', 'bio_en'];

    protected function nameAr(): Attribute
    {
        return Attribute::make(get: fn () => $this->attributes['name'] ?? null, set: fn ($value) => ['name' => $value]);
    }

    protected function bioAr(): Attribute
    {
        return Attribute::make(get: fn () => $this->attributes['bio'] ?? null, set: fn ($value) => ['bio' => $value]);
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function scopeSearch(Builder $q, string $term): Builder
    {
        return $q->where(fn (Builder $query) => $query->where('name', 'like', "%{$term}%")->orWhere('name_en', 'like', "%{$term}%"));
    }
}
