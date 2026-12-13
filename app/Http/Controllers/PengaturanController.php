<?php

namespace App\Http\Controllers;

use App\Services\PembersihGambar;
use App\Support\NomorWa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PengaturanController extends Controller
{
    public function edit(Request $request): View
    {
        return view('dashboard.pengaturan', [
            'rental' => $request->user()->rental()->firstOrFail(),
        ]);
    }

    public function perbarui(Request $request): RedirectResponse
    {
        $rental = $request->user()->rental()->firstOrFail();

        $request->merge(['no_wa' => NomorWa::normalisasi($request->input('no_wa'))]);

        $tervalidasi = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'no_wa' => ['required', 'regex:/^62[0-9]{8,14}$/'],
            'info_rekening' => ['nullable', 'string', 'max:500'],
            'durasi_tahan_menit' => ['required', 'integer', 'min:5', 'max:1440'],
            'batas_verifikasi_jam' => ['required', 'integer', 'min:1', 'max:168'],
            'persen_dp' => ['required', 'integer', 'min:0', 'max:100'],
            'jam_buka' => ['nullable', 'date_format:H:i'],
            'jam_tutup' => ['nullable', 'date_format:H:i'],
            'denda_per_jam' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'denda_maks' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'peta_url' => ['nullable', 'url', 'max:500'],
            'warna_aksen' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ], [
            'no_wa.regex' => 'Nomor WhatsApp tidak valid. Isi dengan nomor HP Indonesia yang aktif.',
        ]);

        if ($request->hasFile('logo')) {
            $logo = $request->file('logo');
            try {
                $bersih = app(PembersihGambar::class)->bersihkan($logo->getRealPath(), (string) $logo->getMimeType(), 512);
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages([
                    'logo' => 'Logo tidak valid atau rusak. '.$e->getMessage(),
                ]);
            }

            if ($rental->logo_path) {
                Storage::disk('public')->delete($rental->logo_path);
            }

            $ekstensi = match ((string) $logo->getMimeType()) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            };
            $namaLogo = 'logo-rental/'.uniqid('', true).'.'.$ekstensi;
            Storage::disk('public')->put($namaLogo, $bersih);
            $tervalidasi['logo_path'] = $namaLogo;
        }

        $rental->update($tervalidasi);

        return redirect()->route('pengaturan.edit')
            ->with('status', 'Pengaturan rental tersimpan.');
    }
}
