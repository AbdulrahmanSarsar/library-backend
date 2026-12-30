<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function updateFcmToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fcm_token' => ['present', 'nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            if ($validated['fcm_token'] !== null) {
                User::where('fcm_token', $validated['fcm_token'])->whereKeyNot($request->user()->id)->update(['fcm_token' => null]);
            }
            $request->user()->update(['fcm_token' => $validated['fcm_token']]);
        });

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => null,
        ]);
    }
}
