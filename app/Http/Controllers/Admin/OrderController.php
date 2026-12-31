<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidStatusTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $orders = Order::query()->with(['user', 'items.book'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('borrower'), fn ($q) => $q->where('user_id', $request->integer('borrower')))
            ->when($request->boolean('overdue'), fn ($q) => $q->where('status', OrderStatus::Received)->whereHas('items', fn ($items) => $items->where('transaction_type', 'rent')->whereNull('returned_at')->whereDate('return_date', '<', today())))
            ->when($search !== '', fn ($q) => $q->where(fn ($nested) => $nested->where('code', 'like', "%{$search}%")->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))))
            ->orderBy('created_at', $request->input('sort') === 'oldest' ? 'asc' : 'desc')
            ->paginate(15)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'orderStatuses' => OrderStatus::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', ['order' => $order->load(['user', 'items.book.author', 'histories'])]);
    }

    public function update(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $newStatus = OrderStatus::from((string) $request->validated('status'));
        $newPaymentStatus = $request->filled('payment_status')
            ? PaymentStatus::from((string) $request->validated('payment_status'))
            : null;

        if ($newStatus === OrderStatus::Cancelled && $newPaymentStatus === PaymentStatus::Paid) {
            return back()->withInput()->with('error', __('messages.order_cannot_be_cancelled'));
        }

        try {
            DB::transaction(function () use ($order, $newStatus, $newPaymentStatus, $admin): void {
                $order = $this->orderService->changeStatus($order, $newStatus, $admin);
                if ($newPaymentStatus !== null) {
                    $this->orderService->changePaymentStatus($order, $newPaymentStatus, $admin);
                }
            });

            return back()->with('success', __('messages.order_status_updated'));
        } catch (InsufficientStockException|InvalidStatusTransitionException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', __('messages.order_update_failed'));
        }
    }
}
