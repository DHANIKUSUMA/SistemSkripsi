@props([
    'value' => 0,
    'label' => null,
    'tone' => 'brand',
])

@php
    $bars = [
        'brand' => 'bg-gradient-to-r from-brand-500 to-brand-600',
        'success' => 'bg-gradient-to-r from-emerald-400 to-emerald-600',
        'warning' => 'bg-gradient-to-r from-amber-400 to-accent-500',
        'danger' => 'bg-gradient-to-r from-red-400 to-red-600',
    ];
    $barClass = $bars[$tone] ?? $bars['brand'];
    $percentage = max(0, min(100, (int) $value));
@endphp

<div {{ $attributes }}>
    @if ($label)
        <div class="mb-1.5 flex items-center justify-between text-xs">
            <span class="font-medium text-muted">{{ $label }}</span>
            <span class="font-semibold text-ink">{{ $percentage }}%</span>
        </div>
    @endif

    <div
        class="h-2.5 w-full overflow-hidden rounded-full bg-brand-100/70"
        role="progressbar"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-valuenow="{{ $percentage }}"
    >
        <div class="h-full rounded-full {{ $barClass }} transition-all duration-500" style="width: {{ $percentage }}%"></div>
    </div>
</div>
