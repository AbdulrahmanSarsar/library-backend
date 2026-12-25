@extends('admin.layout')
@section('title','التصنيفات والمؤلفون')
@section('content')
<div><h1 class="text-3xl font-extrabold">التصنيفات والمؤلفون</h1><p class="muted text-sm">إدارة وتنظيم كتب المكتبة</p></div>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
<section class="card p-5"><h2 class="font-bold mb-4">التصنيفات</h2>
<form action="{{ route('admin.categories.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-2 mb-4">@csrf<input class="field" name="name_ar" placeholder="اسم التصنيف بالعربية" required maxlength="100"><input class="field" dir="ltr" name="name_en" placeholder="English name (تلقائي إذا تُرك فارغاً)" maxlength="100"><button class="btn-primary sm:col-span-2">إضافة تصنيف</button></form>
<div class="overflow-x-auto"><table class="admin-table"><thead><tr><th>التصنيف</th><th>English</th><th>الكتب</th><th>إجراءات</th></tr></thead><tbody>
@forelse($categories as $category)<tr><td>{{ $category->name_ar }}</td><td>{{ $category->name_en }}</td><td>{{ $category->books_count }}</td><td class="space-y-2"><details><summary class="cursor-pointer text-[var(--primary)] font-bold">تعديل</summary><form method="POST" action="{{ route('admin.categories.update',$category) }}" class="space-y-1 min-w-32">@csrf @method('PATCH')<input class="field" name="name_ar" value="{{ $category->name_ar }}" required maxlength="100" aria-label="اسم التصنيف"><input class="field" dir="ltr" name="name_en" value="{{ $category->name_en }}" placeholder="English name (تلقائي إذا تُرك فارغاً)" maxlength="100" aria-label="English name"><button class="btn-primary">حفظ</button></form></details><form method="POST" action="{{ route('admin.categories.destroy',$category) }}" onsubmit="return confirm('حذف التصنيف؟')">@csrf @method('DELETE')<button class="btn-danger">حذف</button></form></td></tr>
@empty<tr><td colspan="4" class="muted text-center">لا توجد تصنيفات</td></tr>@endforelse</tbody></table></div><div class="pt-4">{{ $categories->links() }}</div></section>

<section class="card p-5"><h2 class="font-bold mb-4">المؤلفون</h2>
<form class="flex gap-2 mb-4" method="GET"><input class="field" name="q" value="{{ $q }}" placeholder="ابحث عن مؤلف..."><button class="btn-secondary">بحث</button></form>
@forelse($authors as $author)
<div class="border-b border-[var(--border-color)] py-3">
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-full bg-[var(--primary-soft)] flex items-center justify-center">{{ mb_substr($author->name_ar ?: $author->name_en, 0, 1) }}</span>
            <div>
                <b>{{ $author->name_ar }}</b>
                @if($author->name_en)<p class="muted text-xs" dir="ltr">{{ $author->name_en }}</p>@endif
                <p class="muted text-xs">{{ $author->books_count }} كتاب</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.authors.destroy',$author) }}" onsubmit="return confirm('حذف المؤلف؟')">@csrf @method('DELETE')<button class="btn-danger">حذف</button></form>
    </div>
    <details class="mt-2">
        <summary class="text-[var(--primary)] text-sm font-bold cursor-pointer">تعديل</summary>
        <form action="{{ route('admin.authors.update',$author) }}" method="POST" class="space-y-2 mt-2">
            @csrf @method('PATCH')
            <input name="name_ar" class="field" value="{{ $author->name_ar }}" required maxlength="120" placeholder="اسم المؤلف بالعربية" aria-label="اسم المؤلف بالعربية">
            <input name="name_en" dir="ltr" class="field" value="{{ $author->name_en }}" maxlength="120" placeholder="Author name (تلقائي إذا تُرك فارغاً)" aria-label="Author name">
            <textarea name="bio_ar" class="field" maxlength="2000" placeholder="نبذة بالعربية (اختياري)">{{ $author->bio_ar }}</textarea>
            <textarea name="bio_en" dir="ltr" class="field" maxlength="2000" placeholder="Bio in English (optional)">{{ $author->bio_en }}</textarea>
            <button class="btn-primary">حفظ</button>
        </form>
    </details>
</div>
@empty<p class="muted">لا توجد نتائج</p>@endforelse
<div class="py-3">{{ $authors->links() }}</div>
<details open class="mt-4">
    <summary class="text-center border border-dashed border-[var(--primary)] py-2 rounded-xl font-bold cursor-pointer text-[var(--primary)]">+ إضافة مؤلف</summary>
    <form action="{{ route('admin.authors.store') }}" method="POST" class="space-y-2 mt-3">
        @csrf
        <input name="name_ar" class="field" required maxlength="120" placeholder="اسم المؤلف بالعربية">
        <input name="name_en" dir="ltr" class="field" maxlength="120" placeholder="Author name (تلقائي إذا تُرك فارغاً)">
        <textarea name="bio_ar" class="field" maxlength="2000" placeholder="نبذة بالعربية (اختياري)"></textarea>
        <textarea name="bio_en" dir="ltr" class="field" maxlength="2000" placeholder="Bio in English (optional)"></textarea>
        <button class="btn-primary">حفظ المؤلف</button>
    </form>
</details>
</section>
</div>
@endsection