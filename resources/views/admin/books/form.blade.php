 @extends('admin.layout')
@section('title', $book->exists ? 'تعديل كتاب' : 'إضافة كتاب')

@section('content')
<div class="flex flex-wrap justify-between items-center gap-4">
    <div>
        <h2 class="text-2xl font-extrabold">{{ $book->exists ? 'تعديل كتاب' : 'إضافة كتاب' }}</h2>
        <p class="muted text-sm">
            <a href="{{ route('admin.books.index') }}">الكتب</a> / {{ $book->exists ? ($book->title_ar ?: $book->title_en) : 'إضافة كتاب جديد' }}
        </p>
    </div>
    <div class="flex gap-3">
        <a class="btn-secondary" href="{{ route('admin.books.index') }}">إلغاء</a>
        <button class="btn-primary" form="add-book-form" type="submit">✓ حفظ الكتاب</button>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <form id="add-book-form" method="POST" enctype="multipart/form-data" action="{{ $book->exists ? route('admin.books.update', $book) : route('admin.books.store') }}" class="lg:col-span-2 space-y-5">
        @csrf
        @if($book->exists)
            @method('PUT')
            <input type="hidden" name="original_quantity" value="{{ old('original_quantity', $book->quantity) }}">
        @endif

        <div class="card p-6 space-y-5">
            <h3 class="text-lg font-bold border-b border-[var(--border-color)] pb-3">الأساسيات</h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="book-title-ar" class="block text-sm font-bold mb-2">اسم الكتاب (عربي) *</label>
                    <input class="field" id="book-title-ar" name="title_ar" value="{{ old('title_ar', $book->title_ar) }}" required maxlength="200">
                </div>
                <div>
                    <label for="book-title-en" class="block text-sm font-bold mb-2">Book Title (English) <small class="muted">اختياري</small></label>
                    <input class="field" dir="ltr" id="book-title-en" name="title_en" value="{{ old('title_en', $book->title_en) }}" maxlength="200">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="book-author" class="block text-sm font-bold mb-2">المؤلف (عربي) * <small class="muted">يُضاف تلقائياً إن لم يوجد</small></label>
                    <input class="field" id="book-author" name="author_name_ar" list="authors" value="{{ old('author_name_ar', $book->author?->name_ar ?: $book->author?->name_en) }}" required maxlength="120">
                    <datalist id="authors">
                        @foreach($authors as $author)
                            <option value="{{ $author->name_ar ?: $author->name_en }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <label for="book-author-en" class="block text-sm font-bold mb-2">Author (English)</label>
                    <input class="field" id="book-author-en" name="author_name_en" value="{{ old('author_name_en', $book->author?->name_en) }}" maxlength="120">
                </div>
                <div>
                    <label for="book-category" class="block text-sm font-bold mb-2">التصنيف *</label>
                    <select id="book-category" name="category_id" class="field" required>
                        <option value="">اختر تصنيفاً</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $book->category_id) == $category->id)>
                                {{ $category->name_ar }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="book-qty" class="block text-sm font-bold mb-2">الكمية المتوفرة *</label>
                    <input class="field" id="book-qty" name="quantity" type="number" min="0" step="1" value="{{ old('quantity', $book->quantity ?? 0) }}" required>
                </div>

                <div>
                    <label for="book-type" class="block text-sm font-bold mb-2">نوع العملية *</label>
                    <select id="book-type" name="transaction_type" class="field" required>
                        <option value="rent" @selected(old('transaction_type', $book->transaction_type) === 'rent')>استعارة</option>
                        <option value="sale" @selected(old('transaction_type', $book->transaction_type) === 'sale')>بيع</option>
                    </select>
                </div>

                <div>
                    <label for="book-price" class="block text-sm font-bold mb-2">سعر العملية (ل.س) *</label>
                    <input class="field" id="book-price" name="price" type="number" min="0" step="0.01" value="{{ old('price', $book->price) }}" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="book-desc-ar" class="block text-sm font-bold mb-2">الوصف (عربي) *</label>
                    <textarea id="book-desc-ar" name="description_ar" rows="4" class="field" required maxlength="10000">{{ old('description_ar', $book->description_ar) }}</textarea>
                </div>
                <div>
                    <label for="book-desc-en" class="block text-sm font-bold mb-2">Description (English) <small class="muted">اختياري</small></label>
                    <textarea id="book-desc-en" dir="ltr" name="description_en" rows="4" class="field" maxlength="10000">{{ old('description_en', $book->description_en) }}</textarea>
                </div>
            </div>
        </div>

        <details class="card p-6 space-y-4" open>
            <summary class="cursor-pointer font-bold">خيارات إضافية</summary>
            <div>
                <label for="book-cover" class="block text-sm font-bold mb-2">غلاف الكتاب (JPG أو PNG أو WebP، حتى 5MB)</label>
                <input class="field" id="book-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="book-isbn" class="block text-sm font-bold mb-2">ISBN</label>
                    <input class="field" id="book-isbn" name="isbn" maxlength="20" value="{{ old('isbn', $book->isbn) }}">
                </div>
                <div>
                    <label for="book-year" class="block text-sm font-bold mb-2">سنة النشر</label>
                    <input class="field" id="book-year" type="number" name="publish_year" min="1901" max="{{ now()->year }}" value="{{ old('publish_year', $book->publish_year) }}">
                </div>
            </div>
        </details>
    </form>

    <section class="card p-6 text-center">
        <h3 class="font-bold mb-4">معاينة في التطبيق</h3>
        <div class="mx-auto w-44 h-60 rounded-2xl overflow-hidden bg-[var(--primary)] flex items-center justify-center text-white">
            <img id="preview-image" alt="معاينة الغلاف" class="w-full h-full object-cover {{ $book->cover_url ? '' : 'hidden' }}" @if($book->cover_url) src="{{ $book->cover_url }}" @endif>
            <span id="preview-placeholder" @class(['font-extrabold', 'hidden' => $book->cover_url])>مكتبتي</span>
        </div>
        <h4 class="font-extrabold mt-4" id="preview-title"></h4>
        <p class="muted text-sm" id="preview-author"></p>
        <p class="font-bold mt-2" id="preview-price"></p>
        <p class="text-xs muted" id="preview-qty"></p>
    </section>
</div>
@endsection

@push('scripts')
<script>
const field = id => document.getElementById(id);
const preview = () => {
    field('preview-title').textContent = field('book-title-ar').value || field('book-title-en').value || 'اسم الكتاب';
    field('preview-author').textContent = field('book-author').value || 'المؤلف';
    field('preview-price').textContent = (field('book-type').value === 'sale' ? 'بيع: ' : 'استعارة: ') + (field('book-price').value || '0') + ' ل.س';
    field('preview-qty').textContent = 'الكمية: ' + (field('book-qty').value || '0');
};
field('add-book-form').addEventListener('input', preview);
preview();
let objectURL;
field('book-cover').addEventListener('change', () => {
    const file = field('book-cover').files[0];
    if (!file) return;
    if (objectURL) URL.revokeObjectURL(objectURL);
    objectURL = URL.createObjectURL(file);
    field('preview-image').src = objectURL;
    field('preview-image').classList.remove('hidden');
    field('preview-placeholder').classList.add('hidden');
});
</script>
@endpush