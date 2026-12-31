<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    private string $locale = 'ar';

    /** @var array<int, int> */
    private array $favoriteIds = [];

    public function withContext(string $locale = 'ar', array $favoriteIds = []): static
    {
        $this->locale = $locale;
        $this->favoriteIds = $favoriteIds;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->locale === 'en' ? ($this->title_en ?: $this->title) : $this->title,
            'description' => $this->locale === 'en' ? ($this->description_en ?: $this->description) : $this->description,
            'price' => (float) $this->price,
            'transaction_type' => $this->transaction_type,
            'quantity' => (int) $this->quantity,
            'is_available' => $this->quantity > 0,
            'cover_url' => $this->cover_path ? asset('storage/'.$this->cover_path) : null,
            'is_favorite' => in_array($this->id, $this->favoriteIds, true),
            'author' => $this->author ? [
                'id' => $this->author->id,
                'name' => $this->locale === 'en'
                    ? ($this->author->name_en ?: $this->author->name)
                    : $this->author->name,
            ] : null,
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->locale === 'en'
                    ? ($this->category->name_en ?: $this->category->name_ar)
                    : $this->category->name_ar,
            ] : null,
        ];
    }
}
