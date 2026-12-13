<?php

namespace App\Http\Controllers;

use App\Models\Rental;
use App\Services\KalkulatorHarga;
use App\Services\LayananKetersediaan;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class PublikController extends Controller
{
    public function __construct(
        private readonly LayananKetersediaan $ketersediaan,
        private readonly KalkulatorHarga $kalkulatorHarga,
    ) {}

    public function tampil(string $slug): View
    {
        $rental = Rental::aktif()->where('slug', $slug)
            ->with(['unit' => fn ($q) => $q->where('aktif', true)->with('aturanTarif')->orderBy('nama')])
            ->firstOrFail();

        return view('publik.tampil', ['rental' => $rental]);
    }

    public function unit(Request $request, string $slug, int $unit): View
    {
        $rental = Rental::aktif()->where('slug', $slug)->firstOrFail();
        $unitModel = $rental->unit()->where('aktif', true)->with('aturanTarif')->findOrFail($unit);

        $bulan = $this->uraiBulan($request->query('bulan'));

        $fingerprint = (string) $unitModel->pemesanan()
            ->where('mulai', '<', $bulan->copy()->endOfMonth()->endOfDay())
            ->where('selesai', '>', $bulan->copy()->startOfMonth()->startOfDay())
            ->max('updated_at');
        $fingerprint .= '|'.$unitModel->blok()->max('updated_at');

        $ringkasan = Cache::remember(
            'ringkasan:'.$unitModel->id.':'.$bulan->format('Y-m').':'.md5($fingerprint),
            60,
            fn () => $this->ketersediaan->ringkasanBulan($unitModel, $bulan),
        );

        $ulasan = $unitModel->ulasan()->latest()->take(5)->get();
        $ratingRata = (float) ($unitModel->ulasan()->avg('rating') ?? 0);

        $unitLain = $rental->unit()
            ->where('aktif', true)
            ->whereKeyNot($unitModel->id)
            ->with('aturanTarif')
            ->orderBy('nama')
            ->take(4)
            ->get();

        return view('publik.unit', [
            'rental' => $rental,
            'unit' => $unitModel,
            'aturanTarif' => $unitModel->aturanTarif,
            'bulan' => $bulan,
            'ringkasan' => $ringkasan,
            'ulasan' => $ulasan,
            'ratingRata' => $ratingRata,
            'unitLain' => $unitLain,
        ]);
    }

    public function slotJam(Request $request, string $slug, int $unit): JsonResponse
    {
        $rental = Rental::aktif()->where('slug', $slug)->firstOrFail();
        $unitModel = $rental->unit()->where('aktif', true)->findOrFail($unit);

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
        ]);
        $tanggal = Carbon::parse($validated['tanggal']);
        $awal = $tanggal->copy()->startOfDay();
        $akhir = $tanggal->copy()->endOfDay();

        $sibuk = [];
        foreach ($unitModel->pemesanan()->menahanSlot()->where('mulai', '<', $akhir)->where('selesai', '>', $awal)->get(['mulai', 'selesai']) as $p) {
            for ($jam = $p->mulai->copy()->startOfHour(); $jam->lt($p->selesai); $jam->addHour()) {
                if ($jam->gte($awal) && $jam->lt($akhir)) {
                    $sibuk[] = $jam->format('H:i');
                }
            }
        }
        foreach ($unitModel->blok()->where('mulai', '<', $akhir)->where('selesai', '>', $awal)->get(['mulai', 'selesai']) as $b) {
            for ($jam = $b->mulai->copy()->startOfHour(); $jam->lt($b->selesai); $jam->addHour()) {
                if ($jam->gte($awal) && $jam->lt($akhir)) {
                    $sibuk[] = $jam->format('H:i');
                }
            }
        }

        return response()->json(['sibuk' => array_values(array_unique($sibuk))]);
    }

    public function pratinjauHarga(Request $request, string $slug, int $unit): JsonResponse
    {
        $rental = Rental::aktif()->where('slug', $slug)->firstOrFail();
        $unitModel = $rental->unit()->where('aktif', true)->with('aturanTarif')->findOrFail($unit);

        $tervalidasi = $request->validate([
            'mulai' => ['required', 'date', 'after:now'],
            'selesai' => ['required', 'date', 'after:mulai'],
        ]);

        $aturanTarif = $unitModel->aturanTarif;
        if ($aturanTarif === null) {
            throw ValidationException::withMessages(['mulai' => 'Tarif unit belum diatur.']);
        }

        $mulai = Carbon::parse($tervalidasi['mulai']);
        $selesai = Carbon::parse($tervalidasi['selesai']);

        $tarifHarian = (float) $aturanTarif->tarif_per_hari;
        $musim = $rental->tarifMusim()
            ->where('aktif', true)
            ->whereDate('mulai', '<=', $mulai)
            ->whereDate('selesai', '>=', $mulai)
            ->first();
        if ($musim !== null) {
            $tarifHarian = (float) $musim->tarif_per_hari;
        }

        $rincian = $this->kalkulatorHarga->hitung(
            $tarifHarian,
            (float) $aturanTarif->tarif_per_jam,
            $aturanTarif->minimal_sewa_jam,
            $aturanTarif->toleransi_menit,
            $mulai,
            $selesai,
            $rental->persen_dp,
            $aturanTarif->tarif_weekend !== null ? (float) $aturanTarif->tarif_weekend : null,
        );

        return response()->json([
            ...$rincian,
            'tersedia' => $this->ketersediaan->rentangTersedia($unitModel, $mulai, $selesai),
        ]);
    }

    private function uraiBulan(?string $bulan): Carbon
    {
        try {
            $parsed = $bulan !== null ? Carbon::createFromFormat('Y-m', $bulan) : Carbon::now();
        } catch (\Throwable) {
            $parsed = false;
        }

        if (! $parsed instanceof Carbon) {
            $parsed = Carbon::now();
        }

        return $parsed->startOfMonth();
    }
}
