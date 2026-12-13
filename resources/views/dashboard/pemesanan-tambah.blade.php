<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-rentra-ink leading-tight">Tambah Pemesanan Manual</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <p class="text-sm text-[var(--warna-teks-redup)]">Untuk pelanggan yang booking langsung (walk-in atau lewat chat). Pemesanan langsung berstatus terkonfirmasi.</p>

            @if ($errors->any())
                <div class="mt-4 rounded-xl bg-red-50 border border-red-100 px-4 py-3 text-sm font-medium text-red-700 dark:text-red-400">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($unit->isEmpty())
                <div class="mt-6 bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-10 text-center">
                    <p class="font-semibold text-rentra-ink">Belum ada unit aktif.</p>
                    <a href="{{ route('unit.create') }}" class="mt-4 inline-flex items-center rounded-xl bg-rentra-accent px-5 py-2 text-sm font-semibold text-[#0b1f24] hover:bg-amber-400 transition">Tambah unit</a>
                </div>
            @else
                <form method="POST" action="{{ route('pemesanan.simpan-tambah') }}" class="mt-6 bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-6 space-y-5">
                    @csrf

                    <div>
                        <x-input-label for="unit_id" value="Unit (bisa pilih lebih dari satu)" />
                        <select id="unit_id" name="unit_ids[]" multiple size="4" class="input mt-1">
                            @foreach ($unit as $item)
                                <option value="{{ $item->id }}" @selected(is_array(old('unit_ids')) && in_array($item->id, old('unit_ids')))>{{ $item->nama }} - Rp {{ number_format((float) ($item->aturanTarif->tarif_per_hari ?? 0), 0, ',', '.') }}/hari</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-[var(--warna-teks-redup)] mt-1">Tahan Ctrl (Windows) atau Cmd (Mac) untuk memilih beberapa unit. Semua unit harus kosong pada jadwal ini.</p>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <x-input-label for="nama_penyewa" value="Nama penyewa" />
                            <x-text-input id="nama_penyewa" name="nama_penyewa" type="text" class="mt-1 block w-full" :value="old('nama_penyewa')" placeholder="Nama lengkap" autocomplete="name" required maxlength="120" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="wa" value="Nomor WhatsApp (08xx atau +62, tanda + boleh dihilangkan)" />
                            <x-text-input id="wa" name="wa" type="text" inputmode="numeric" autocomplete="tel" class="mt-1 block w-full" :value="old('wa')" placeholder="6281234567890" required />
                        </div>
                        <div>
                            <x-input-label for="mulai" value="Mulai" />
                            <input type="datetime-local" id="mulai" name="mulai" value="{{ old('mulai') }}" required class="mt-1 block w-full rounded-xl border-[var(--warna-tepi)] focus:border-rentra focus:ring-rentra text-sm">
                        </div>
                        <div>
                            <x-input-label for="selesai" value="Selesai" />
                            <input type="datetime-local" id="selesai" name="selesai" value="{{ old('selesai') }}" required class="mt-1 block w-full rounded-xl border-[var(--warna-tepi)] focus:border-rentra focus:ring-rentra text-sm">
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <x-primary-button>Simpan Pemesanan</x-primary-button>
                        <a href="{{ route('pemesanan.index') }}" class="text-sm text-[var(--warna-teks-redup)] hover:text-[var(--warna-teks-redup)]">Batal</a>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>

