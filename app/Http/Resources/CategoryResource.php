<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    private string $locale = 'ar';

    public function withLocale(string $locale = 'ar'): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->locale === 'en'
                ? ($this->name_en ?: $this->name_ar)
                : ($this->name_ar ?: $this->name_en),
            'slug' => $this->slug,
            'icon' => $this->icon ?? null,
            'books_count' => $this->books_count,
        ];
    }
}