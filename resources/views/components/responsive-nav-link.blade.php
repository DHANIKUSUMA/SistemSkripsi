@props(['active'])

@php
$classes = ($active ?? false)
            ? 'flex w-full items-center gap-3 rounded-xl border-l-4 border-accent-500 bg-white/10 px-3 py-2.5 text-start text-sm font-semibold text-white focus:outline-none transition duration-150 ease-in-out'
            : 'flex w-full items-center gap-3 rounded-xl border-l-4 border-transparent px-3 py-2.5 text-start text-sm font-medium text-brand-100/80 hover:bg-white/10 hover:text-white focus:outline-none transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
