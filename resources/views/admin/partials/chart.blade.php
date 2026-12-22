@php($max = max(1, $values->max('count')))
<div class="flex items-end gap-3 h-40 pt-4">
    @foreach($values as $value)
        <div class="flex-1 flex flex-col items-center justify-end gap-1 h-full min-w-0">
            <span class="text-xs font-bold">{{ $value['count'] }}</span>
            <div class="w-full max-w-12 rounded-t-lg bg-[var(--primary)]" style="height:{{ $value['count'] / $max * 100 }}%;min-height:2px"></div>
            <span class="text-[11px] muted whitespace-nowrap">{{ $value['label'] }}</span>
        </div>
    @endforeach
</div>