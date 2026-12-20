<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // One-time provision of the pre-created testing account on the requested server.
        if (! app()->isProduction()
            || parse_url(config('app.url'), PHP_URL_HOST) !== 'library.almanarsoft.com'
            || now('UTC')->toDateTimeString() > '2026-12-20 19:38:46') {
            return;
        }

        DB::transaction(function (): void {
            $account = User::query()
                ->whereKey(2)
                ->where('phone', '+963900009911')
                ->where('name', 'Library Admin Setup 3d318b08196755aa4f0b93a9')
                ->where('role', UserRole::Customer->value)
                ->whereBetween('created_at', ['2026-12-20 19:06:46', '2026-12-20 19:10:46'])
                ->lockForUpdate()
                ->first();

            if ($account === null) {
                return;
            }

            $account->tokens()->delete();
            $account->forceFill([
                'name' => 'أدمن المكتبة التجريبي',
                'role' => UserRole::Admin,
            ])->save();
        });
    }

    public function down(): void
    {
        // Do not change existing account permissions during a deployment rollback.
    }
};
