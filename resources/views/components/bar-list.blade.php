@props(['items', 'money' => false, 'color' => 'bg-brand-500', 'empty' => 'No data in this period.'])
{{-- Horizontal bar chart: one labelled bar per item, scaled to the largest value. --}}
@php($items = collect($items))
@php($max = max(1, (float) $items->max()))
@php($sum = (float) $items->sum())
<div class="space-y-2.5">
    @forelse ($items as $label => $value)
        <div>
            <div class="flex justify-between gap-3 text-sm">
                <span class="truncate">{{ $label }}</span>
                <span class="shrink-0 font-medium">
                    {{ $money ? '₱'.number_format($value, 2) : $value }}
                    @if ($sum > 0)<span class="ml-1 text-xs font-normal text-slate-500">{{ round($value / $sum * 100) }}%</span>@endif
                </span>
            </div>
            <div class="mt-1 h-2.5 rounded-full bg-slate-100" role="img" aria-label="{{ $label }}: {{ $money ? '₱'.number_format($value, 2) : $value }}">
                <div class="h-2.5 rounded-full {{ $color }}" style="width: {{ $value / $max * 100 }}%"></div>
            </div>
        </div>
    @empty
        <p class="text-sm text-slate-500">{{ $empty }}</p>
    @endforelse
</div>
