@extends('admin.layout')
@section('title','التقارير')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-extrabold">التقارير</h1>
        <p class="muted text-sm">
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
    </div>
    <div class="flex gap-2 flex-wrap items-center">
        <form method="GET" action="{{ route('admin.reports') }}" class="flex gap-2 flex-wrap items-center">
            <input type="hidden" name="period" value="{{ $period }}">
            <input type="date" name="from" value="{{ $from ?? request('from') }}" class="input text-sm py-1.5 px-2.5" aria-label="من تاريخ">
            <input type="date" name="to" value="{{ $to ?? request('to') }}" class="input text-sm py-1.5 px-2.5" aria-label="إلى تاريخ">
            <button type="submit" class="btn-secondary text-sm">تطبيق</button>
        </form>
        @foreach(['all'=>'الكل','month'=>'شهر','week'=>'أسبوع','day'=>'يوم'] as $value=>$label)
            <a class="{{ $period===$value?'btn-primary':'btn-secondary' }}" href="{{ route('admin.reports',['period'=>$value]) }}">{{ $label }}</a>
        @endforeach
        <a class="btn-secondary" target="_blank" href="{{ route('admin.reports',['period'=>$period,'from'=>$from ?? request('from'),'to'=>$to ?? request('to'),'export'=>1]) }}">تقرير للطباعة</a>
        <a class="btn-secondary" href="{{ route('admin.reports.export',['period'=>$period,'from'=>$from ?? request('from'),'to'=>$to ?? request('to'),'format'=>'csv']) }}">تصدير CSV</a>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
    @foreach([
        ['المقبوضات خلال الفترة', number_format($total, 2).' ل.س'],
        ['عدد الطلبات', $count],
        ['النسخ المرسلة والمستلمة', $quantity],
        ['النسخ المستلمة غير المُرجعة', $unreturned_books ?? 0],
    ] as [$label,$value])
        <div class="card p-6">
            <p class="muted text-sm">{{ $label }}</p>
            <h2 class="text-3xl font-extrabold mt-2">{{ $value }}</h2>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <section class="card p-6">
        <h3 class="font-bold mb-4">الطلبات حسب الحالة</h3>
        <div class="space-y-4">
            @foreach($stats as $stat)
                <div>
                    <div class="flex justify-between text-sm">
                        <span>{{ $stat['label'] }}</span>
                        <b>{{ $stat['count'] }}</b>
                    </div>
                    <div class="h-3 rounded-full bg-[var(--primary-soft)] mt-1">
                        @php($width = $count ? ($stat['count'] / $count) * 100 : 0)
                        <div class="h-full rounded-full bg-[var(--primary)]" @style(["width:{$width}%"])></div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card p-6">
        <h3 class="font-bold mb-4">الكتب المستعارة شهرياً · 6 أشهر</h3>
        @include('admin.partials.chart',['values'=>$monthly])
    </section>
</div>

<section class="card overflow-hidden">
    <div class="p-5 flex justify-between items-center">
        <h3 class="font-bold">الأكثر استعارة</h3>
        <a class="text-sm font-bold text-[var(--primary)]" href="{{ route('admin.books.index') }}">عرض الكتب</a>
    </div>
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>الكتاب</th>
                    <th>المؤلف</th>
                    <th>النسخ</th>
                </tr>
            </thead>
            <tbody>
@forelse($top as $item)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                @if($item->book)
                                    @include('admin.partials.cover',['book'=>$item->book])
                                    <span>{{ $item->book->title }}</span>
                                @else
                                    <span>#{{ $item->book_id }}</span>
                                @endif
                            </div>
                        </td>
                        <td>{{ $item->book?->author?->name ?? '—' }}</td>
                        <td>{{ $item->total }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center muted">لا توجد استعارات خلال الفترة</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection