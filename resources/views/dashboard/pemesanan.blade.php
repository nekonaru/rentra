<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <h2 class="font-semibold text-xl text-rentra-ink leading-tight">Pemesanan</h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('pemesanan.tambah') }}" class="inline-flex items-center gap-2 rounded-xl bg-rentra-accent px-4 py-2 text-xs font-bold uppercase tracking-widest text-[#0b1f24] hover:bg-amber-400 transition">Tambah manual</a>
                <a href="{{ route('pemesanan.ekspor') }}" class="inline-flex items-center gap-2 rounded-xl border border-rentra/30 text-rentra px-4 py-2 text-xs font-semibold hover:bg-[var(--warna-utama-50)] transition">
                    Ekspor CSV
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (request('hari'))
                <div class="mb-4 rounded-xl bg-[var(--warna-utama-50)] border border-[var(--warna-tepi)] px-4 py-3 text-sm text-rentra flex items-center justify-between">
                    <span>Menampilkan pemesanan untuk {{ \Carbon\Carbon::parse(request('hari'))->translatedFormat('d F Y') }}</span>
                    <a href="{{ route('pemesanan.index') }}" class="font-semibold underline">Hapus filter</a>
                </div>
            @endif

            <form method="GET" action="{{ route('pemesanan.index') }}" role="search" class="flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama penyewa atau kode pemesanan..." aria-label="Cari nama penyewa atau kode pemesanan" class="input flex-1">
                <button type="submit" class="tombol tombol-sekunder">Cari</button>
                @if (request('q'))
                    <a href="{{ route('pemesanan.index') }}" class="tombol tombol-sekunder">Reset</a>
                @endif
            </form>

            @if ($errors->any())
                <div class="rounded-xl bg-red-50 border border-red-100 text-red-700 dark:text-red-400 text-sm px-4 py-3" role="alert">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (session('status'))
                <div class="rounded-xl bg-[var(--warna-utama-50)] border border-[var(--warna-tepi)] text-rentra text-sm font-medium px-4 py-3">{{ session('status') }}</div>
            @endif

            <section class="bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-6">
                <h3 class="font-semibold text-rentra-ink">Sedang berjalan ({{ $berjalan->count() }})</h3>
                @if ($berjalan->isEmpty())
                    <p class="mt-2 text-sm text-[var(--warna-teks-redup)]">Belum ada pemesanan terkonfirmasi atau berjalan.</p>
                @else
                    <ul class="mt-4 divide-y divide-[var(--warna-tepi)]">
                        @foreach ($berjalan as $pemesanan)
                            <li class="py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                                <div class="text-sm">
                                    <span class="inline-flex items-center gap-2 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase text-white align-middle" style="background-color: {{ $pemesanan->status->warna() }}">{{ $pemesanan->status->label() }}</span>
                                    <p class="mt-1 font-semibold text-rentra-ink">{{ $pemesanan->unit->nama }}</p>
                                    <p class="text-[var(--warna-teks-redup)]">{{ $pemesanan->nama_penyewa }} &middot; <a href="https://wa.me/{{ $pemesanan->wa }}" target="_blank" rel="noopener" class="inline-block py-1 text-rentra hover:underline">{{ \App\Support\NomorWa::formatLokal($pemesanan->wa) }}</a></p>
                                    <p class="text-xs text-[var(--warna-teks-redup)]">{{ $pemesanan->mulai->translatedFormat('d M Y H:i') }} - {{ $pemesanan->selesai->translatedFormat('d M Y H:i') }} WIB</p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('pemesanan.cetak', $pemesanan) }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-xl border border-[var(--warna-tepi)] text-[var(--warna-teks-redup)] px-4 py-2 text-xs font-semibold hover:bg-[var(--warna-latar)] transition">Cetak</a>
                                    @if ($pemesanan->nomor_invoice)
                                        <a href="{{ route('invoice.tampil', $pemesanan) }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-xl border border-rentra/30 text-rentra px-4 py-2 text-xs font-semibold hover:bg-[var(--warna-utama-50)] transition">Invoice {{ $pemesanan->nomor_invoice }}</a>
                                    @endif
                                    @if ($pemesanan->status === \App\Enums\StatusPemesanan::Terkonfirmasi)
                                        <form method="POST" action="{{ route('pemesanan.serah-terima', $pemesanan) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            @foreach (['Unit lengkap', 'Baterai', 'Charger', 'Tas', 'Aksesoris'] as $item)
                                                <label class="flex items-center gap-1 text-[11px] text-[var(--warna-teks-redup)]">
                                                    <input type="checkbox" name="checklist[]" value="{{ $item }}" class="rounded"> {{ $item }}
                                                </label>
                                            @endforeach
                                            <button type="submit" class="inline-flex items-center rounded-xl bg-rentra px-4 py-2 text-xs font-bold uppercase tracking-widest text-white hover:bg-teal-800 transition">Serah terima</button>
                                        </form>
                                    @endif
                                    @if (in_array($pemesanan->status, [\App\Enums\StatusPemesanan::SedangDisewa, \App\Enums\StatusPemesanan::Terlambat], true))
                                        <form method="POST" action="{{ route('pemesanan.selesai', $pemesanan) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            @foreach (['Kembali lengkap', 'Baterai', 'Charger', 'Tas', 'Tidak ada kerusakan'] as $item)
                                                <label class="flex items-center gap-1 text-[11px] text-[var(--warna-teks-redup)]">
                                                    <input type="checkbox" name="checklist[]" value="{{ $item }}" class="rounded"> {{ $item }}
                                                </label>
                                            @endforeach
                                            <button type="submit" class="inline-flex items-center rounded-xl bg-green-700 px-4 py-2 text-xs font-bold uppercase tracking-widest text-white hover:bg-green-800 transition">Unit kembali</button>
                                        </form>
                                    @endif
                                    @if ($pemesanan->status === \App\Enums\StatusPemesanan::Terkonfirmasi)
                                        <x-konfirmasi :action="route('pemesanan.batal', $pemesanan)" label="Batalkan" pesan="Batalkan pemesanan ini?" kelas="inline-flex items-center rounded-xl border border-red-200 text-red-700 dark:text-red-400 px-4 py-2 text-xs font-bold uppercase tracking-widest hover:bg-red-50 transition" />
                                    @endif
                                </div>

                                <div class="mt-3 pt-3 border-t border-[var(--warna-tepi)] flex flex-wrap items-end gap-2" x-data="{ buka: false }">
                                    <button type="button" @click="buka = !buka" :aria-expanded="buka.toString()" aria-controls="panel-reschedule-{{ $pemesanan->id }}" class="py-1.5 text-xs font-semibold text-rentra hover:underline" x-text="buka ? 'Tutup' : 'Ubah jadwal'">Ubah jadwal</button>
                                    @if ((float) $pemesanan->denda_nominal > 0)
                                        <form method="POST" action="{{ route('pemesanan.denda-lunas', $pemesanan) }}">
                                            @csrf
                                            <button type="submit" class="py-1.5 text-xs font-semibold {{ $pemesanan->denda_lunas ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }} hover:underline">Denda {{ $pemesanan->denda_lunas ? 'lunas' : 'belum lunas' }}</button>
                                        </form>
                                    @endif
                                    @if ($pemesanan->status === \App\Enums\StatusPemesanan::Ditahan && $pemesanan->perpanjangan_hold < 3)
                                        <form method="POST" action="{{ route('pemesanan.perpanjang-hold', $pemesanan) }}">
                                            @csrf
                                            <button type="submit" class="py-1.5 text-xs font-semibold text-amber-700 dark:text-amber-400 hover:underline">Perpanjang hold ({{ $pemesanan->perpanjangan_hold }}/3)</button>
                                        </form>
                                    @endif
                                    <div x-show="buka" id="panel-reschedule-{{ $pemesanan->id }}" :aria-hidden="(! buka).toString()" class="w-full flex flex-wrap items-end gap-2 mt-2">
                                        <form method="POST" action="{{ route('pemesanan.reschedule', $pemesanan) }}" class="flex flex-wrap items-end gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <label class="text-[11px] text-[var(--warna-teks-redup)]">Mulai<input type="datetime-local" name="mulai" value="{{ $pemesanan->mulai->format('Y-m-d\TH:i') }}" class="input mt-1 text-xs" required></label>
                                            <label class="text-[11px] text-[var(--warna-teks-redup)]">Selesai<input type="datetime-local" name="selesai" value="{{ $pemesanan->selesai->format('Y-m-d\TH:i') }}" class="input mt-1 text-xs" required></label>
                                            <button type="submit" class="tombol tombol-sekunder text-xs">Simpan jadwal</button>
                                        </form>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-6">
                <h3 class="font-semibold text-rentra-ink">Riwayat terakhir ({{ $riwayat->count() }})</h3>
                @if ($riwayat->isEmpty())
                    <p class="mt-2 text-sm text-[var(--warna-teks-redup)]">Belum ada riwayat.</p>
                @else
                    <ul class="mt-4 divide-y divide-[var(--warna-tepi)]">
                        @foreach ($riwayat as $pemesanan)
                            <li class="py-3 flex items-center justify-between gap-3 text-sm">
                                <div>
                                    <span class="font-semibold text-rentra-ink">{{ $pemesanan->unit->nama }}</span>
                                    <span class="text-[var(--warna-teks-redup)]"> &middot; {{ $pemesanan->nama_penyewa }}</span>
                                    <span class="block text-xs text-[var(--warna-teks-redup)]">{{ $pemesanan->mulai->translatedFormat('d M Y') }} &middot; {{ $pemesanan->kode }}</span>
                                </div>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-bold uppercase text-white" style="background-color: {{ $pemesanan->status->warna() }}">{{ $pemesanan->status->label() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>











