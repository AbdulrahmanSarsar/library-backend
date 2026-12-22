<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function index(Request $request): View
    {
        $orders = Order::query()
            ->with(['user', 'items.book'])
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status'))
            )
            ->when(
                $request->filled('payment_status'),
                fn ($query) => $query->where('payment_status', $request->string('payment_status'))
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'orderStatuses' => OrderStatus::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
        ]);
    }

    public function update(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $newStatus = OrderStatus::from((string) $request->validated('status'));
        $newPaymentStatus = $request->filled('payment_status')
            ? PaymentStatus::from((string) $request->validated('payment_status'))
            : null;

        try {
            DB::transaction(function () use ($order, $newStatus, $newPaymentStatus, $admin): void {
                $order = $this->orderService->changeStatus($order, $newStatus, $admin);

                if ($newPaymentStatus !== null) {
                    $this->orderService->changePaymentStatus($order, $newPaymentStatus, $admin);
                }
            });

            return back()->with('success', 'تم تحديث حالة الطلب بنجاح.');
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }
}
