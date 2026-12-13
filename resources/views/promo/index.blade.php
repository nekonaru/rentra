<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-rentra-ink leading-tight">Kode Promo</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-xl bg-rentra-50 border border-rentra-100 text-rentra text-sm px-4 py-3">{{ session('status') }}</div>
            @endif

            <div class="grid gap-6 md:grid-cols-2">
                <div class="kartu p-5">
                    <h3 class="font-semibold text-rentra-ink mb-4">Buat promo baru</h3>
                    <form method="POST" action="{{ route('promo.buat') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="promo-kode" class="block text-xs font-semibold">Kode</label>
                            <x-text-input id="promo-kode" name="kode" type="text" class="input mt-1 uppercase" :value="old('kode')" placeholder="HEMAT10" required maxlength="32" />
                            @error('kode') <p class="text-xs text-red-700 dark:text-red-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="promo-jenis" class="block text-xs font-semibold">Jenis diskon</label>
                            <select id="promo-jenis" name="jenis" class="input mt-1" required>
                                <option value="persen" @selected(old('jenis') === 'persen')">Persen (%)</option>
                                <option value="nominal" @selected(old('jenis') === 'nominal')">Nominal (Rp)</option>
                            </select>
                        </div>
                        <div>
                            <label for="promo-nilai" class="block text-xs font-semibold">Nilai</label>
                            <x-text-input id="promo-nilai" name="nilai" type="number" min="0" step="1" class="input mt-1" :value="old('nilai')" required />
                            @error('nilai') <p class="text-xs text-red-700 dark:text-red-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="promo-minimal" class="block text-xs font-semibold">Min. sewa (jam)</label>
                                <x-text-input id="promo-minimal" name="minimal_sewa_jam" type="number" min="1" class="input mt-1" :value="old('minimal_sewa_jam', 3)" required />
                            </div>
                            <div>
                                <label for="promo-kuota" class="block text-xs font-semibold">Kuota</label>
                                <x-text-input id="promo-kuota" name="kuota" type="number" min="1" class="input mt-1" :value="old('kuota', 100)" required />
                            </div>
                        </div>
                        <x-tombol>Buat promo</x-tombol>
                    </form>
                </div>

                <div class="kartu p-5">
                    <h3 class="font-semibold text-rentra-ink mb-4">Promo aktif ({{ $promo->count() }})</h3>
                    @if ($promo->isEmpty())
                        <x-kosong judul="Belum ada promo" pesan="Promo bisa dipakai penyewa saat booking." />
                    @else
                        <div class="space-y-3">
                            @foreach ($promo as $item)
                                <div class="border-b border-[var(--warna-tepi)] pb-3 last:border-0 flex items-center justify-between gap-3">
                                    <div>
                                        <div class="font-bold tracking-widest text-rentra-ink">{{ $item->kode }}</div>
                                        <div class="text-xs text-[var(--warna-teks-redup)]">
                                            {{ $item->jenis === 'persen' ? $item->nilai.'%' : 'Rp '.number_format((float) $item->nilai, 0, ',', '.') }}
                                            &middot; min {{ $item->minimal_sewa_jam }} jam &middot; {{ $item->terpakai }}/{{ $item->kuota }} terpakai
                                        </div>
                                    </div>
                                    <x-konfirmasi :action="route('promo.hapus', $item)" method="DELETE" label="Hapus" pesan="Hapus promo ini?" kelas="text-xs text-red-700 dark:text-red-400" />
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
