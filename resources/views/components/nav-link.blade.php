@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-rentra text-sm font-medium leading-5 text-[var(--warna-teks)] focus:outline-none focus:border-rentra transition duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-[var(--warna-teks-redup)] hover:text-[var(--warna-teks-redup)] hover:border-[var(--warna-tepi)] focus:outline-none focus:text-[var(--warna-teks-redup)] focus:border-[var(--warna-tepi)] transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>




