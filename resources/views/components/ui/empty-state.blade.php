@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'message' => null,
])

<div {{ $attributes->class(['flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-400 ring-1 ring-brand-100">
        <x-icon :name="$icon" class="h-7 w-7" />
    </span>

    <p class="mt-4 text-sm font-semibold text-ink">{{ $title }}</p>

    @if ($message)
        <p class="mt-1 max-w-sm text-sm text-muted">{{ $message }}</p>
    @endif

    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
