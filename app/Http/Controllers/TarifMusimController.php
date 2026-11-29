<?php

namespace App\Http\Controllers;

use App\Models\TarifMusim;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TarifMusimController extends Controller
{
    public function index(Request $request): View
    {
        $rental = $request->user()->rental()->firstOrFail();

        return view('tarif-musim.index', ['musim' => $rental->tarifMusim()->latest('mulai')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rental = $request->user()->rental()->firstOrFail();

        $tervalidasi = $request->validate([
            'nama' => ['required', 'string', 'max:80'],
            'mulai' => ['required', 'date'],
            'selesai' => ['required', 'date', 'after_or_equal:mulai'],
            'tarif_per_hari' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ]);

        $rental->tarifMusim()->create($tervalidasi);

        return back()->with('status', 'Tarif musim "'.$tervalidasi['nama'].'" tersimpan.');
    }

    public function destroy(Request $request, TarifMusim $tarifMusim): RedirectResponse
    {
        abort_unless($tarifMusim->rental_id === $request->user()->rental?->id, 403);
        $tarifMusim->delete();

        return back()->with('status', 'Tarif musim dihapus.');
    }
}
