<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AdminReportService
{
    public function resolveRange(?string $from, ?string $to, ?string $period): array
    {
        $period = $period ?? 'all';

        return match (true) {
            filled($from) || filled($to) => [
                filled($from) ? now()->parse($from)->startOfDay() : null,
                filled($to) ? now()->parse($to)->endOfDay() : now()->endOfDay(),
            ],
            $period === 'day' => [now()->startOfDay(), now()->endOfDay()],
            $period === 'week' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            $period === 'month' => [now()->startOfMonth()->startOfDay(), now()->endOfDay()],
            default => [null, null],
        };
    }

    public function build(?CarbonInterface $start, ?CarbonInterface $end, ?string $period = 'all'): array
    {
        $ordersQuery = $this->applyDateRange(Order::query(), $start, $end);

        $totalOrders = (clone $ordersQuery)->count();

        $paidRevenue = (float) $this->applyDateRange(Order::query(), $start, $end, 'paid_at')
            ->where('payment_status', PaymentStatus::Paid->value)
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->sum('total_price');

        $statusCounts = (clone $ordersQuery)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = collect(OrderStatus::cases())->map(fn (OrderStatus $status) => [
            'value' => $status->value,
            'label' => $status->label(),
            'count' => (int) ($statusCounts[$status->value] ?? 0),
        ]);

        $itemsQuery = OrderItem::query()->whereHas('order', function (Builder $q) use ($start, $end) {
            $q->whereIn('status', [OrderStatus::Sent->value, OrderStatus::Received->value]);
            $this->applyDateRange($q, $start, $end);
        });

        $totalBooks = (int) (clone $itemsQuery)->sum('quantity');
        $unreturnedBooks = (int) (clone $itemsQuery)->activeBorrows()->sum('quantity');
        $rentalBooks = (int) (clone $itemsQuery)->where('transaction_type', 'rent')->sum('quantity');
        $saleBooks = (int) (clone $itemsQuery)->where('transaction_type', 'sale')->sum('quantity');

        // Paid item values are allocated by the immutable order-line type,
        // independent of a later catalog edit or a mixed order's total.
        $paidItemsQuery = OrderItem::query()->whereHas('order', function (Builder $q) use ($start, $end) {
            $q->where('payment_status', PaymentStatus::Paid->value)
                ->where('status', '!=', OrderStatus::Cancelled->value);
            $this->applyDateRange($q, $start, $end, 'paid_at');
        });
        $paidRentRevenue = (float) (clone $paidItemsQuery)->where('transaction_type', 'rent')->sum(DB::raw('unit_price * quantity'));
        $paidSaleRevenue = (float) (clone $paidItemsQuery)->where('transaction_type', 'sale')->sum(DB::raw('unit_price * quantity'));

        $topBooks = (clone $itemsQuery)
            ->select('book_id', DB::raw('SUM(quantity) as total'))
            ->selectRaw('SUM(CASE WHEN transaction_type = ? THEN quantity ELSE 0 END) as rented, SUM(CASE WHEN transaction_type = ? THEN quantity ELSE 0 END) as sold', ['rent', 'sale'])
            ->groupBy('book_id')
            ->orderByDesc('total')
            ->with('book.author')
            ->limit(10)
            ->get();

        $monthly = collect(range(5, 0))->map(function (int $offset) {
            $monthStart = now()->startOfMonth()->subMonths($offset);
            $monthEnd = $monthStart->copy()->endOfMonth();

            $query = OrderItem::query()
                ->whereHas('order', fn (Builder $q) => $q
                    ->whereIn('status', [OrderStatus::Sent->value, OrderStatus::Received->value])
                    ->whereBetween('created_at', [$monthStart, $monthEnd]));
            $rented = (int) (clone $query)->where('transaction_type', 'rent')->sum('quantity');
            $sold = (int) (clone $query)->where('transaction_type', 'sale')->sum('quantity');

            return [
                'label' => $monthStart->format('m/Y'),
                'count' => $rented + $sold,
                'rent_count' => $rented,
                'sale_count' => $sold,
            ];
        });

        $paidValue = PaymentStatus::Paid->value;

        $peakDays = (clone $ordersQuery)
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->selectRaw(
                'DATE(created_at) as report_date, COUNT(*) as orders_count, SUM(CASE WHEN payment_status = ? THEN total_price ELSE 0 END) as paid_total',
                [$paidValue]
            )
            ->groupByRaw('DATE(created_at)')
            ->orderByDesc('orders_count')
            ->limit(5)
            ->get();

        return [
            'period' => $period,
            'total_orders' => $totalOrders,
            'total_books' => $totalBooks,
            'paid_revenue' => $paidRevenue,
            'rental_books' => $rentalBooks,
            'sale_books' => $saleBooks,
            'paid_rent_revenue' => $paidRentRevenue,
            'paid_sale_revenue' => $paidSaleRevenue,
            'unreturned_books' => $unreturnedBooks,
            'stats' => $stats,
            'monthly' => $monthly,
            'top_books' => $topBooks,
            'peak_days' => $peakDays,
        ];
    }

    private function applyDateRange(Builder $query, ?CarbonInterface $start, ?CarbonInterface $end, string $column = 'created_at'): Builder
    {
        if ($start !== null && $end !== null) {
            return $query->whereBetween($column, [$start, $end]);
        }

        if ($start !== null) {
            return $query->where($column, '>=', $start);
        }

        if ($end !== null) {
            return $query->where($column, '<=', $end);
        }

        return $query;
    }
}
