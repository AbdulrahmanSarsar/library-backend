<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = $this->data;
        $locale = app()->getLocale();

        return [
            'id' => $this->id,
            'type' => $data['type'] ?? null,
            'title' => $locale === 'en' ? ($data['title_en'] ?? '') : ($data['title_ar'] ?? ''),
            'body' => $locale === 'en' ? ($data['body_en'] ?? '') : ($data['body_ar'] ?? ''),
            'order_id' => $data['order_id'] ?? null,
            'book_id' => $data['book_id'] ?? null,
            'read_at' => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
