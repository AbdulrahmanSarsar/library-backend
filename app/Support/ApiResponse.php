<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Builds every API response in the envelope defined in docs/api/openapi.yaml:
 * { success, message, data, meta? } and { success:false, message, code?, errors? }.
 */
class ApiResponse
{
    public static function ok(mixed $data = null, string $message = '', int $status = 200): JsonResponse
    {
        $body = ['success' => true, 'message' => $message, 'data' => $data];

        $paginator = $data instanceof ResourceCollection ? $data->resource : $data;
        if ($paginator instanceof LengthAwarePaginator) {
            $body['data'] = $data instanceof ResourceCollection ? $data->collection : $paginator->items();
            $body['meta'] = [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ];
        }

        return response()->json($body, $status);
    }

    public static function created(mixed $data = null, string $message = ''): JsonResponse
    {
        return self::ok($data, $message, 201);
    }

    /**
     * @param  array<string, array<int, string>>|null  $errors
     */
    public static function error(string $message, int $status, ?string $code = null, ?array $errors = null): JsonResponse
    {
        return response()->json(array_filter([
            'success' => false,
            'message' => $message,
            'code' => $code,
            'errors' => $errors,
        ], fn ($v) => $v !== null), $status);
    }
}
