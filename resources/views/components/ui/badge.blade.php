@props([
    'tone' => 'neutral',
    'dot' => false,
])

@php
    $tones = [
        'success' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100',
        'warning' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-100',
        'danger' => 'bg-red-50 text-red-700 ring-1 ring-red-100',
        'info' => 'bg-brand-50 text-brand-700 ring-1 ring-brand-100',
        'accent' => 'bg-accent-100 text-accent-800 ring-1 ring-accent-200',
        'neutral' => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
    ];

    $toneClass = $tones[$tone] ?? $tones['neutral'];
@endphp

<span {{ $attributes->class(['sisri-chip', $toneClass]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
    @endif
    {{ $slot }}
</span>
