<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

class EmailOtpChallenge extends Model
{
    use Prunable;

    public const VERIFY = 'verify_email';

    public const RESET = 'reset_password';

    protected $fillable = [
        'user_id',
        'purpose',
        'email',
        'nonce',
        'code_hash',
        'password_fingerprint',
        'attempts',
        'expires_at',
    ];

    protected $hidden = ['code_hash', 'password_fingerprint', 'nonce'];

    public function prunable(): Builder
    {
        return static::where('expires_at', '<=', now());
    }

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime', 'attempts' => 'integer'];
    }
}
