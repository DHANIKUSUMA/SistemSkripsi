@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full rounded-lg bg-brand-50 px-4 py-2.5 text-start text-sm font-semibold text-brand-700 focus:outline-none focus:bg-brand-100 transition duration-150 ease-in-out'
            : 'block w-full rounded-lg px-4 py-2.5 text-start text-sm font-medium text-ink hover:bg-brand-50 hover:text-brand-700 focus:outline-none focus:bg-brand-50 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
