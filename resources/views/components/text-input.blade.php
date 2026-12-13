@props(['disabled' => false])

@php($namaField = $attributes->get('name'))
@php($adaError = $namaField !== null && $errors->has($namaField))

<input @disabled($disabled) @if ($adaError) aria-invalid="true" @endif {{ $attributes->merge(['class' => 'border-[var(--warna-tepi)] focus:border-rentra focus:ring-rentra rounded-md shadow-sm']) }}>
