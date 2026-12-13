<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-rentra-ink leading-tight">Tarif Musim</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6">
            @if (session('status'))
                <div class="mb-4 kartu p-3 text-sm text-rentra">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-xl bg-red-50 border border-red-100 text-red-700 dark:text-red-400 text-sm px-4 py-3" role="alert">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="kartu p-5">
                <h3 class="font-semibold text-rentra-ink">Tambah tarif musim</h3>
                <p class="text-xs text-[var(--warna-teks-redup)] mt-1">Tarif ini menggantikan tarif harian untuk semua unit pada rentang tanggal tersebut.</p>
                <form method="POST" action="{{ route('tarif-musim.store') }}" class="mt-4 grid sm:grid-cols-2 gap-3">
                    @csrf
                    <div class="sm:col-span-2">
                        <label for="musim-nama" class="block text-xs font-semibold">Nama musim</label>
                        <x-text-input id="musim-nama" name="nama" type="text" class="input mt-1" :value="old('nama')" placeholder="Natal & Tahun Baru" required maxlength="80" />
                    </div>
                    <div>
                        <label for="musim-mulai" class="block text-xs font-semibold">Mulai</label>
                        <x-text-input id="musim-mulai" name="mulai" type="date" class="input mt-1" :value="old('mulai')" required />
                    </div>
                    <div>
                        <label for="musim-selesai" class="block text-xs font-semibold">Selesai</label>
                        <x-text-input id="musim-selesai" name="selesai" type="date" class="input mt-1" :value="old('selesai')" required />
                    </div>
                    <div>
                        <label for="musim-tarif" class="block text-xs font-semibold">Tarif per hari (Rp)</label>
                        <x-text-input id="musim-tarif" name="tarif_per_hari" type="number" min="0" step="1000" class="input mt-1" :value="old('tarif_per_hari')" required />
                    </div>
                    <div class="flex items-end">
                        <x-tombol>Simpan</x-tombol>
                    </div>
                </form>
            </div>

            <div class="kartu p-5 mt-6">
                <h3 class="font-semibold text-rentra-ink">Daftar tarif musim ({{ $musim->count() }})</h3>
                @if ($musim->isEmpty())
                    <p class="text-sm text-[var(--warna-teks-redup)] mt-2">Belum ada tarif musim.</p>
                @else
                    <ul class="mt-3 divide-y divide-[var(--warna-tepi)]">
                        @foreach ($musim as $item)
                            <li class="py-3 flex items-center justify-between gap-3 text-sm">
                                <div>
                                    <div class="font-semibold">{{ $item->nama }}</div>
                                    <div class="text-xs text-[var(--warna-teks-redup)]">{{ $item->mulai->translatedFormat('d M Y') }} - {{ $item->selesai->translatedFormat('d M Y') }}</div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="font-bold text-rentra-ink">Rp {{ number_format((float) $item->tarif_per_hari, 0, ',', '.') }}</span>
                                    <form method="POST" action="{{ route('tarif-musim.destroy', $item) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-red-700 dark:text-red-400">Hapus</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
