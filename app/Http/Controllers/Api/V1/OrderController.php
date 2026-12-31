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
            ->with(['items.book.author', 'items.book.category', 'histories', 'babelShipment'])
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

        return response()->json([
            'success' => true,
            'message' => __('messages.order_placed'),
            'data' => new OrderResource($order->loadMissing('babelShipment')),
        ], 201);
    }

    public function show(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        $order->load(['items.book.author', 'items.book.category', 'histories', 'babelShipment']);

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

        return response()->json([
            'success' => true,
            'message' => __('messages.order_status_updated'),
            'data' => new OrderResource($updated->loadMissing('babelShipment')),
        ]);
    }

    public function cancel(Request $request, Order $order)
    {
        Gate::authorize('cancel', $order);
        $updated = $this->orderService->changeStatus($order, OrderStatus::Cancelled, $request->user());

        return response()->json([
            'success' => true,
            'message' => __('messages.order_cancelled'),
            'data' => new OrderResource($updated->loadMissing('babelShipment')),
        ]);
    }
}
