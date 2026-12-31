<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>تقرير المكتبة</title>
    @include('admin.partials.assets')
</head>
<body class="p-6">
    <div class="max-w-4xl mx-auto card p-8 space-y-5">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-extrabold">تقرير المكتبة</h1>
            <button type="button" class="btn-primary no-print" onclick="window.print()">طباعة / حفظ PDF</button>
        </div>

        <p>
            الفترة:
            @if($from && $to)
                من {{ $from }} حتى {{ $to }}
            @elseif($to)
                حتى {{ $to }}
            @elseif($from)
                من {{ $from }}
            @else
                جميع الفترات
            @endif
        </p>

        <p>المقبوضات خلال الفترة: {{ number_format($total, 2) }} ل.س</p>
        <p>
            الطلبات: {{ $count }}
            · النسخ: {{ $quantity }}
            · الاستعارات المستلمة غير المرجعة: {{ $unreturned_books ?? 0 }}
        </p>

        <p>نسخ الاستعارة المرسلة أو المستلمة: {{ $rental_books }} · نسخ البيع المرسلة أو المستلمة: {{ $sale_books }}</p>
        <p>قيمة بنود الاستعارة المدفوعة: {{ number_format($paid_rent_revenue, 2) }} ل.س · قيمة بنود البيع المدفوعة: {{ number_format($paid_sale_revenue, 2) }} ل.س</p>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>الحالة</th>
                    <th>عدد الطلبات</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stats as $stat)
                    <tr>
                        <td>{{ $stat['label'] }}</td>
                        <td>{{ $stat['count'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h2 class="font-bold">الأكثر طلباً</h2>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>الكتاب</th>
                    <th>نسخ الاستعارة</th><th>نسخ البيع</th>
                </tr>
            </thead>
            <tbody>
                @forelse($top as $item)
                    <tr>
                        <td>{{ $item->book?->title ?? ('#' . $item->book_id) }}</td>
                        <td>{{ $item->rented }}</td><td>{{ $item->sold }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">لا توجد بيانات</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <a class="btn-secondary no-print" href="{{ route('admin.reports', array_filter(['period' => $period, 'from' => $from ?? null, 'to' => $to ?? null])) }}">رجوع</a>
    </div>
</body>
</html>