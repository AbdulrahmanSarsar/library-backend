<?php

namespace App\Models;

use App\Models\Concerns\AutoTranslates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory, AutoTranslates;

    protected array $translatablePairs = [
        'name_ar' => 'name_en',
    ];

    protected $fillable = ['name_ar', 'name_en', 'slug', 'icon'];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    protected function name(): Attribute
    {
        return Attribute::get(
            fn () => app()->getLocale() === 'en'
                ? ($this->name_en ?: $this->name_ar)
                : ($this->name_ar ?: $this->name_en)
        );
    }

    public function scopeSearch(Builder $q, string $term): Builder
    {
        return $q->where(function (Builder $query) use ($term) {
            $query->where('name_ar', 'like', "%{$term}%")
                ->orWhere('name_en', 'like', "%{$term}%");
        });
    }

    public function scopeWithBooksCount(Builder $q): Builder
    {
        return $q->withCount('books');
    }
}