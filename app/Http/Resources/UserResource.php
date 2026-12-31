<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'email_verified' => $this->email !== null && $this->email_verified_at !== null,
            'locale' => $this->locale,
            'avatar_url' => $this->avatar_path ? asset('storage/'.$this->avatar_path) : null,
            'address' => $this->address_text !== null && $this->latitude !== null && $this->longitude !== null
                ? [
                    'address_text' => $this->address_text,
                    'latitude' => (float) $this->latitude,
                    'longitude' => (float) $this->longitude,
                ]
                : null,
        ];
    }
}
