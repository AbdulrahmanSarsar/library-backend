@if($book->cover_url)
<img src="{{ $book->cover_url }}" alt="{{ $book->title }}" class="{{ $size ?? 'w-9 h-12' }} object-cover rounded-md shrink-0 shadow-sm">
@else
<span class="{{ $size ?? 'w-9 h-12' }} cover-fallback rounded-md shrink-0 shadow-sm text-center text-xs p-1" aria-label="لا يوجد غلاف">{{ mb_substr($book->title,0,1) }}</span>
@endif