<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\EmailOtpChallenge;
use App\Models\User;
use App\Services\EmailOtpService;
use App\Support\ApiResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Throwable;

class EmailAuthController extends Controller
{
    public function __construct(private readonly EmailOtpService $otp) {}

    public function forgot(Request $request): JsonResponse
    {
        $this->normalize($request);
        $data = $request->validate(['email' => $this->emailRules()]);

        // Evaluate availability before looking up accounts, including unknown/unverified ones.
        if (! $this->otp->available()) {
            return $this->unavailable();
        }

        // Equalize ordinary DB/queue processing times to reduce timing-based account discovery.
        (new Timebox)->call(function () use ($data): void {
            if ($this->otp->allowRequest(EmailOtpChallenge::RESET, $data['email'])) {
                try {
                    DB::transaction(function () use ($data): void {
                        $user = User::query()->where('email', $data['email'])
                            ->where('role', UserRole::Customer->value)
                            ->whereNotNull('email_verified_at')
                            ->lockForUpdate()
                            ->first();

                        if ($user !== null) {
                            $this->otp->issue($user, $data['email'], EmailOtpChallenge::RESET);
                        }
                    }, 3);
                } catch (Throwable $exception) {
                    // A private queue failure must not reveal account existence or log
                    // a message/payload that could contain OTP or email information.
                    Log::warning('Email OTP enqueue failed.', ['exception_type' => $exception::class]);
                }
            }
        }, 200_000);

        // Also identical for throttled addresses.
        return ApiResponse::ok(message: __('email_otp.forgot_accepted'), status: 202);
    }

    public function reset(Request $request): JsonResponse
    {
        $this->normalize($request);
        $data = $request->validate([
            'email' => $this->emailRules(),
            'code' => $this->codeRules(),
            'password' => ['required', 'string', 'min:8', 'max:16', 'confirmed'],
        ]);

        $reset = (new Timebox)->call(function () use ($data): bool {
            return DB::transaction(function () use ($data): bool {
                $user = User::query()->where('email', $data['email'])
                    ->where('role', UserRole::Customer->value)
                    ->whereNotNull('email_verified_at')
                    ->lockForUpdate()
                    ->first();

                if ($user === null || ! $this->otp->consume($user, $data['email'], EmailOtpChallenge::RESET, $data['code'])) {
                    return false;
                }

                $user->forceFill([
                    'password' => $data['password'],
                    'remember_token' => Str::random(60),
                    'fcm_token' => null,
                ])->save();
                // Password changes invalidate all pending codes and signed-in device tokens.
                EmailOtpChallenge::where('user_id', $user->id)->delete();
                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();

                return true;
            }, 3);
        }, 200_000);

        return $reset
            ? ApiResponse::ok(message: __('email_otp.password_reset'))
            : $this->invalidCode();
    }

    public function request(Request $request): JsonResponse
    {
        $this->normalize($request);
        $data = $request->validate([
            'email' => $this->emailRules(),
            'password' => ['required', 'string', 'max:72'],
        ]);

        if ($request->user()->role !== UserRole::Customer) {
            return ApiResponse::error(__('This action is unauthorized.'), 403, 'forbidden');
        }

        if (! $this->otp->available()) {
            return $this->unavailable();
        }

        $id = $request->user()->id;
        if (! $this->otp->allowRequest(EmailOtpChallenge::VERIFY, $data['email'], $id)) {
            return ApiResponse::error(__('Too Many Attempts.'), 429, 'too_many_requests');
        }

        try {
            $result = DB::transaction(function () use ($id, $data): string {
                $user = User::query()->lockForUpdate()->find($id);
                if ($user === null || $user->role !== UserRole::Customer || ! Hash::check($data['password'], $user->password)) {
                    return 'incorrect_password';
                }

                if (User::where('email', $data['email'])->whereKeyNot($id)->exists()) {
                    return 'email_in_use';
                }

                // Do not replace or unverify the current email until the new one is confirmed.
                $this->otp->issue($user, $data['email'], EmailOtpChallenge::VERIFY);

                return 'accepted';
            }, 3);
        } catch (Throwable $exception) {
            Log::warning('Email OTP enqueue failed.', ['exception_type' => $exception::class]);

            return $this->unavailable();
        }

        return match ($result) {
            'incorrect_password' => ApiResponse::error(__('email_otp.incorrect_password'), 422, 'invalid_credentials'),
            'email_in_use' => $this->emailInUse(),
            default => ApiResponse::ok(message: __('email_otp.request_accepted'), status: 202),
        };
    }

    public function confirm(Request $request): JsonResponse
    {
        $this->normalize($request);
        $data = $request->validate([
            'email' => $this->emailRules(),
            'code' => $this->codeRules(),
        ]);

        if ($request->user()->role !== UserRole::Customer) {
            return ApiResponse::error(__('This action is unauthorized.'), 403, 'forbidden');
        }

        $id = $request->user()->id;
        try {
            $result = DB::transaction(function () use ($id, $data): User|string|null {
                $user = User::query()->lockForUpdate()->find($id);
                if ($user === null || $user->role !== UserRole::Customer
                    || ! $this->otp->consume($user, $data['email'], EmailOtpChallenge::VERIFY, $data['code'])) {
                    return null;
                }

                if (User::where('email', $data['email'])->whereKeyNot($id)->exists()) {
                    return 'email_in_use';
                }

                $user->forceFill(['email' => $data['email'], 'email_verified_at' => now()])->save();
                // Old-address recovery codes can no longer be used after an email change.
                EmailOtpChallenge::where('user_id', $id)->where('purpose', EmailOtpChallenge::RESET)->delete();

                return $user;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return $this->emailInUse();
        }

        return match (true) {
            $result === null => $this->invalidCode(),
            $result === 'email_in_use' => $this->emailInUse(),
            default => ApiResponse::ok((new UserResource($result))->resolve($request)),
        };
    }

    private function normalize(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => User::normalizeEmail($request->input('email'))]);
        }
    }

    private function emailRules(): array
    {
        return ['required', 'string', 'email:rfc', 'max:254'];
    }

    private function codeRules(): array
    {
        return ['required', 'string', 'regex:/^[0-9]{6}$/D'];
    }

    private function unavailable(): JsonResponse
    {
        return ApiResponse::error(__('email_otp.unavailable'), 503, 'email_unavailable');
    }

    private function invalidCode(): JsonResponse
    {
        return ApiResponse::error(__('email_otp.invalid_code'), 422, 'invalid_code');
    }

    private function emailInUse(): JsonResponse
    {
        return ApiResponse::error(__('email_otp.email_in_use'), 422, 'validation_failed', ['email' => [__('email_otp.email_in_use')]]);
    }
}
