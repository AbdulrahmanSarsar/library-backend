<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AdminReportService;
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

    public function reports(Request $request, AdminReportService $reportService): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'period' => ['nullable', 'in:day,week,month,all'],
        ]);

        $period = $validated['period'] ?? 'all';
        [$start, $end] = $reportService->resolveRange(
            $validated['from'] ?? null,
            $validated['to'] ?? null,
            $period
        );

        $report = $reportService->build($start, $end, $period);

        $data = [
            'period' => $period,
            'from' => $start?->toDateString(),
            'to' => $end?->toDateString(),
            'start' => $start,
            'total' => $report['paid_revenue'],
            'count' => $report['total_orders'],
            'quantity' => $report['total_books'],
            'rental_books' => $report['rental_books'],
            'sale_books' => $report['sale_books'],
            'paid_rent_revenue' => $report['paid_rent_revenue'],
            'paid_sale_revenue' => $report['paid_sale_revenue'],
            'unreturned_books' => $report['unreturned_books'],
            'stats' => $report['stats'],
            'monthly' => $report['monthly'],
            'top' => $report['top_books'],
            'peak_days' => $report['peak_days'],
        ];

        if ($request->boolean('export')) {
            return view('admin.reports-print', $data);
        }

        return view('admin.reports', $data);
    }
}
