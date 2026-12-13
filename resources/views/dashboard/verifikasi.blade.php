<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <h2 class="font-semibold text-xl text-rentra-ink leading-tight">Verifikasi DP</h2>
            @if (($jumlahBukti ?? 0) > 0)
                <a href="{{ route('verifikasi.bukti.ekspor') }}" class="inline-flex items-center gap-2 rounded-xl border border-rentra/30 text-rentra px-4 py-2 text-xs font-semibold hover:bg-[var(--warna-utama-50)] transition">
                    Ekspor ZIP ({{ $jumlahBukti }})
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-xl bg-[var(--warna-utama-50)] border border-[var(--warna-tepi)] text-rentra text-sm font-medium px-4 py-3">{{ session('status') }}</div>
            @endif

            <x-banner-error />

            <section class="bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-6">
                <h3 class="font-semibold text-rentra-ink">Menunggu verifikasi ({{ $menunggu->count() }})</h3>
                @if ($menunggu->isEmpty())
                    <p class="mt-2 text-sm text-[var(--warna-teks-redup)]">Belum ada bukti DP masuk. Bagikan link publik kamu supaya penyewa bisa memesan.</p>
                @else
                    <ul class="mt-4 divide-y divide-[var(--warna-tepi)]">
                        @foreach ($menunggu as $pemesanan)
                            <li class="py-4 grid gap-3 lg:grid-cols-12 lg:items-center">
                                <div class="lg:col-span-4">
                                    <p class="font-semibold text-rentra-ink">{{ $pemesanan->unit->nama }}</p>
                                    <p class="text-sm text-[var(--warna-teks-redup)]">{{ $pemesanan->nama_penyewa }} &middot; {{ \App\Support\NomorWa::formatLokal($pemesanan->wa) }}</p>
                                    <p class="text-xs text-[var(--warna-teks-redup)] mt-0.5">{{ $pemesanan->mulai->translatedFormat('d M Y H:i') }} - {{ $pemesanan->selesai->translatedFormat('d M Y H:i') }} WIB</p>
                                    <p class="text-xs font-semibold text-rentra-ink mt-1">DP Rp {{ number_format((float) $pemesanan->dp_nominal, 0, ',', '.') }} &middot; Total Rp {{ number_format((float) $pemesanan->total, 0, ',', '.') }}</p>
                                    @php
                                        $dpTerkumpul = (float) $pemesanan->buktiDp->where('status', 'diterima')->sum('nominal');
                                        $persen = (float) $pemesanan->dp_nominal > 0 ? min(100, round($dpTerkumpul / (float) $pemesanan->dp_nominal * 100)) : 0;
                                        $jamMenunggu = (int) $pemesanan->created_at->diffInHours(now());
                                        $batas = (int) (auth()->user()->rental->batas_verifikasi_jam ?? 24);
                                    @endphp
                                    <div class="mt-2">
                                        <div class="h-1.5 w-full rounded-full bg-[var(--warna-latar)] overflow-hidden">
                                            <div class="h-full bg-rentra" style="width: {{ $persen }}%"></div>
                                        </div>
                                        <p class="text-[10px] text-[var(--warna-teks-redup)] mt-0.5">DP masuk Rp {{ number_format($dpTerkumpul, 0, ',', '.') }} ({{ $persen }}%)</p>
                                    </div>
                                    <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $jamMenunggu > $batas ? 'bg-red-100 text-red-700 dark:text-red-400' : 'bg-blue-50 text-status-verifikasi' }}">
                                        Menunggu {{ $jamMenunggu }} jam{{ $jamMenunggu > $batas ? ' (lewat SLA)' : '' }}
                                    </span>
                                </div>
                                <div class="lg:col-span-3">
                                    @if ($pemesanan->jalur_bukti && in_array(strtolower(pathinfo($pemesanan->jalur_bukti, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png']))
                                        <a href="{{ route('pemesanan.bukti', $pemesanan) }}" target="_blank" rel="noopener" class="block">
                                            <img src="{{ route('pemesanan.bukti', $pemesanan) }}?sebaris=1" alt="Bukti DP {{ $pemesanan->kode }}" class="h-28 w-full object-contain rounded-lg border border-[var(--warna-tepi)] bg-[var(--warna-latar)]">
                                        </a>
                                    @else
                                        <a href="{{ route('pemesanan.bukti', $pemesanan) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 text-status-verifikasi px-4 py-3 text-xs font-semibold hover:bg-blue-100">
                                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
                                            Buka bukti (PDF)
                                        </a>
                                    @endif
                                    @if ($pemesanan->buktiDp->isNotEmpty())
                                        <div class="mt-2 space-y-1">
                                            @foreach ($pemesanan->buktiDp as $bukti)
                                                <div class="flex items-center justify-between gap-1 text-[10px]">
                                                    <span class="{{ $bukti->status === 'diterima' ? 'text-green-700 dark:text-green-400' : ($bukti->status === 'ditolak' ? 'text-red-700 dark:text-red-400' : 'text-[var(--warna-teks-redup)]') }}">
                                                        Rp {{ number_format((float) ($bukti->nominal ?? 0), 0, ',', '.') }} &middot; {{ $bukti->status }}
                                                    </span>
                                                    @if ($bukti->status === 'menunggu')
                                                        <span class="flex gap-1">
                                                            <form method="POST" action="{{ route('verifikasi.bukti', $bukti) }}">
                                                                @csrf
                                                                <input type="hidden" name="status" value="diterima">
                                                                <button type="submit" class="text-green-700 dark:text-green-400 font-bold">Terima</button>
                                                            </form>
                                                            <form method="POST" action="{{ route('verifikasi.bukti', $bukti) }}">
                                                                @csrf
                                                                <input type="hidden" name="status" value="ditolak">
                                                                <button type="submit" class="text-red-700 dark:text-red-400 font-bold">Tolak</button>
                                                            </form>
                                                        </span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                                <div class="lg:col-span-5 flex flex-col sm:flex-row gap-2">
                                    <form method="POST" action="{{ route('verifikasi.terima', $pemesanan) }}">
                                        @csrf
                                        <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl bg-rentra px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-white hover:bg-teal-800 transition">Terima</button>
                                    </form>
                                    <form method="POST" action="{{ route('verifikasi.tolak', $pemesanan) }}" class="flex-1 flex gap-2">
                                        @csrf
                                        <input type="text" name="catatan_tolak" required maxlength="500" placeholder="Alasan tolak (mis. nominal tidak sesuai)" class="min-w-0 flex-1 rounded-xl border-[var(--warna-tepi)] focus:border-status-terlambat focus:ring-status-terlambat text-xs">
                                        <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-red-200 text-red-700 dark:text-red-400 px-4 py-2.5 text-xs font-bold uppercase tracking-widest hover:bg-red-50 transition">Tolak</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-6">
                <h3 class="font-semibold text-rentra-ink">Ditahan, menunggu DP ({{ $ditahan->count() }})</h3>
                @if ($ditahan->isEmpty())
                    <p class="mt-2 text-sm text-[var(--warna-teks-redup)]">Tidak ada unit yang sedang ditahan.</p>
                @else
                    <ul class="mt-4 divide-y divide-[var(--warna-tepi)]">
                        @foreach ($ditahan as $pemesanan)
                            <li class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-sm">
                                <div>
                                    <span class="font-semibold text-rentra-ink">{{ $pemesanan->unit->nama }}</span>
                                    <span class="text-[var(--warna-teks-redup)]"> &middot; {{ $pemesanan->nama_penyewa }} &middot; {{ \App\Support\NomorWa::formatLokal($pemesanan->wa) }}</span>
                                    <span class="block text-xs text-[var(--warna-teks-redup)]">{{ $pemesanan->mulai->translatedFormat('d M Y H:i') }} - {{ $pemesanan->selesai->translatedFormat('d M Y H:i') }} WIB</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <a target="_blank" rel="noopener" href="https://wa.me/{{ $pemesanan->wa }}?text={{ rawurlencode("Halo {$pemesanan->nama_penyewa}, ini link untuk upload bukti DP pemesanan {$pemesanan->kode}: " . route('publik.pemesanan', $pemesanan->kode)) }}" class="inline-flex items-center rounded-xl bg-green-700 text-white px-3 py-1.5 text-xs font-semibold hover:bg-green-800 transition">Kirim link DP</a>
                                    <span class="text-xs font-semibold text-amber-700 dark:text-amber-400">Tahan habis {{ $pemesanan->tahan_sampai->diffForHumans() }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>







