<?php

namespace App\Services;

use App\Models\RiwayatStatus;

class PencatatStatus
{
    public function catat(int $pemesananId, string $status, ?string $keterangan = null): void
    {
        RiwayatStatus::create([
            'pemesanan_id' => $pemesananId,
            'status' => $status,
            'keterangan' => $keterangan,
            'user_id' => auth()->id(),
        ]);
    }
}
