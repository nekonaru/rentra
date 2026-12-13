<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-rentra-ink leading-tight">Ubah Tarif Massal</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6">
            @if (session('status'))
                <div class="mb-4 kartu p-3 text-sm text-rentra">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('unit.simpan-tarif-massal') }}" class="kartu p-6 space-y-4">
                @csrf
                @if ($errors->any())
                    <div class="rounded-xl bg-red-50 border border-red-100 text-red-700 dark:text-red-400 text-sm px-4 py-3" role="alert">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-semibold">Pilih unit</label>
                    <div class="mt-2 grid sm:grid-cols-2 gap-2">
                        @foreach ($unit as $item)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="ids[]" value="{{ $item->id }}" class="rounded border-[var(--warna-tepi)] text-rentra focus:ring-rentra">
                                {{ $item->nama }}
                                <span class="text-xs text-[var(--warna-teks-redup)]">Rp {{ number_format((float) ($item->aturanTarif->tarif_per_hari ?? 0), 0, ',', '.') }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label for="tarif-hari" class="block text-xs font-semibold">Tarif per hari baru (Rp)</label>
                        <x-text-input id="tarif-hari" name="tarif_per_hari" type="number" min="0" step="1000" class="input mt-1" required />
                    </div>
                    <div>
                        <label for="tarif-jam" class="block text-xs font-semibold">Tarif per jam baru (Rp)</label>
                        <x-text-input id="tarif-jam" name="tarif_per_jam" type="number" min="0" step="1000" class="input mt-1" required />
                    </div>
                </div>
                <x-tombol>Terapkan ke unit terpilih</x-tombol>
            </form>
        </div>
    </div>
</x-app-layout>

