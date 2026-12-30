@extends('admin.layout')
@section('title', 'الإشعارات')
@section('content')
<h1 class="text-3xl font-extrabold">الإشعارات</h1>
<section class="card p-5 space-y-4">
    @forelse($notifications as $notification)
        <article class="border-b border-[var(--border-color)] py-3">
            <h3 class="font-bold">{{ $notification->data['title_ar'] ?? '' }}</h3>
            <p>{{ $notification->data['body_ar'] ?? '' }}</p>
            <p class="muted text-xs">{{ $notification->created_at->format('Y-m-d H:i') }}</p>
            @if($notification->data['order_id'] ?? null)
                <a class="btn-secondary" href="{{ route('admin.orders.show', $notification->data['order_id']) }}">عرض الطلب</a>
            @endif
            @if(!$notification->read_at)
                <form method="POST" action="{{ route('admin.notifications.read', $notification->id) }}" class="inline">
                    @csrf @method('PATCH')
                    <button class="btn-secondary">تحديد كمقروء</button>
                </form>
            @endif
        </article>
    @empty
        <p class="muted">لا توجد إشعارات بعد.</p>
    @endforelse
    {{ $notifications->links() }}
</section>
@endsection
