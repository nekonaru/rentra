<?php

namespace App\Services;

use App\Models\Pemesanan;
use Illuminate\Database\UniqueConstraintViolationException;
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

        // Dua penerimaan bersamaan bisa berebut urutan yang sama; indeks unik
        // nomor_invoice menolak yang kalah, jadi coba lagi dengan urutan baru.
        for ($percobaan = 1; $percobaan <= 3; $percobaan++) {
            try {
                return DB::transaction(function () use ($pemesanan, $tahun) {
                    $terkunci = Pemesanan::whereKey($pemesanan->id)->lockForUpdate()->firstOrFail();
                    if ($terkunci->nomor_invoice !== null) {
                        return $terkunci->nomor_invoice;
                    }

                    $terakhir = Pemesanan::where('nomor_invoice', 'like', "INV/{$tahun}/%")
                        ->lockForUpdate()
                        ->max('nomor_invoice');

                    $urutan = $terakhir !== null ? ((int) substr($terakhir, strrpos($terakhir, '/') + 1)) + 1 : 1;
                    $nomor = sprintf('INV/%s/%04d', $tahun, $urutan);

                    $terkunci->update(['nomor_invoice' => $nomor]);

                    return $nomor;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($percobaan === 3) {
                    throw $e;
                }
                $pemesanan->refresh();
                if ($pemesanan->nomor_invoice !== null) {
                    return $pemesanan->nomor_invoice;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat nomor invoice setelah 3 percobaan.');
    }
}
