@props([
    'label',
    'value',
    'icon' => 'activity',
    'tone' => 'brand',
    'hint' => null,
])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-600 ring-brand-100',
        'success' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        'warning' => 'bg-amber-50 text-amber-600 ring-amber-100',
        'danger' => 'bg-red-50 text-red-600 ring-red-100',
        'accent' => 'bg-accent-100 text-accent-700 ring-accent-200',
        'navy' => 'bg-navy/5 text-navy ring-navy/10',
    ];
    $toneClass = $tones[$tone] ?? $tones['brand'];
@endphp

<div {{ $attributes->class(['sisri-card sisri-card-pad']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ $label }}</p>
            <p class="mt-2 text-3xl font-bold leading-none text-ink">{{ $value }}</p>
            @if ($hint)
                <p class="mt-2 text-xs text-muted">{{ $hint }}</p>
            @endif
        </div>

        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1 {{ $toneClass }}">
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>
    </div>

    @if (! $slot->isEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
