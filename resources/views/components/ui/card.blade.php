@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'padding' => true,
    'bodyClass' => '',
])

<section {{ $attributes->class(['sisri-card overflow-hidden']) }}>
    @if ($title || isset($actions))
        <div class="sisri-card-header">
            <div class="flex items-center gap-3">
                @if ($icon)
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                        <x-icon :name="$icon" class="h-5 w-5" />
                    </span>
                @endif
                <div class="min-w-0">
                    @if ($title)
                        <h3 class="sisri-section-title">{{ $title }}</h3>
                    @endif
                    @if ($subtitle)
                        <p class="mt-0.5 text-xs text-muted">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>

            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div class="{{ $padding ? 'sisri-card-pad' : '' }} {{ $bodyClass }}">
        {{ $slot }}
    </div>
</section>
