<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div>
                <h2 class="font-semibold text-xl text-rentra-ink leading-tight">Laporan</h2>
                <p class="text-xs text-[var(--warna-teks-redup)]">Ringkasan performa rental kamu.</p>
            </div>
            <button type="button" data-print class="tombol tombol-sekunder text-xs no-print">
                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/></svg>
                Cetak laporan
            </button>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <form method="GET" action="{{ route('laporan.index') }}" class="kartu p-4 flex flex-wrap items-end gap-3 no-print">
                <div>
                    <label for="laporan-dari" class="block text-xs font-semibold">Dari tanggal</label>
                    <input type="date" id="laporan-dari" name="dari" value="{{ $dari }}" class="input mt-1">
                </div>
                <div>
                    <label for="laporan-sampai" class="block text-xs font-semibold">Sampai tanggal</label>
                    <input type="date" id="laporan-sampai" name="sampai" value="{{ $sampai }}" class="input mt-1">
                </div>
                <button type="submit" class="tombol">Terapkan</button>
                @if ($filterAktif)
                    <a href="{{ route('laporan.index') }}" class="tombol tombol-sekunder">Reset</a>
                @endif
                @error('dari') <p class="w-full text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                @error('sampai') <p class="w-full text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
            </form>

            @if ($filterAktif)
                <div class="rounded-xl bg-[var(--warna-utama-50)] border border-[var(--warna-tepi)] px-4 py-3 text-sm text-rentra flex flex-wrap items-center justify-between gap-2">
                    <span>Periode {{ \Carbon\Carbon::parse($dari)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($sampai)->translatedFormat('d M Y') }} &middot; {{ $statistik['jumlahPeriode'] }} pemesanan diakui.</span>
                    <a href="{{ route('pemesanan.ekspor', ['dari' => $dari, 'sampai' => $sampai]) }}" class="font-semibold underline">Ekspor CSV periode ini</a>
                </div>
            @endif

            <!-- Ringkasan -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-4">
                    <div class="text-xs text-[var(--warna-teks-redup)]">{{ $filterAktif ? 'Omzet periode' : 'Omzet bulan ini' }}</div>
                    <div class="mt-1 text-xl font-bold text-rentra-ink">Rp {{ number_format($filterAktif ? $statistik['omzetPeriode'] : $statistik['omzetBulanIni'], 0, ',', '.') }}</div>
                </div>
                <div class="bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-4">
                    <div class="text-xs text-[var(--warna-teks-redup)]">Rata-rata nilai sewa</div>
                    <div class="mt-1 text-xl font-bold text-rentra-ink">Rp {{ number_format($statistik['rataRataNilai'], 0, ',', '.') }}</div>
                </div>
                <div class="bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-4">
                    <div class="text-xs text-[var(--warna-teks-redup)]">DP terkumpul</div>
                    <div class="mt-1 text-xl font-bold text-status-verifikasi">Rp {{ number_format($statistik['dpTerkumpul'], 0, ',', '.') }}</div>
                </div>
                <div class="bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-4">
                    <div class="text-xs text-[var(--warna-teks-redup)]">Okupasi 30 hari</div>
                    <div class="mt-1 text-2xl font-bold text-rentra-ink">{{ $statistik['okupasi'] }}<span class="text-sm font-medium text-[var(--warna-teks-redup)]">%</span></div>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Grafik omzet 6 bulan -->
                <section class="lg:col-span-2 bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-6">
                    <h3 class="font-semibold text-rentra-ink">{{ $filterAktif ? 'Omzet periode terpilih' : 'Omzet 6 bulan terakhir' }}</h3>
                    <p class="text-xs text-[var(--warna-teks-redup)]">Dihitung dari tanggal selesai sewa (status: sedang disewa, terlambat, selesai).</p>
                    <div class="mt-6 flex items-end gap-2 sm:gap-4 h-48 border-b border-[var(--warna-tepi)] pb-2" role="img" aria-label="{{ $filterAktif ? 'Diagram batang omzet periode terpilih' : 'Diagram batang omzet 6 bulan terakhir' }}">
                        @foreach ($bulanData as $bulan)
                            @php
                                $tinggi = $bulan['omzet'] > 0 ? max(4, (int) round(($bulan['omzet'] / $maxOmzet) * 100)) : 0;
                            @endphp
                            <div class="flex-1 flex flex-col items-center gap-2 min-w-0">
                                <div class="text-[10px] font-bold text-rentra-ink whitespace-nowrap">Rp {{ number_format($bulan['omzet'] / 1000, 0, ',', '.') }}k</div>
                                <div class="w-full bg-[var(--warna-utama-50)] rounded-t-md flex items-end justify-center overflow-hidden" style="height: 100%;">
                                    <div class="w-full bg-rentra rounded-t-md transition-all" style="height: {{ $tinggi }}%"></div>
                                </div>
                                <div class="text-[10px] text-[var(--warna-teks-redup)] whitespace-nowrap">{{ $bulan['label'] }}</div>
                                <div class="text-[9px] text-[var(--warna-teks-redup)]">{{ $bulan['jumlah'] }}x</div>
                            </div>
                        @endforeach
                    </div>
                    <ul class="sr-only">
                        @foreach ($bulanData as $bulan)
                            <li>{{ $bulan['label'] }}: Rp {{ number_format($bulan['omzet'], 0, ',', '.') }}, {{ $bulan['jumlah'] }} pemesanan</li>
                        @endforeach
                    </ul>
                </section>

                <!-- Unit terlaris -->
                <section class="bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-6">
                    <h3 class="font-semibold text-rentra-ink">Unit terlaris (omzet)</h3>
                    @if ($unitTerlaris->isEmpty())
                        <p class="mt-2 text-sm text-[var(--warna-teks-redup)]">Belum ada pemesanan yang diakui.</p>
                    @else
                        <ol class="mt-4 space-y-3">
                            @foreach ($unitTerlaris as $peringkat => $baris)
                                <li class="flex items-center gap-3 text-sm">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--warna-utama-50)] text-xs font-bold text-rentra">{{ $peringkat + 1 }}</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold text-rentra-ink truncate">{{ $baris->unit->nama }}</span>
                                        <span class="block text-xs text-[var(--warna-teks-redup)]">{{ $baris->jumlah }} sewa</span>
                                    </span>
                                    <span class="text-xs font-bold text-rentra-ink whitespace-nowrap">Rp {{ number_format((float) $baris->omzet, 0, ',', '.') }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>


