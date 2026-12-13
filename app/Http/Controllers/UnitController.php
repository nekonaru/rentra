<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnitRequest;
use App\Models\AturanTarif;
use App\Models\FotoUnit;
use App\Models\Unit;
use App\Services\PengelolaUnit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function __construct(private readonly PengelolaUnit $pengelolaUnit) {}

    public function index(Request $request): View
    {
        $rental = $request->user()->rental()->firstOrFail();
        $q = trim((string) $request->query('q', ''));

        $unit = $rental->unit()
            ->with('aturanTarif')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('nama', 'like', "%$q%")
                    ->orWhere('kategori', 'like', "%$q%")
                    ->orWhere('merek', 'like', "%$q%");
            }))
            ->orderBy('nama')
            ->get();

        return view('unit.index', ['unit' => $unit, 'q' => $q]);
    }

    public function create(): View
    {
        return view('unit.form', ['unit' => null, 'aturanTarif' => null]);
    }

    public function store(UnitRequest $request): RedirectResponse
    {
        $rental = $request->user()->rental;

        $data = $request->safe()->only(['nama', 'kategori', 'spesifikasi', 'merek', 'tahun', 'kode_internal', 'aktif', 'tarif_per_hari', 'tarif_per_jam', 'tarif_weekend', 'minimal_sewa_jam', 'toleransi_menit']);
        $data['aktif'] = $request->boolean('aktif', true);

        $unit = $this->pengelolaUnit->buat($rental->id, $data, $request->file('foto'), $request->file('foto_tambahan') ?? []);

        $this->catatAktivitas($rental->id, 'Menambah unit', $unit->nama);

        return redirect()->route('unit.index')
            ->with('status', 'Unit "'.$unit->nama.'" berhasil ditambahkan.');
    }

    public function edit(Unit $unit): View
    {
        $this->authorize('update', $unit);

        return view('unit.form', [
            'unit' => $unit->load(['aturanTarif', 'foto']),
            'aturanTarif' => $unit->aturanTarif,
        ]);
    }

    public function update(UnitRequest $request, Unit $unit): RedirectResponse
    {
        $this->authorize('update', $unit);

        $data = $request->safe()->only(['nama', 'kategori', 'spesifikasi', 'merek', 'tahun', 'kode_internal', 'aktif', 'hapus_foto', 'tarif_per_hari', 'tarif_per_jam', 'tarif_weekend', 'minimal_sewa_jam', 'toleransi_menit']);
        $data['aktif'] = $request->boolean('aktif', false);

        $this->pengelolaUnit->perbarui($unit, $data, $request->file('foto'), $request->file('foto_tambahan') ?? []);

        return redirect()->route('unit.index')
            ->with('status', 'Unit "'.$unit->nama.'" berhasil diperbarui.');
    }

    public function destroy(Request $request, Unit $unit): RedirectResponse
    {
        $this->authorize('delete', $unit);

        if ($unit->pemesanan()->exists()) {
            return redirect()->route('unit.index')
                ->with('error', 'Unit ini punya riwayat pemesanan. Nonaktifkan saja, jangan hapus.');
        }

        $this->pengelolaUnit->hapusBerkasUnit($unit);
        $unit->delete();

        return redirect()->route('unit.index')
            ->with('status', 'Unit berhasil dihapus.');
    }

    public function aksiMassal(Request $request): RedirectResponse
    {
        $rental = $request->user()->rental()->firstOrFail();
        $tervalidasi = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'aksi' => ['required', 'in:aktifkan,nonaktifkan'],
        ]);

        $unit = $rental->unit()->whereIn('id', $tervalidasi['ids'])->get();
        abort_if($unit->isEmpty(), 404);

        $status = $tervalidasi['aksi'] === 'aktifkan';
        $rental->unit()->whereIn('id', $unit->pluck('id'))->update(['aktif' => $status]);

        $this->catatAktivitas($rental->id, 'Aksi massal unit', count($unit).' unit '.($status ? 'diaktifkan' : 'dinonaktifkan'));

        return back()->with('status', count($unit).' unit berhasil '.($status ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function tarifMassal(Request $request): View
    {
        $rental = $request->user()->rental()->firstOrFail();

        return view('unit.tarif-massal', ['unit' => $rental->unit()->with('aturanTarif')->orderBy('nama')->get()]);
    }

    public function simpanTarifMassal(Request $request): RedirectResponse
    {
        $rental = $request->user()->rental()->firstOrFail();
        $tervalidasi = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'tarif_per_hari' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'tarif_per_jam' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ]);

        $unit = $rental->unit()->whereIn('id', $tervalidasi['ids'])->get();
        abort_if($unit->isEmpty(), 404);

        foreach ($unit as $item) {
            AturanTarif::updateOrCreate(['unit_id' => $item->id], [
                'tarif_per_hari' => $tervalidasi['tarif_per_hari'],
                'tarif_per_jam' => $tervalidasi['tarif_per_jam'],
            ]);
        }

        $this->catatAktivitas($rental->id, 'Tarif massal', count($unit).' unit diperbarui');

        return back()->with('status', 'Tarif '.count($unit).' unit berhasil diperbarui.');
    }

    public function urutanFoto(Request $request, FotoUnit $foto): RedirectResponse
    {
        $this->authorize('update', $foto->unit);

        $tervalidasi = $request->validate([
            'arah' => ['required', 'in:naik,turun'],
        ]);

        $tetangga = $foto->unit->foto()
            ->when($tervalidasi['arah'] === 'naik', fn ($q) => $q->where('urutan', '<', $foto->urutan)->orderByDesc('urutan'))
            ->when($tervalidasi['arah'] === 'turun', fn ($q) => $q->where('urutan', '>', $foto->urutan)->orderBy('urutan'))
            ->first();

        if ($tetangga !== null) {
            $sementara = $foto->urutan;
            $foto->update(['urutan' => $tetangga->urutan]);
            $tetangga->update(['urutan' => $sementara]);
        }

        return back()->with('status', 'Urutan foto diperbarui.');
    }

    public function gantiAktif(Request $request, Unit $unit): RedirectResponse
    {
        $this->authorize('update', $unit);

        $unit->update(['aktif' => ! $unit->aktif]);

        $this->catatAktivitas($unit->rental_id, $unit->aktif ? 'Mengaktifkan unit' : 'Menonaktifkan unit', $unit->nama);

        return back()->with('status', $unit->aktif ? 'Unit diaktifkan.' : 'Unit dinonaktifkan.');
    }
}
