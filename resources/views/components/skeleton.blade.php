@props([
    'baris' => 3,
])

<div class="space-y-2" role="status" aria-label="Memuat data">
    @for ($i = 0; $i < $baris; $i++)
        <div class="skeleton h-3 rounded-full" style="width: {{ 100 - $i * 12 }}%"></div>
    @endfor
    <span class="sr-only">Memuat data</span>
</div>
