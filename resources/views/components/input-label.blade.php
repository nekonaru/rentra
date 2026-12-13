@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-[var(--warna-teks-redup)]']) }}>
    {{ $value ?? $slot }}
</label>



