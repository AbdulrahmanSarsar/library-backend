@extends('admin.layout')
@section('title','المستعيرون')
@section('content')
<div><h1 class="text-3xl font-extrabold">المستعيرون</h1><p class="muted text-sm">{{ $borrowers->total() }} مستعير</p></div>
<form method="GET" class="card p-4 flex gap-3"><input type="search" class="field" name="q" value="{{ $search }}" placeholder="ابحث بالاسم أو رقم الهاتف..."><button class="btn-primary">بحث</button></form>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="admin-table"><thead><tr><th>المستعير</th><th>رقم الهاتف</th><th>الطلبات</th><th>تاريخ التسجيل</th><th>إجراء</th></tr></thead><tbody>
@forelse($borrowers as $borrower)<tr><td class="font-bold">{{ $borrower->name }}</td><td dir="ltr">{{ $borrower->phone }}</td><td>{{ $borrower->orders_count }}</td><td>{{ $borrower->created_at->format('Y-m-d') }}</td><td><a class="btn-secondary" href="{{ route('admin.orders.index',['borrower'=>$borrower->id]) }}">عرض طلباته</a></td></tr>
@empty<tr><td colspan="5" class="text-center muted">لا يوجد مستعيرون مطابقون</td></tr>@endforelse</tbody></table></div><div class="p-4">{{ $borrowers->links() }}</div></div>
@endsection