<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $days = collect(range(6, 0))->map(fn ($offset) => now()->subDays($offset)->startOfDay());
        $activity = $days->map(fn ($day) => ['label' => $day->format('m/d'), 'count' => Order::whereDate('created_at', $day)->count()]);

        return view('admin.dashboard', [
            'preparing' => Order::where('status', OrderStatus::Preparing)->count(),
            'active' => OrderItem::activeBorrows()->sum('quantity'),
            'overdue' => OrderItem::activeBorrows()->whereDate('return_date', '<', today())->sum('quantity'),
            'lowStock' => Book::where('quantity', '<=', 2)->count(),
            'orders' => Order::with('user')->latest()->limit(5)->get(),
            'activity' => $activity,
        ]);
    }

    public function search(Request $request): View
    {
        $search = trim((string) $request->validate(['q' => ['required', 'string', 'max:255']])['q']);
        $books = Book::with('author')->search($search)->limit(8)->get();
        $orders = Order::with('user')->where(fn ($q) => $q->where('code', 'like', "%{$search}%")->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")))->latest()->limit(8)->get();
        $borrowers = User::where('role', UserRole::Customer)->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))->limit(8)->get();

        return view('admin.search', compact('search', 'books', 'orders', 'borrowers'));
    }

    public function borrowers(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $borrowers = User::where('role', UserRole::Customer)
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")))
            ->withCount('orders')->latest()->paginate(15)->withQueryString();

        return view('admin.borrowers', compact('borrowers', 'search'));
    }

    public function reports(Request $request): View
    {
        $period = in_array($request->input('period'), ['day', 'week', 'month'], true) ? $request->input('period') : 'month';
        $start = match ($period) {
            'day' => today(),
            'week' => today()->subDays(6),
            default => today()->subDays(29),
        };
        $orders = Order::where('created_at', '>=', $start);
        $items = OrderItem::whereHas('order', fn ($q) => $q->where('created_at', '>=', $start)->whereIn('status', [OrderStatus::Sent, OrderStatus::Received]));
        $stats = collect(OrderStatus::cases())->map(fn ($status) => ['label' => $status->label(), 'count' => (clone $orders)->where('status', $status)->count()]);
        $monthly = collect(range(5, 0))->map(function ($offset) {
            $month = today()->startOfMonth()->subMonths($offset);
            $count = OrderItem::whereHas('order', fn ($q) => $q->whereBetween('created_at', [$month, $month->copy()->endOfMonth()])->whereIn('status', [OrderStatus::Sent, OrderStatus::Received]))->sum('quantity');

            return ['label' => $month->format('m/Y'), 'count' => $count];
        });
        $top = (clone $items)->selectRaw('book_id, SUM(quantity) as total')->groupBy('book_id')->orderByDesc('total')->with('book.author')->limit(10)->get();
        $total = (clone $orders)->where('payment_status', PaymentStatus::Paid)->sum('total_price');
        $count = $orders->count();
        $quantity = $items->sum('quantity');
        if ($request->boolean('export')) {
            return view('admin.reports-print', compact('period', 'start', 'total', 'count', 'quantity', 'stats', 'top'));
        }

        return view('admin.reports', compact('period', 'start', 'total', 'count', 'quantity', 'stats', 'monthly', 'top'));
    }
}
