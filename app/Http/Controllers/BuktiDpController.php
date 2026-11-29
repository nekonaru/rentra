<?php

namespace App\Http\Controllers;

use App\Models\BuktiDp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BuktiDpController extends Controller
{
    public function verifikasi(Request $request, BuktiDp $buktiDp): RedirectResponse
    {
        $rental = $request->user()->rental()->firstOrFail();
        abort_unless($buktiDp->pemesanan->rental_id === $rental->id, 403);

        $tervalidasi = $request->validate([
            'status' => ['required', 'in:diterima,ditolak'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $buktiDp->update([
            'status' => $tervalidasi['status'],
            'catatan' => $tervalidasi['catatan'] ?? null,
        ]);

        $this->catatAktivitas($rental->id, 'Verifikasi bukti DP', $buktiDp->pemesanan->kode.' '.$tervalidasi['status']);

        return back()->with('status', 'Bukti DP '.$tervalidasi['status'].'.');
    }
}
