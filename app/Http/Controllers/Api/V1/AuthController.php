<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        try {
            $user = User::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'password' => $data['password'],
                'locale' => $data['locale'] ?? app()->getLocale(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // A concurrent registration may claim the same phone/email after validation.
            return ApiResponse::error(__('The given data was invalid.'), 422, 'validation_failed', [
                'email' => [__('email_otp.registration_conflict')],
            ]);
        }

        // Registration remains usable when SMTP delivery is unavailable. Verification is
        // explicitly initiated from profile/email/request using the customer's password.

        return $this->authenticated($request, $user, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        return DB::transaction(function () use ($request, $data): JsonResponse {
            $user = User::where('phone', $data['phone'])
                ->where('role', UserRole::Customer->value)
                ->lockForUpdate()
                ->first();

            if ($user === null || Hash::check($data['password'], $user->password) === false) {
                return ApiResponse::error(__('Invalid phone or password.'), 401, 'invalid_credentials');
            }

            return $this->authenticated($request, $user);
        });
    }

    public function logout(Request $request): JsonResponse
    {
        DB::transaction(function () use ($request) {
            $request->user()->update(['fcm_token' => null]);
            $request->user()->currentAccessToken()->delete();
        });

        return ApiResponse::ok();
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::ok((new UserResource($request->user()))->resolve($request));
    }

    private function authenticated(Request $request, User $user, int $status = 200): JsonResponse
    {
        return ApiResponse::ok([
            'user' => (new UserResource($user))->resolve($request),
            'token' => $user->createToken('auth_token')->plainTextToken,
        ], status: $status);
    }
}
