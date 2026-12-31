@extends('admin.layout')
@section('title','الطلبات')
@section('content')
<div class="flex flex-wrap justify-between items-center gap-3"><div><h1 class="text-3xl font-extrabold">الطلبات</h1><p class="muted text-sm">{{ $orders->total() }} طلب</p></div><button type="button" onclick="window.print()" class="btn-secondary">🖨 طباعة القائمة</button></div>
<div class="flex flex-wrap gap-2">
@foreach([''=>'الكل','preparing'=>'قيد التحضير','sent'=>'تم الإرسال','received'=>'تم الاستلام'] as $value=>$label)
<a href="{{ route('admin.orders.index',array_filter(['status'=>$value,'q'=>request('q'),'payment_status'=>request('payment_status')])) }}" class="{{ request('status','')===$value && !request('overdue') ? 'btn-primary' : 'btn-secondary' }} !rounded-full">{{ $label }}</a>
@endforeach
<a href="{{ route('admin.orders.index',['overdue'=>1]) }}" class="{{ request('overdue') ? 'btn-primary' : 'btn-secondary' }} !rounded-full">متأخرة</a>
</div>
<form method="GET" class="card p-4 flex flex-wrap items-center gap-3"><input type="hidden" name="status" value="{{ request('status') }}">@if(request('borrower'))<input type="hidden" name="borrower" value="{{ request('borrower') }}">@endif @if(request('overdue'))<input type="hidden" name="overdue" value="1">@endif
<input class="field flex-1 min-w-48" type="search" name="q" value="{{ request('q') }}" placeholder="رقم الطلب أو العميل...">
<select class="field !w-auto" name="payment_status" aria-label="حالة الدفع"><option value="">الدفع: الكل</option>@foreach($paymentStatuses as $status)<option value="{{ $status->value }}" @selected(request('payment_status')===$status->value)>{{ $status->label() }}</option>@endforeach</select>
<select class="field !w-auto" name="sort" aria-label="الترتيب"><option value="latest">الأحدث</option><option value="oldest" @selected(request('sort')==='oldest')>الأقدم</option></select><button class="btn-primary">بحث</button><a class="btn-secondary" href="{{ route('admin.orders.index') }}">مسح</a></form>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="admin-table"><thead><tr><th>الطلب</th><th>العميل</th><th>الكتب</th><th>الحالة</th><th>الدفع</th><th>المبلغ</th><th>التاريخ</th></tr></thead><tbody>
@forelse($orders as $order)<tr class="hover:bg-[var(--bg-page)]/50"><td><a class="font-bold text-[var(--primary)] underline" href="{{ route('admin.orders.show',$order) }}">{{ $order->code }}</a></td><td>{{ $order->user->name }}<p class="muted text-xs">{{ $order->user->phone }}</p></td><td>{{ $order->items->sum('quantity') }} نسخة<p class="muted text-xs">{{ $order->items->where('transaction_type','rent')->sum('quantity') }} استعارة · {{ $order->items->where('transaction_type','sale')->sum('quantity') }} بيع</p></td><td>@include('admin.partials.status',['status'=>$order->status])</td><td>@include('admin.partials.status',['status'=>$order->payment_status])</td><td class="font-bold">{{ number_format($order->total_price,2) }} ل.س</td><td>{{ $order->created_at->format('Y-m-d H:i') }}</td></tr>
@empty<tr><td colspan="7" class="text-center muted">لا توجد طلبات مطابقة</td></tr>@endforelse</tbody></table></div><div class="p-4">{{ $orders->links() }}</div></div>
@endsection