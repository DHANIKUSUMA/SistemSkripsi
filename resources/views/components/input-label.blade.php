@props(['value'])

<label {{ $attributes->merge(['class' => 'sisri-label']) }}>
    {{ $value ?? $slot }}
</label>
