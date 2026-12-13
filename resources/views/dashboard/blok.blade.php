<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-rentra-ink leading-tight">Blok jadwal unit</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-1">
                <form method="POST" action="{{ route('blok.simpan') }}" class="bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-6 space-y-4">
                    @csrf
                    <h3 class="font-semibold text-rentra-ink">Tambah blok</h3>
                    <p class="text-xs text-[var(--warna-teks-redup)]">Unit tidak bisa dipesan selama rentang ini (mis. servis, dipakai pribadi).</p>

                    @if (session('konflik'))
                        <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-medium text-red-700 dark:text-red-400">{{ session('konflik') }}</div>
                    @endif
                    @if (session('status'))
                        <div class="rounded-xl bg-[var(--warna-utama-50)] border border-[var(--warna-tepi)] px-4 py-3 text-xs font-medium text-rentra">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <ul class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-medium text-red-700 dark:text-red-400 list-disc list-inside">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <div>
                        <x-input-label for="unit_id" value="Unit" />
                        <select id="unit_id" name="unit_id" required class="mt-1 block w-full rounded-xl border-[var(--warna-tepi)] focus:border-rentra focus:ring-rentra text-sm">
                            @foreach ($unit as $unit)
                                <option value="{{ $unit->id }}" @selected(old('unit_id') == $unit->id)>{{ $unit->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="mulai" value="Mulai" />
                        <input type="datetime-local" id="mulai" name="mulai" value="{{ old('mulai') }}" required class="mt-1 block w-full rounded-xl border-[var(--warna-tepi)] focus:border-rentra focus:ring-rentra text-sm">
                    </div>
                    <div>
                        <x-input-label for="selesai" value="Selesai" />
                        <input type="datetime-local" id="selesai" name="selesai" value="{{ old('selesai') }}" required class="mt-1 block w-full rounded-xl border-[var(--warna-tepi)] focus:border-rentra focus:ring-rentra text-sm">
                    </div>
                    <div>
                        <x-input-label for="sampai_tanggal" value="Sampai tanggal (untuk pengulangan)" />
                        <input type="date" id="sampai_tanggal" name="sampai_tanggal" value="{{ old('sampai_tanggal') }}" class="input mt-1">
                    </div>
                    <div>
                        <x-input-label for="pengulangan" value="Pengulangan" />
                        <select id="pengulangan" name="pengulangan" class="input mt-1">
                            <option value="sekali">Sekali</option>
                            <option value="mingguan">Tiap minggu</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="alasan" value="Alasan (opsional)" />
                        <x-text-input id="alasan" name="alasan" type="text" maxlength="120" class="mt-1 block w-full" :value="old('alasan')" placeholder="Servis rutin" />
                    </div>
                    <label class="flex items-center gap-2 text-xs text-[var(--warna-teks-redup)]">
                        <input type="checkbox" name="paksa" value="1" class="rounded border-[var(--warna-tepi)] text-red-700 dark:text-red-400 focus:ring-status-terlambat">
                        Tetap blokir walaupun bentrok dengan pemesanan aktif
                    </label>

                    <x-primary-button class="w-full justify-center">Simpan blok</x-primary-button>
                </form>
            </div>

            <div class="lg:col-span-2">
                <div class="bg-[var(--warna-permukaan)] rounded-xl border border-[var(--warna-tepi)] shadow-sm p-6">
                    <h3 class="font-semibold text-rentra-ink">Blok aktif ({{ $blok->count() }})</h3>
                    @if ($blok->isEmpty())
                        <p class="mt-2 text-sm text-[var(--warna-teks-redup)]">Belum ada blok jadwal.</p>
                    @else
                        <ul class="mt-4 divide-y divide-[var(--warna-tepi)]">
                            @foreach ($blok as [$unit, $blok])
                                <li class="py-3 flex items-center justify-between gap-3">
                                    <div class="text-sm">
                                        <p class="font-semibold text-rentra-ink">{{ $unit->nama }}</p>
                                        <p class="text-[var(--warna-teks-redup)]">{{ $blok->mulai->translatedFormat('d M Y H:i') }} - {{ $blok->selesai->translatedFormat('d M Y H:i') }} WIB</p>
                                        @if ($blok->alasan)
                                            <p class="text-xs text-[var(--warna-teks-redup)] mt-0.5">{{ $blok->alasan }}</p>
                                        @endif
                                    </div>
                                    <x-konfirmasi :action="route('blok.hapus', $blok)" method="DELETE" label="Hapus" pesan="Hapus blok ini?" kelas="inline-flex items-center rounded-lg border border-red-200 text-red-700 dark:text-red-400 px-3 py-1.5 text-xs font-semibold hover:bg-red-50" />
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>






