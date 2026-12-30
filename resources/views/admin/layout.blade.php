<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | مكتبتي</title>
    @include('admin.partials.assets')
</head>
<body class="min-h-screen flex flex-col md:flex-row">
    @php($gradient = request()->routeIs('admin.dashboard', 'admin.orders.*', 'admin.catalog', 'admin.reports'))
    <aside class="w-full md:w-64 shrink-0 md:sticky md:top-0 md:h-screen flex flex-col justify-between {{ $gradient ? 'sidebar-gradient text-white' : 'bg-white border-e border-[var(--border-color)]' }}">
        <div class="p-5">
            <div class="flex items-center gap-3 mb-5 md:mb-8 px-2">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center text-white font-bold text-xl bg-[var(--primary)]">م</div>
                <div><h1 class="font-bold text-lg leading-tight">مكتبتي</h1><p class="text-xs opacity-70">لوحة صاحب المكتبة</p></div>
            </div>
            <nav class="grid grid-cols-2 md:block md:space-y-1.5 gap-1">
                @foreach(['dashboard' => 'نظرة عامة', 'orders.index' => 'الطلبات', 'books.index' => 'الكتب', 'catalog' => 'التصنيفات والمؤلفون', 'borrowers' => 'المستعيرون', 'reports' => 'التقارير', 'notifications.index' => 'الإشعارات'] as $route => $label)
                    @php($active = request()->routeIs('admin.'.str_replace('.index', '.*', $route)))
                    <a href="{{ route('admin.'.$route) }}" @class(['sidebar-link', 'active' => $active, 'justify-between'])>
                        <span>{{ $label }}</span>
                        @if($route === 'orders.index')
                            <span class="rounded-full px-2 py-0.5 text-xs font-bold bg-amber-100 text-amber-800">{{ \App\Models\Order::where('status', 'preparing')->count() }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>
        <div class="p-4 border-t border-white/20">
            <div class="flex justify-between items-center p-2 rounded-xl {{ $gradient ? 'bg-white/10' : 'bg-[var(--bg-page)]' }}">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-sm bg-[var(--primary-soft)] text-[var(--primary-dark)]">{{ mb_substr(auth()->user()->name, 0, 1) }}</div>
                    <div><p class="text-sm font-bold">{{ auth()->user()->name }}</p><p class="text-xs opacity-70">صاحب المكتبة</p></div>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST">@csrf<button type="submit" class="text-sm px-2 py-1 rounded" title="تسجيل الخروج">↪</button></form>
            </div>
        </div>
    </aside>
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="bg-white border-b border-[var(--border-color)] p-4 md:px-6 flex items-center justify-between gap-4 md:sticky md:top-0 z-10">
            <form action="{{ route('admin.search') }}" method="GET" class="max-w-md w-full flex gap-2">
                <input id="global-search" name="q" class="field" type="search" required maxlength="255" placeholder="ابحث عن كتاب، طلب أو مستعير..." aria-label="ابحث في لوحة التحكم">
                <button class="btn-secondary" type="submit">بحث</button>
            </form>
            <a href="{{ route('admin.orders.index', ['status'=>'preparing']) }}" class="btn-secondary shrink-0" title="الطلبات قيد التحضير">الطلبات 🔔</a>
        </header>
        <main class="p-4 md:p-6 lg:p-8 flex-1 space-y-5">
            @include('admin.partials.messages')
            @yield('content')
        </main>
    </div>
    <script>
      document.addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase()==='k') { e.preventDefault(); document.getElementById('global-search').focus(); } });
    </script>
    @stack('scripts')
</body>
</html>
