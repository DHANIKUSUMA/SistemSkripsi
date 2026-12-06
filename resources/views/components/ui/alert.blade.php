@props([
    'tone' => 'info',
    'title' => null,
    'icon' => null,
])

@php
    $tones = [
        'info' => ['wrapper' => 'border-brand-200 bg-brand-50 text-brand-800', 'icon' => 'text-brand-600', 'default' => 'info'],
        'success' => ['wrapper' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'icon' => 'text-emerald-600', 'default' => 'check-circle'],
        'warning' => ['wrapper' => 'border-amber-200 bg-amber-50 text-amber-800', 'icon' => 'text-amber-600', 'default' => 'alert-triangle'],
        'danger' => ['wrapper' => 'border-red-200 bg-red-50 text-red-800', 'icon' => 'text-red-600', 'default' => 'x-circle'],
        'accent' => ['wrapper' => 'border-accent-300 bg-accent-50 text-accent-900', 'icon' => 'text-accent-600', 'default' => 'sparkles'],
    ];

    $toneConfig = $tones[$tone] ?? $tones['info'];
@endphp

<div {{ $attributes->class(['flex items-start gap-3 rounded-xl border px-4 py-3.5 text-sm', $toneConfig['wrapper']]) }}>
    <x-icon :name="$icon ?? $toneConfig['default']" class="mt-0.5 h-5 w-5 shrink-0 {{ $toneConfig['icon'] }}" />

    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div class="{{ $title ? 'mt-0.5' : '' }}">{{ $slot }}</div>
    </div>
</div>
