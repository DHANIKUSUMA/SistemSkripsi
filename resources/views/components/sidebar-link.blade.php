@props([
    'href',
    'icon' => 'circle-dot',
    'active' => false,
    'badge' => null,
])

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->class(['sisri-nav-link', 'sisri-nav-link-active' => $active]) }}
>
    <span class="sisri-nav-icon">
        <x-icon :name="$icon" class="h-[18px] w-[18px]" />
    </span>

    <span x-show="!collapsed" x-transition.opacity class="min-w-0 flex-1 truncate">
        {{ $slot }}
    </span>

    @if (! is_null($badge) && $badge > 0)
        <span
            x-show="!collapsed"
            class="inline-flex min-w-[1.35rem] items-center justify-center rounded-full bg-accent-500 px-1.5 py-0.5 text-[11px] font-bold text-navy-900"
        >
            {{ $badge }}
        </span>
    @endif
</a>
