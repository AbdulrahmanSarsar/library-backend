@extends('admin.layout')
@section('title','الكتب')
@section('content')
<div class="flex justify-between items-center gap-4"><div><h2 class="text-2xl font-extrabold">الكتب</h2><p class="text-sm muted">{{ $books->total() }} كتاب</p></div><a class="btn-primary" href="{{ route('admin.books.create') }}">+ إضافة كتاب</a></div>
<form class="card p-4 flex flex-wrap gap-3 items-center" method="GET" action="{{ route('admin.books.index') }}">
<input class="field flex-1 min-w-48" type="search" name="q" value="{{ $search }}" placeholder="ابحث باسم الكتاب أو المؤلف...">
<select class="field !w-auto" name="category" aria-label="التصنيف"><option value="">التصنيف: الكل</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category')==$category->id)>{{ $category->name_ar }}</option>@endforeach</select>
<select class="field !w-auto" name="stock" aria-label="المخزون"><option value="">المخزون: الكل</option>@foreach(['attention'=>'يحتاج انتباه','available'=>'متوفر','low'=>'منخفض','out'=>'نفد'] as $value=>$label)<option value="{{ $value }}" @selected(request('stock')===$value)>{{ $label }}</option>@endforeach</select>
<select class="field !w-auto" name="transaction_type" aria-label="نوع العملية"><option value="">النوع: الكل</option>@foreach(['rent'=>'استعارة','sale'=>'بيع'] as $value=>$label)<option value="{{ $value }}" @selected(request('transaction_type')===$value)>{{ $label }}</option>@endforeach</select>
<button class="btn-primary">بحث</button><a class="btn-secondary" href="{{ route('admin.books.index') }}">مسح</a>
</form>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="admin-table"><thead><tr><th>الكتاب</th><th>المؤلف</th><th>التصنيف</th><th>الكمية</th><th>السعر / النوع</th><th>إجراءات</th></tr></thead><tbody>
@forelse($books as $book)
<tr class="hover:bg-[var(--bg-page)]/50"><td><div class="flex items-center gap-3">@include('admin.partials.cover')<div><a class="font-bold" href="{{ route('admin.books.show',$book) }}">{{ $book->title }}</a><p class="text-xs muted">{{ $book->created_at->format('Y-m-d') }}</p></div></div></td><td>{{ $book->author?->name }}</td><td>{{ $book->category?->name_ar }}</td><td>@include('admin.partials.stock')</td><td class="font-bold">{{ number_format($book->price,2) }} ل.س<p class="muted text-xs">{{ __('transactions.'.$book->transaction_type) }}</p></td><td><div class="flex gap-2"><a class="btn-secondary" href="{{ route('admin.books.show',$book) }}">عرض</a><a class="btn-secondary" href="{{ route('admin.books.edit',$book) }}">تعديل</a><form method="POST" action="{{ route('admin.books.destroy',$book) }}" onsubmit="return confirm('حذف الكتاب من القائمة؟')">@csrf @method('DELETE')<button class="btn-danger">حذف</button></form></div></td></tr>
@empty<tr><td colspan="6" class="text-center muted">لا توجد كتب مطابقة</td></tr>@endforelse</tbody></table></div><div class="p-4">{{ $books->links() }}</div></div>
@endsection