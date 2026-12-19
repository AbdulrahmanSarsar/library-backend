<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOrderRequest;
use App\Http\Requests\Api\V1\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ]);

        $orders = Order::forUser($request->user())
            ->with(['items.book.author', 'items.book.category', 'histories'])
            ->when(isset($validated['status']), fn ($q) => $q->status($validated['status']))
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => OrderResource::collection($orders->getCollection()),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->place($request->user(), $request->validated());

        $message = app()->getLocale() === 'en'
            ? 'Your order has been received and is being prepared.'
            : 'تم استلام طلبك وهو قيد التحضير';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => new OrderResource($order),
        ], 201);
    }

    public function show(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        $order->load(['items.book.author', 'items.book.category', 'histories']);

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => new OrderResource($order),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        Gate::authorize('updateStatus', $order);

        $to = OrderStatus::from($request->validated('status'));
        $updated = $this->orderService->changeStatus($order, $to, $request->user());

        $message = app()->getLocale() === 'en'
            ? 'Order status updated successfully.'
            : 'تم تحديث حالة الطلب بنجاح';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => new OrderResource($updated),
        ]);
    }
}
