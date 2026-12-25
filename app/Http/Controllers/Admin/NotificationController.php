<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(20);

        return view('admin.notifications.index', compact('notifications'));
    }

    public function poll(Request $request): JsonResponse
    {
        $user = $request->user();
        $locale = app()->getLocale();

        $latest = $user->notifications()
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($notification) use ($locale) {
                $data = $notification->data;

                return [
                    'id' => $notification->id,
                    'type' => $data['type'] ?? 'new_order',
                    'title' => $locale === 'en' ? ($data['title_en'] ?? '') : ($data['title_ar'] ?? ''),
                    'body' => $locale === 'en' ? ($data['body_en'] ?? '') : ($data['body_ar'] ?? ''),
                    'order_id' => $data['order_id'] ?? null,
                    'read_at' => $notification->read_at?->toIso8601String(),
                    'created_at' => $notification->created_at?->toIso8601String(),
                ];
            });

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => [
                'unread_count' => $user->unreadNotifications()->count(),
                'notifications' => $latest,
            ],
        ]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $notification = $request->user()
            ->notifications()
            ->findOrFail($id);

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('notifications.marked_as_read'),
                'data' => null,
            ]);
        }

        return back();
    }
}