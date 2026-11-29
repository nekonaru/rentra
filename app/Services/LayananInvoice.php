<?php

namespace App\Services;

use App\Models\Pemesanan;
use Illuminate\Support\Facades\DB;

class LayananInvoice
{
    /**
     * Nomor invoice tahunan: INV/2026/0001. Dibuat sekali saat DP diterima.
     */
    public function hasilkan(Pemesanan $pemesanan): string
    {
        if ($pemesanan->nomor_invoice !== null) {
            return $pemesanan->nomor_invoice;
        }

        $tahun = now()->format('Y');

        return DB::transaction(function () use ($pemesanan, $tahun) {
            $terkunci = Pemesanan::whereKey($pemesanan->id)->lockForUpdate()->firstOrFail();
            if ($terkunci->nomor_invoice !== null) {
                return $terkunci->nomor_invoice;
            }

            $terakhir = Pemesanan::where('nomor_invoice', 'like', "INV/{$tahun}/%")
                ->lockForUpdate()
                ->max('nomor_invoice');

            $urutan = $terakhir !== null ? ((int) substr($terakhir, -4)) + 1 : 1;
            $nomor = sprintf('INV/%s/%04d', $tahun, $urutan);

            $terkunci->update(['nomor_invoice' => $nomor]);

            return $nomor;
        });
    }
}
