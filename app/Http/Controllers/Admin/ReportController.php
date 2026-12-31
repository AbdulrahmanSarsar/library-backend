<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function export(Request $request, AdminReportService $reportService): StreamedResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'period' => ['nullable', 'in:day,week,month,all'],
            'format' => ['nullable', 'in:csv'],
        ]);

        $period = $validated['period'] ?? 'all';
        [$start, $end] = $reportService->resolveRange(
            $validated['from'] ?? null,
            $validated['to'] ?? null,
            $period
        );

        $report = $reportService->build($start, $end, $period);
        $fileName = 'library-reports-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($report, $start, $end, $period) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Period', 'From', 'To'], escape: '\\');
            fputcsv($handle, [
                $period,
                $start?->toDateString() ?? 'all',
                $end?->toDateString() ?? 'all',
            ], escape: '\\');

            fputcsv($handle, [], escape: '\\');
            fputcsv($handle, ['Metric', 'Value'], escape: '\\');
            fputcsv($handle, ['Total Orders', $report['total_orders']], escape: '\\');
            fputcsv($handle, ['Total Books', $report['total_books']], escape: '\\');
            fputcsv($handle, ['Rental copies sent or received', $report['rental_books']], escape: '\\');
            fputcsv($handle, ['Sale copies sent or received', $report['sale_books']], escape: '\\');
            fputcsv($handle, ['Paid rental item value', number_format($report['paid_rent_revenue'], 2, '.', '')], escape: '\\');
            fputcsv($handle, ['Paid sale item value', number_format($report['paid_sale_revenue'], 2, '.', '')], escape: '\\');
            fputcsv($handle, ['Payments in selected period', number_format((float) $report['paid_revenue'], 2, '.', '')], escape: '\\');
            fputcsv($handle, ['Unreturned Rental Books', $report['unreturned_books']], escape: '\\');

            fputcsv($handle, [], escape: '\\');
            fputcsv($handle, ['Order Status', 'Count'], escape: '\\');
            foreach ($report['stats'] as $stat) {
                fputcsv($handle, [$stat['label'], $stat['count']], escape: '\\');
            }

            fputcsv($handle, [], escape: '\\');
            fputcsv($handle, ['Top Books', 'Quantity', 'Rental copies', 'Sale copies'], escape: '\\');
            foreach ($report['top_books'] as $row) {
                $title = $row->book?->title ?? ('#'.$row->book_id);
                fputcsv($handle, [preg_match('/^[=+@\-\t\r]/u', $title) ? "'".$title : $title, $row->total, $row->rented, $row->sold], escape: '\\');
            }

            fputcsv($handle, [], escape: '\\');
            fputcsv($handle, ['Peak Date', 'Orders Count', 'Paid value of orders created that day'], escape: '\\');
            foreach ($report['peak_days'] as $day) {
                fputcsv($handle, [
                    $day->report_date,
                    $day->orders_count,
                    number_format((float) $day->paid_total, 2, '.', ''),
                ], escape: '\\');
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
