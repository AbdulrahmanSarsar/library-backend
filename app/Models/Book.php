<?php

namespace App\Models;

use App\Models\Concerns\AutoTranslates;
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
    use HasFactory, SoftDeletes, AutoTranslates;

    protected array $translatablePairs = [
        'title_ar' => 'title_en',
        'description_ar' => 'description_en',
    ];

    protected $fillable = [
        'category_id',
        'author_id',
        'title_ar',
        'title_en',
        'description_ar',
        'description_en',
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
protected function title(): Attribute
{
    return Attribute::get(
        fn () => app()->getLocale() === 'en' ? $this->title_en : $this->title_ar
    );
}

protected function description(): Attribute
{
    return Attribute::get(
        fn () => app()->getLocale() === 'en' ? $this->description_en : $this->description_ar
    );
}
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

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
            $query->where('title_ar', 'like', "%{$term}%")
                ->orWhere('title_en', 'like', "%{$term}%")
                ->orWhereHas('author', fn (Builder $a) => $a->where('name_ar', 'like', "%{$term}%")
                    ->orWhere('name_en', 'like', "%{$term}%"))
                ->orWhereHas('category', fn (Builder $c) => $c->where('name_ar', 'like', "%{$term}%")
                    ->orWhere('name_en', 'like', "%{$term}%"));
        });
    }

    public function scopeInCategory(Builder $q, int $id): Builder
    {//هون كيو هو حامل الشروط 
    //هون بدنا نرجع الكتب المتاحة هاد شرط يلي بالتصنيف معين 
    //كيو هو شرط مع عدة شروط ممكن نضيفا 
        return $q->where('category_id', $id);//هون فلترة للكتب حسب التصنيف مالنا منسدعينها بولا كونترولر 
    }//وقت اكبس عتصنيف يطلعلي كل الكتب 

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
        return (int) $this->orderItems()->activeBorrows()->sum('quantity');//بتشوف عدد النسخ المستعارة من كل كتاب 
    }
}