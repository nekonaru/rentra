<x-layouts.admin>
    <h1 class="text-xl font-bold text-white">Kesehatan Sistem</h1>

    <div class="grid sm:grid-cols-3 gap-3 mt-6">
        <div class="bg-white/5 border border-white/10 rounded-xl p-4">
            <div class="text-xs text-white/50 uppercase">Job tertunda</div>
            <div class="mt-1 text-2xl font-bold text-white">{{ $tertanunda }}</div>
            <p class="text-[11px] text-white/60 mt-1">Jalankan `php artisan queue:work` bila lebih dari 0.</p>
        </div>
        <div class="bg-white/5 border border-white/10 rounded-xl p-4">
            <div class="text-xs text-white/50 uppercase">Job gagal</div>
            <div class="mt-1 text-2xl font-bold {{ $gagal > 0 ? 'text-red-300' : 'text-white' }}">{{ $gagal }}</div>
            <p class="text-[11px] text-white/60 mt-1">Periksa `php artisan queue:failed`.</p>
        </div>
        <div class="bg-white/5 border border-white/10 rounded-xl p-4">
            <div class="text-xs text-white/50 uppercase">Sweep terakhir</div>
            <div class="mt-1 text-sm font-bold text-white">{{ $sweepTerakhir ?? 'Belum tercatat' }}</div>
            <p class="text-[11px] text-white/60 mt-1">Scheduler `pemesanan:sapu` tiap menit.</p>
        </div>
    </div>

    <div class="mt-6 bg-white/5 border border-white/10 rounded-xl p-5">
        <h2 class="font-semibold text-white">Perintah penting</h2>
        <ul class="mt-3 space-y-2 text-sm text-white/70">
            <li><code class="text-teal-300">php artisan queue:work</code> untuk memproses email antrean.</li>
            <li><code class="text-teal-300">php artisan schedule:work</code> untuk development, atau Task Scheduler untuk produksi lokal.</li>
            <li><code class="text-teal-300">php artisan rentra:backup</code> untuk backup database dan bukti DP.</li>
        </ul>
    </div>
</x-layouts.admin>

