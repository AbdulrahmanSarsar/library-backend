<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\PhoneOtpChallenge;
use App\Models\User;
use App\Services\PhoneOtpService;
use App\Services\YaSendClient;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PhoneOtpController extends Controller
{
    public function forgot(Request $request, PhoneOtpService $otp, YaSendClient $client): JsonResponse
    {
        $phone = $this->phone($request);
        if (! $client->otpEnabled()) {
            return $this->unavailable();
        }

        $otp->request($phone, PhoneOtpService::RESET);

        return ApiResponse::ok(message: __('If the number is registered, a verification code will be sent.'), status: 202);
    }

    public function reset(Request $request, PhoneOtpService $otp): JsonResponse
    {
        $phone = $this->phone($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^[0-9]{6}$/D'],
            'password' => ['required', 'string', 'min:8', 'max:16', 'confirmed'],
        ]);

        $ok = $otp->consume($phone, PhoneOtpService::RESET, $data['code'], function (User $user) use ($data) {
            $user->forceFill([
                'password' => Hash::make($data['password']),
                'remember_token' => Str::random(60),
                'fcm_token' => null,
            ])->save();
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            PhoneOtpChallenge::where('user_id', $user->id)->where('purpose', PhoneOtpService::WHATSAPP_CONSENT)->delete();
        });

        return $ok ? ApiResponse::ok() : $this->invalidCode();
    }

    public function requestConsent(Request $request, PhoneOtpService $otp, YaSendClient $client): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Customer, 403);
        if (! $client->otpEnabled()) {
            return $this->unavailable();
        }

        $otp->request($user->phone, PhoneOtpService::WHATSAPP_CONSENT, $user->id);

        return ApiResponse::ok(message: __('If eligible, a verification code will be sent.'), status: 202);
    }

    public function confirmConsent(Request $request, PhoneOtpService $otp): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Customer, 403);
        $data = $request->validate(['code' => ['required', 'string', 'regex:/^[0-9]{6}$/D']]);

        $ok = $otp->consume($user->phone, PhoneOtpService::WHATSAPP_CONSENT, $data['code'], function (User $account) {
            $account->forceFill(['whatsapp_notifications_enabled' => true, 'whatsapp_verified_at' => now()])->save();
        }, $user->id);

        return $ok ? ApiResponse::ok(['whatsapp_notifications_enabled' => true]) : $this->invalidCode();
    }

    public function disableConsent(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Customer, 403);
        $request->validate(['enabled' => ['required', 'boolean']]);
        if ($request->boolean('enabled')) {
            return ApiResponse::error(__('Verification is required to enable WhatsApp order updates.'), 422, 'verification_required');
        }

        DB::transaction(function () use ($user) {
            User::query()->lockForUpdate()->findOrFail($user->id)->forceFill([
                'whatsapp_notifications_enabled' => false,
                'whatsapp_verified_at' => null,
            ])->save();
            PhoneOtpChallenge::where('user_id', $user->id)->where('purpose', PhoneOtpService::WHATSAPP_CONSENT)->delete();
        });

        return ApiResponse::ok(['whatsapp_notifications_enabled' => false]);
    }

    private function phone(Request $request): string
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:30']]);
        $phone = PhoneOtpService::normalizePhone($data['phone']);
        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => [__('messages.phone_regex')]]);
        }

        return $phone;
    }

    private function invalidCode(): JsonResponse
    {
        return ApiResponse::error(__('The verification code is invalid or expired.'), 422, 'invalid_otp');
    }

    private function unavailable(): JsonResponse
    {
        return ApiResponse::error(__('WhatsApp verification is temporarily unavailable. Please contact the library.'), 503, 'whatsapp_unavailable');
    }
}
