<?php

namespace App\Http\Controllers;

use App\Enums\StatusPemesanan;
use App\Exceptions\SlotTumpangTindihException;
use App\Models\Pemesanan;
use App\Services\KalkulatorHarga;
use App\Services\LayananPemesanan;
use App\Services\PencatatStatus;
use App\Support\NomorWa;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PemesananController extends Controller
{
    public function __construct(private readonly LayananPemesanan $layananPemesanan) {}

    public function index(Request $request): View
    {
        $rental = $request->user()->rental()->firstOrFail();

        $berjalan = $rental->pemesanan()
            ->with('unit')
            ->whereIn('status', [
                StatusPemesanan::Terkonfirmasi->value,
                StatusPemesanan::SedangDisewa->value,
                StatusPemesanan::Terlambat->value,
            ])
            ->when($request->query('hari'), fn ($q, $hari) => $q->whereDate('mulai', '<=', $hari)->whereDate('selesai', '>=', $hari))
            ->when($request->query('q'), fn ($q, $kata) => $q->where(fn ($qq) => $qq->where('nama_penyewa', 'like', "%{$kata}%")->orWhere('kode', 'like', "%{$kata}%")))
            ->orderBy('mulai')
            ->get();

        $riwayat = $rental->pemesanan()
            ->with('unit')
            ->when($request->query('q'), fn ($q, $kata) => $q->where(fn ($qq) => $qq->where('nama_penyewa', 'like', "%{$kata}%")->orWhere('kode', 'like', "%{$kata}%")))
            ->whereIn('status', [
                StatusPemesanan::Selesai->value,
                StatusPemesanan::Kedaluwarsa->value,
                StatusPemesanan::Dibatalkan->value,
            ])
            ->latest('updated_at')
            ->limit(20)
            ->get();

        return view('dashboard.pemesanan', [
            'berjalan' => $berjalan,
            'riwayat' => $riwayat,
        ]);
    }

    public function tampilTambah(Request $request): View
    {
        $rental = $request->user()->rental()->firstOrFail();

        return view('dashboard.pemesanan-tambah', [
            'unit' => $rental->unit()->where('aktif', true)->with('aturanTarif')->orderBy('nama')->get(),
        ]);
    }

    public function tambah(Request $request): RedirectResponse
    {
        $rental = $request->user()->rental()->firstOrFail();

        $request->merge(['wa' => NomorWa::normalisasi($request->input('wa'))]);

        $tervalidasi = $request->validate([
            'unit_id' => ['required_without:unit_ids', 'integer'],
            'unit_ids' => ['nullable', 'array', 'min:1'],
            'unit_ids.*' => ['integer'],
            'nama_penyewa' => ['required', 'string', 'max:120'],
            'wa' => ['required', 'regex:/^62[0-9]{8,14}$/'],
            'mulai' => ['required', 'date'],
            'selesai' => ['required', 'date', 'after:mulai'],
        ], [
            'wa.regex' => 'Nomor WhatsApp tidak valid. Isi dengan nomor HP Indonesia yang aktif.',
        ]);

        $unitIds = $tervalidasi['unit_ids'] ?? [$tervalidasi['unit_id']];
        $units = $rental->unit()->where('aktif', true)->whereIn('id', $unitIds)->get();
        abort_if($units->isEmpty(), 404);

        try {
            $kodeGroup = count($units) > 1 ? strtoupper(Str::random(10)) : null;
            $pemesanan = DB::transaction(function () use ($rental, $units, $tervalidasi, $kodeGroup) {
                $terakhir = null;
                foreach ($units as $item) {
                    $terakhir = $this->layananPemesanan->buat($rental, $item, $tervalidasi, StatusPemesanan::Terkonfirmasi);
                    if ($kodeGroup !== null) {
                        $terakhir->update(['kode_group' => $kodeGroup]);
                    }
                }

                return $terakhir;
            });
        } catch (SlotTumpangTindihException $e) {
            return back()->withInput()->withErrors(['mulai' => $e->getMessage()]);
        }

        return redirect()->route('pemesanan.index')
            ->with('status', 'Pemesanan '.$pemesanan->kode.' dibuat dan langsung dikonfirmasi.');
    }

    public function cetak(Request $request, Pemesanan $pemesanan): View
    {
        $this->authorize('kelola', $pemesanan);

        return view('dashboard.cetak', [
            'pemesanan' => $pemesanan->load(['unit', 'rental']),
        ]);
    }

    private function csvAman(string $value): string
    {
        // Cegah formula injection saat dibuka di Excel/LibreOffice.
        if (preg_match('/^[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    public function ekspor(Request $request): StreamedResponse
    {
        $rental = $request->user()->rental()->firstOrFail();

        $tervalidasi = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $kueri = $rental->pemesanan()->with('unit')
            ->when(filled($tervalidasi['dari'] ?? null), fn ($q) => $q->where('mulai', '>=', Carbon::parse($tervalidasi['dari'])->startOfDay()))
            ->when(filled($tervalidasi['sampai'] ?? null), fn ($q) => $q->where('mulai', '<=', Carbon::parse($tervalidasi['sampai'])->endOfDay()))
            ->orderBy('mulai');

        $filename = filled($tervalidasi['dari'] ?? null) && filled($tervalidasi['sampai'] ?? null)
            ? 'pemesanan-'.$tervalidasi['dari'].'-'.$tervalidasi['sampai'].'.csv'
            : 'pemesanan-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($kueri) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, ['Kode', 'Unit', 'Penyewa', 'WA', 'Mulai', 'Selesai', 'Total', 'DP', 'Status'], ';');

            $kueri->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $p) {
                    fputcsv($out, [
                        $this->csvAman($p->kode),
                        $this->csvAman($p->unit->nama),
                        $this->csvAman($p->nama_penyewa),
                        $this->csvAman($p->wa),
                        $this->csvAman($p->mulai->format('Y-m-d H:i')),
                        $this->csvAman($p->selesai->format('Y-m-d H:i')),
                        $this->csvAman(number_format((float) $p->total, 2, ',', '')),
                        $this->csvAman(number_format((float) $p->dp_nominal, 2, ',', '')),
                        $this->csvAman($p->status->label()),
                    ], ';');
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function serahTerima(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $this->authorize('kelola', $pemesanan);

        abort_unless($pemesanan->status === StatusPemesanan::Terkonfirmasi, 422);

        $checklist = $request->validate([
            'checklist' => ['nullable', 'array'],
            'checklist.*' => ['string', 'max:120'],
        ]);

        $pemesanan->update([
            'status' => StatusPemesanan::SedangDisewa,
            'checklist_keluar' => $checklist['checklist'] ?? [],
        ]);

        $this->catatAktivitas($pemesanan->rental_id, 'Serah terima unit', $pemesanan->kode);
        app(PencatatStatus::class)->catat($pemesanan->id, StatusPemesanan::SedangDisewa->value, 'Unit diserahkan');

        return back()->with('status', 'Pemesanan '.$pemesanan->kode.' ditandai sedang disewa.');
    }

    public function selesai(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $this->authorize('kelola', $pemesanan);

        abort_unless(in_array($pemesanan->status, [StatusPemesanan::SedangDisewa, StatusPemesanan::Terlambat], true), 422);

        $kalkulator = app(KalkulatorHarga::class);
        $rental = $request->user()->rental;
        $denda = $kalkulator->denda(
            (float) $rental->denda_per_jam,
            (float) $rental->denda_maks,
            $pemesanan->selesai,
            now(),
        );

        $checklist = $request->validate([
            'checklist' => ['nullable', 'array'],
            'checklist.*' => ['string', 'max:120'],
        ]);

        $pemesanan->update([
            'status' => StatusPemesanan::Selesai,
            'denda_nominal' => $denda,
            'checklist_kembali' => $checklist['checklist'] ?? [],
        ]);
        app(PencatatStatus::class)->catat($pemesanan->id, StatusPemesanan::Selesai->value, 'Unit kembali'.$this->teksDenda($denda));

        return back()->with('status', $denda > 0
            ? 'Pemesanan selesai. Denda Rp '.number_format($denda, 0, ',', '.').' tercatat.'
            : 'Pemesanan '.$pemesanan->kode.' ditandai selesai.');
    }

    public function reschedule(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $this->authorize('kelola', $pemesanan);
        abort_unless(in_array($pemesanan->status, [StatusPemesanan::Ditahan, StatusPemesanan::MenungguVerifikasi, StatusPemesanan::Terkonfirmasi], true), 422);

        $tervalidasi = $request->validate([
            'mulai' => ['required', 'date', 'after:now'],
            'selesai' => ['required', 'date', 'after:mulai'],
        ]);

        $unit = $pemesanan->unit()->firstOrFail();
        $mulai = Carbon::parse($tervalidasi['mulai']);
        $selesai = Carbon::parse($tervalidasi['selesai']);

        $bentrok = $unit->pemesanan()
            ->menahanSlot()
            ->tumpangTindih($mulai, $selesai)
            ->where('id', '!=', $pemesanan->id)
            ->exists();

        $blok = $unit->blok()
            ->where('mulai', '<', $selesai)
            ->where('selesai', '>', $mulai)
            ->exists();

        if ($bentrok || $blok) {
            return back()->withInput()->withErrors(['mulai' => 'Jadwal baru bentrok dengan pemesanan atau blok lain.']);
        }

        $lama = $pemesanan->mulai->translatedFormat('d M H:i').' - '.$pemesanan->selesai->translatedFormat('d M H:i');
        $pemesanan->update(['mulai' => $mulai, 'selesai' => $selesai]);
        app(PencatatStatus::class)->catat($pemesanan->id, $pemesanan->status->value, 'Reschedule dari '.$lama);

        return back()->with('status', 'Jadwal pemesanan berhasil diubah.');
    }

    public function perpanjangHold(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $this->authorize('kelola', $pemesanan);
        abort_unless($pemesanan->status === StatusPemesanan::Ditahan, 422);
        abort_if($pemesanan->perpanjangan_hold >= 3, 422);

        $rental = $request->user()->rental;
        $pemesanan->increment('perpanjangan_hold');
        $pemesanan->update([
            'tahan_sampai' => now()->addMinutes($rental->durasi_tahan_menit),
        ]);
        app(PencatatStatus::class)->catat($pemesanan->id, StatusPemesanan::Ditahan->value, 'Hold diperpanjang ke-'.$pemesanan->perpanjangan_hold);

        return back()->with('status', 'Hold diperpanjang '.$rental->durasi_tahan_menit.' menit.');
    }

    public function batal(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $this->authorize('kelola', $pemesanan);

        abort_unless(in_array($pemesanan->status, [StatusPemesanan::Ditahan, StatusPemesanan::MenungguVerifikasi, StatusPemesanan::Terkonfirmasi], true), 422);

        $pemesanan->update(['status' => StatusPemesanan::Dibatalkan, 'tahan_sampai' => null]);
        app(PencatatStatus::class)->catat($pemesanan->id, StatusPemesanan::Dibatalkan->value, 'Dibatalkan oleh pemilik');

        return back()->with('status', 'Pemesanan '.$pemesanan->kode.' dibatalkan.');
    }

    private function teksDenda(float $denda): string
    {
        return $denda > 0 ? ', denda Rp '.number_format($denda, 0, ',', '.') : '';
    }

    public function dendaLunas(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $this->authorize('kelola', $pemesanan);
        abort_if((float) $pemesanan->denda_nominal <= 0, 422);

        $pemesanan->update(['denda_lunas' => ! $pemesanan->denda_lunas]);

        return back()->with('status', $pemesanan->denda_lunas ? 'Denda ditandai lunas.' : 'Denda ditandai belum lunas.');
    }
}
