<?php

namespace App\Http\Controllers;

use App\Models\Pemesanan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function tampil(Request $request, Pemesanan $pemesanan): View
    {
        $this->authorize('kelola', $pemesanan);
        abort_if($pemesanan->nomor_invoice === null, 404, 'Invoice belum diterbitkan.');

        return view('invoice.tampil', [
            'pemesanan' => $pemesanan->load(['unit', 'rental', 'buktiDp']),
        ]);
    }
}
