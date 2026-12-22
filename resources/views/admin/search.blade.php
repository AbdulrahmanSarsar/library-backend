@extends('admin.layout')
@section('title','نتائج البحث')
@section('content')
<h1 class="text-3xl font-extrabold">نتائج البحث عن «{{ $search }}»</h1>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
<section class="card p-5"><h2 class="font-bold mb-4">الكتب</h2>@forelse($books as $book)<a class="flex items-center gap-3 py-3 border-b border-[var(--border-color)]" href="{{ route('admin.books.show',$book) }}">@include('admin.partials.cover')<div><b>{{ $book->title }}</b><p class="muted text-xs">{{ $book->author?->name }}</p></div></a>@empty<p class="muted">لا توجد نتائج</p>@endforelse<a class="btn-secondary mt-3" href="{{ route('admin.books.index',['q'=>$search]) }}">جميع الكتب</a></section>
<section class="card p-5"><h2 class="font-bold mb-4">الطلبات</h2>@forelse($orders as $order)<a class="block py-3 border-b border-[var(--border-color)]" href="{{ route('admin.orders.show',$order) }}"><b>{{ $order->code }}</b><p class="muted text-xs">{{ $order->user->name }} · {{ $order->status->label() }}</p></a>@empty<p class="muted">لا توجد نتائج</p>@endforelse<a class="btn-secondary mt-3" href="{{ route('admin.orders.index',['q'=>$search]) }}">جميع الطلبات</a></section>
<section class="card p-5"><h2 class="font-bold mb-4">المستعيرون</h2>@forelse($borrowers as $borrower)<a class="block py-3 border-b border-[var(--border-color)]" href="{{ route('admin.orders.index',['borrower'=>$borrower->id]) }}"><b>{{ $borrower->name }}</b><p class="muted text-xs">{{ $borrower->phone }}</p></a>@empty<p class="muted">لا توجد نتائج</p>@endforelse<a class="btn-secondary mt-3" href="{{ route('admin.borrowers',['q'=>$search]) }}">جميع المستعيرين</a></section>
</div>
@endsection