<?php

namespace App\Http\Controllers;

use App\Enums\StatusPemesanan;
use App\Models\Rental;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $rental = $request->user()->rental()->firstOrFail();

        $tervalidasi = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari', function (string $atribut, mixed $nilai, \Closure $gagal) use ($request): void {
                if ($nilai !== null && $request->input('dari') !== null
                    && abs(Carbon::parse($nilai)->diffInMonths(Carbon::parse($request->input('dari')))) > 23) {
                    $gagal('Rentang laporan maksimal 24 bulan.');
                }
            }],
        ]);

        $filterAktif = filled($tervalidasi['dari'] ?? null) && filled($tervalidasi['sampai'] ?? null);
        $awalPeriode = $filterAktif ? Carbon::parse($tervalidasi['dari'])->startOfDay() : null;
        $akhirPeriode = $filterAktif ? Carbon::parse($tervalidasi['sampai'])->endOfDay() : null;

        $statusDiakui = [
            StatusPemesanan::Selesai->value,
            StatusPemesanan::SedangDisewa->value,
            StatusPemesanan::Terlambat->value,
        ];

        // Omzet per bulan, dihitung di PHP supaya jalan di MySQL maupun SQLite (test).
        $selesaiRows = $rental->pemesanan()
            ->whereIn('status', $statusDiakui)
            ->when($filterAktif, fn ($q) => $q->whereBetween('selesai', [$awalPeriode, $akhirPeriode]))
            ->when(! $filterAktif, fn ($q) => $q->where('selesai', '>=', now()->subMonths(5)->startOfMonth()))
            ->get(['selesai', 'total']);

        $perBulan = $selesaiRows
            ->groupBy(fn ($p) => $p->selesai->format('Y-m'))
            ->map(fn ($rows) => ['omzet' => (float) $rows->sum('total'), 'jumlah' => $rows->count()])
            ->all();

        $bulanRentang = collect();
        if ($filterAktif) {
            $cursor = $awalPeriode->copy()->startOfMonth();
            while ($cursor->lte($akhirPeriode)) {
                $bulanRentang->push($cursor->copy());
                $cursor->addMonth();
            }
        } else {
            $bulanRentang = collect(range(5, 0))->map(fn (int $mundur) => now()->subMonths($mundur));
        }

        $bulanData = $bulanRentang->map(function (Carbon $bulan) use ($perBulan) {
            $key = $bulan->format('Y-m');
            $row = $perBulan[$key] ?? ['omzet' => 0.0, 'jumlah' => 0];

            return [
                'label' => $bulan->translatedFormat('M Y'),
                'omzet' => $row['omzet'],
                'jumlah' => $row['jumlah'],
            ];
        });

        $maxOmzet = max(1.0, (float) $bulanData->max('omzet'));

        // Okupasi 30 hari terakhir: menit terpakai / (unit aktif x 30 hari).
        $unitAktif = $rental->unit()->where('aktif', true)->count();
        $windowAwal = now()->subDays(30);
        $terpakaiMenit = $this->menitTerpakai($rental, $windowAwal, now());
        $okupasi = $unitAktif > 0 ? min(100.0, round($terpakaiMenit / ($unitAktif * 30 * 1440) * 100, 1)) : 0.0;

        $unitTerlaris = $rental->pemesanan()
            ->whereIn('status', $statusDiakui)
            ->when($filterAktif, fn ($q) => $q->whereBetween('selesai', [$awalPeriode, $akhirPeriode]))
            ->selectRaw('unit_id, SUM(total) as omzet, COUNT(*) as jumlah')
            ->groupBy('unit_id')
            ->orderByDesc('omzet')
            ->with('unit')
            ->take(5)
            ->get();

        $statistik = [
            'omzetBulanIni' => (float) $rental->pemesanan()
                ->whereIn('status', $statusDiakui)
                ->whereMonth('selesai', now()->month)
                ->whereYear('selesai', now()->year)
                ->sum('total'),
            'rataRataNilai' => (float) $rental->pemesanan()->whereIn('status', $statusDiakui)->avg('total'),
            'dpTerkumpul' => (float) $rental->pemesanan()
                ->whereIn('status', [
                    StatusPemesanan::Terkonfirmasi->value,
                    StatusPemesanan::SedangDisewa->value,
                    StatusPemesanan::Selesai->value,
                    StatusPemesanan::Terlambat->value,
                ])
                ->sum('dp_nominal'),
            'okupasi' => $okupasi,
            'omzetPeriode' => $filterAktif ? (float) $rental->pemesanan()
                ->whereIn('status', $statusDiakui)
                ->whereBetween('selesai', [$awalPeriode, $akhirPeriode])
                ->sum('total') : 0.0,
            'jumlahPeriode' => $filterAktif ? $rental->pemesanan()
                ->whereIn('status', $statusDiakui)
                ->whereBetween('selesai', [$awalPeriode, $akhirPeriode])
                ->count() : 0,
        ];

        return view('dashboard.laporan', [
            'rental' => $rental,
            'bulanData' => $bulanData,
            'maxOmzet' => $maxOmzet,
            'unitTerlaris' => $unitTerlaris,
            'statistik' => $statistik,
            'filterAktif' => $filterAktif,
            'dari' => $tervalidasi['dari'] ?? null,
            'sampai' => $tervalidasi['sampai'] ?? null,
        ]);
    }

    private function menitTerpakai(Rental $rental, Carbon $awal, Carbon $akhir): int
    {
        $interval = $rental->pemesanan()
            ->menahanSlot()
            ->where('mulai', '<', $akhir)
            ->where('selesai', '>', $awal)
            ->get(['mulai', 'selesai'])
            ->map(fn ($p) => [Carbon::parse($p->mulai), Carbon::parse($p->selesai)]);

        $total = 0;
        foreach ($interval as [$mulai, $selesai]) {
            $dari = $mulai->greaterThan($awal) ? $mulai : $awal;
            $hingga = $selesai->lessThan($akhir) ? $selesai : $akhir;
            if ($dari->lt($hingga)) {
                $total += $dari->diffInMinutes($hingga);
            }
        }

        return $total;
    }
}
