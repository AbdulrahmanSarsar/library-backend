<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhoneOtpChallenge extends Model
{
    protected $fillable = [
        'user_id', 'purpose', 'phone', 'nonce', 'code_hash', 'attempts', 'expires_at', 'delivery_attempted_at',
    ];

    protected $hidden = ['nonce', 'code_hash'];

    protected function casts(): array
    {
        return ['attempts' => 'integer', 'expires_at' => 'datetime'];
    }
}
