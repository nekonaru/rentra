<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $pemesanan->nomor_invoice }} - {{ $pemesanan->rental->nama }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            @media print { .no-print { display: none !important; } body { background: #fff !important; } }
        </style>
    </head>
    <body class="font-sans antialiased bg-rentra-bg text-rentra-ink">
        <div class="max-w-2xl mx-auto my-8 p-6 bg-white rounded-xl shadow-sm">
            <div class="no-print mb-4 flex justify-end gap-2">
                <button type="button" data-print class="tombol tombol-utama text-xs">Cetak invoice</button>
            </div>

            <div class="flex items-start justify-between gap-4 border-b-2 border-rentra pb-4">
                <div>
                    <div class="text-rentra font-bold text-xl tracking-tight">rentra</div>
                    <div class="text-xs text-gray-500">{{ $pemesanan->rental->nama }}</div>
                    @if ($pemesanan->rental->alamat)
                        <div class="text-xs text-gray-500 mt-1">{{ $pemesanan->rental->alamat }}</div>
                    @endif
                </div>
                <div class="text-right">
                    <div class="text-xs text-gray-500 uppercase tracking-wide">Invoice</div>
                    <div class="font-bold text-lg">{{ $pemesanan->nomor_invoice }}</div>
                    <div class="text-xs text-gray-500">{{ $pemesanan->updated_at->translatedFormat('d F Y') }}</div>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4 mt-5 text-sm">
                <div>
                    <div class="text-xs text-gray-500 uppercase">Ditagihkan</div>
                    <div class="font-semibold">{{ $pemesanan->nama_penyewa }}</div>
                    <div class="text-gray-600">{{ $pemesanan->wa }}</div>
                </div>
                <div>
                    <div class="text-xs text-gray-500 uppercase">Kode pemesanan</div>
                    <div class="font-bold tracking-widest">{{ $pemesanan->kode }}</div>
                    @if ($pemesanan->kode_group)
                        <div class="text-xs text-gray-500">Grup: {{ $pemesanan->kode_group }}</div>
                    @endif
                </div>
            </div>

            <table class="w-full text-sm mt-6">
                <thead><tr class="border-b border-gray-200 text-left"><th class="py-2">Keterangan</th><th class="py-2 text-right">Jumlah</th></tr></thead>
                <tbody>
                    <tr class="border-b border-gray-100">
                        <td class="py-2">Sewa {{ $pemesanan->unit->nama }}<div class="text-xs text-gray-500">{{ $pemesanan->mulai->translatedFormat('d M Y H:i') }} - {{ $pemesanan->selesai->translatedFormat('d M Y H:i') }} WIB</div></td>
                        <td class="py-2 text-right">Rp {{ number_format((float) $pemesanan->total + (float) $pemesanan->diskon_nominal, 0, ',', '.') }}</td>
                    </tr>
                    @if ((float) $pemesanan->diskon_nominal > 0)
                        <tr class="border-b border-gray-100">
                            <td class="py-2 text-green-700 dark:text-green-400">Diskon {{ $pemesanan->kode_promo }}</td>
                            <td class="py-2 text-right text-green-700 dark:text-green-400">- Rp {{ number_format((float) $pemesanan->diskon_nominal, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    @if ((float) $pemesanan->denda_nominal > 0)
                        <tr>
                            <td class="py-2 text-status-terlambat">Denda keterlambatan {{ $pemesanan->denda_lunas ? '(lunas)' : '(belum lunas)' }}</td>
                            <td class="py-2 text-right text-status-terlambat">Rp {{ number_format((float) $pemesanan->denda_nominal, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                </tbody>
                <tfoot>
                    <tr><td class="pt-3 font-bold">Total</td><td class="pt-3 text-right font-bold">Rp {{ number_format((float) $pemesanan->total, 0, ',', '.') }}</td></tr>
                    <tr><td class="font-semibold text-rentra">DP ({{ $pemesanan->rental->persen_dp }}%)</td><td class="text-right font-semibold text-rentra">Rp {{ number_format((float) $pemesanan->dp_nominal, 0, ',', '.') }}</td></tr>
                </tfoot>
            </table>

            @if ($pemesanan->rental->info_rekening)
                <div class="mt-6 rounded-lg bg-teal-50 p-4 text-sm">
                    <div class="font-semibold text-rentra">Pembayaran DP ke:</div>
                    <div class="whitespace-pre-line">{{ $pemesanan->rental->info_rekening }}</div>
                </div>
            @endif

            <div class="mt-6 pt-4 border-t border-gray-200 text-xs text-gray-500 text-center">
                Dibuat dengan Rentra &middot; {{ $pemesanan->updated_at->translatedFormat('d F Y H:i') }} WIB
            </div>
        </div>
    </body>
</html>

