@extends('admin.layout')
@section('title','نظرة عامة')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div><h1 class="text-3xl font-extrabold">أهلاً، {{ auth()->user()->name }}</h1><p class="muted text-sm mt-1">{{ now()->locale('ar')->translatedFormat('l j F Y') }}</p></div>
    <a class="btn-primary" href="{{ route('admin.books.create') }}">+ إضافة كتاب</a>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
    @foreach([['طلبات قيد التحضير',$preparing,'text-purple-950',route('admin.orders.index',['status'=>'preparing'])],['نسخ مستعارة حالياً',$active,'text-purple-950',route('admin.orders.index',['status'=>'received'])],['نسخ متأخرة',$overdue,'text-red-700',route('admin.orders.index',['overdue'=>1])],['كتب بمخزون منخفض',$lowStock,'text-amber-700',route('admin.books.index',['stock'=>'attention'])]] as [$label,$value,$tone,$url])
    <a href="{{ $url }}" class="card p-6"><p class="muted text-sm">{{ $label }}</p><h3 class="text-3xl font-extrabold mt-2 {{ $tone }}">{{ $value }}</h3><p class="muted text-xs mt-1">عرض التفاصيل</p></a>
    @endforeach
</div>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <section class="card p-6 lg:col-span-2"><h3 class="font-bold">طلبات آخر 7 أيام</h3>@include('admin.partials.chart',['values'=>$activity])</section>
    <section class="card p-6"><h3 class="font-bold mb-4">يحتاج انتباهك</h3><div class="space-y-3">
        <a href="{{ route('admin.orders.index',['status'=>'preparing']) }}" class="block rounded-xl bg-amber-50 p-4">طلبات تحتاج تجهيزاً <b>{{ $preparing }}</b></a>
        <a href="{{ route('admin.orders.index',['overdue'=>1]) }}" class="block rounded-xl bg-red-50 p-4">نسخ تجاوزت موعد الإرجاع <b>{{ $overdue }}</b></a>
        <a href="{{ route('admin.books.index',['stock'=>'out']) }}" class="block rounded-xl bg-[var(--bg-page)] p-4">كتب نفد مخزونها</a>
    </div></section>
</div>
<section class="card overflow-hidden"><div class="flex justify-between items-center p-5"><h3 class="text-lg font-bold">آخر الطلبات</h3><a class="font-bold text-sm text-[var(--primary)]" href="{{ route('admin.orders.index') }}">عرض كل الطلبات</a></div>
<div class="overflow-x-auto"><table class="admin-table"><thead><tr><th>رقم الطلب</th><th>المستعير</th><th>الحالة</th><th>الدفع</th><th>المبلغ</th></tr></thead><tbody>
@forelse($orders as $order)<tr><td><a class="font-bold text-[var(--primary)]" href="{{ route('admin.orders.show',$order) }}">{{ $order->code }}</a></td><td>{{ $order->user->name }}</td><td>@include('admin.partials.status',['status'=>$order->status])</td><td>@include('admin.partials.status',['status'=>$order->payment_status])</td><td>{{ number_format($order->total_price,2) }} ل.س</td></tr>
@empty<tr><td colspan="5" class="text-center muted">لا توجد طلبات بعد</td></tr>@endforelse
</tbody></table></div></section>
@endsection