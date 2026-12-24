<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AccountDeletionController extends Controller
{
    public function api(Request $request): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'string', 'max:72']]);
        $status = $this->delete($request->user()->getKey(), $data['password']);

        return match ($status) {
            200 => ApiResponse::ok(message: __('messages.account_deleted')),
            409 => ApiResponse::error(__('messages.deletion_requires_order_review_api'), 409, 'account_deletion_review_required'),
            403 => ApiResponse::error(__('messages.self_service_deletion_reader_only'), 403, 'forbidden'),
            default => ApiResponse::error(__('messages.incorrect_credentials'), 422, 'invalid_credentials'),
        };
    }

    public function web(LoginRequest $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'max:72'],
            'confirm_deletion' => ['accepted'],
        ]);
        $id = User::query()->where('phone', $data['phone'])
            ->where('role', UserRole::Customer->value)->value('id');
        $status = $id === null ? 422 : $this->delete($id, $data['password']);

        return match ($status) {
            200 => back()->with('account_deleted', true),
            409 => back()->withErrors(['deletion' => __('messages.deletion_requires_order_review')]),
            default => back()->withErrors(['deletion' => __('messages.incorrect_credentials')]),
        };
    }

    private function delete(int $id, string $password): int
    {
        return DB::transaction(function () use ($id, $password): int {
            $user = User::query()->lockForUpdate()->find($id);
            if ($user === null || ! Hash::check($password, $user->password)) {
                return 422;
            }

            if ($user->role !== UserRole::Customer) {
                return 403;
            }

            // Do not auto-delete active loans or historical circulation/payment records.
            if (
                $user->orders()->exists()
                || DB::table('order_status_histories')->where('changed_by', $id)->exists()
                || filled($user->avatar_path)
            ) {
                return 409;
            }

            $user->tokens()->delete();
            $user->notifications()->delete();
            DB::table('sessions')->where('user_id', $id)->delete();
            $user->delete();

            return 200;
        }, 3);
    }
}
