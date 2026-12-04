<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    /** GET /api/v1/health — used by the deploy pipeline after every release. */
    public function __invoke(): JsonResponse
    {
        DB::select('select 1');

        return ApiResponse::ok([
            'version' => config('app.version'),
            'time' => now()->toIso8601String(),
        ]);
    }
}
