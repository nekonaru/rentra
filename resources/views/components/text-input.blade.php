@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-[var(--warna-tepi)] focus:border-rentra focus:ring-rentra rounded-md shadow-sm']) }}>



