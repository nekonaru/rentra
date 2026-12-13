@props([
    'action',
    'method' => 'POST',
    'label' => 'Hapus',
    'pesan' => 'Tindakan ini tidak bisa dibatalkan. Lanjutkan?',
    'kelas' => 'text-red-700 dark:text-red-400',
])

@php($id = 'konfirmasi-'.substr(md5($action.$method.$label), 0, 10))

<div x-data="{
    bukaDialog() { this.$refs.dialog.showModal(); },
    tutupDialog() { this.$refs.dialog.close(); },
}" class="inline-flex">
    <button type="button" @click="bukaDialog()" class="{{ $kelas }}">{{ $label }}</button>

    <dialog x-ref="dialog" id="{{ $id }}" aria-labelledby="{{ $id }}-judul" aria-describedby="{{ $id }}-pesan" closedby="any" class="kartu p-6 w-full max-w-sm" @click="const r = $refs.dialog.getBoundingClientRect(); if ($event.clientX < r.left || $event.clientX > r.right || $event.clientY < r.top || $event.clientY > r.bottom) tutupDialog()">
        <h3 id="{{ $id }}-judul" class="font-semibold text-rentra-ink">Konfirmasi</h3>
        <p id="{{ $id }}-pesan" class="mt-2 text-sm text-[var(--warna-teks-redup)]">{{ $pesan }}</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" autofocus @click="tutupDialog()" class="tombol tombol-sekunder">Batal</button>
            <form method="POST" action="{{ $action }}">
                @csrf
                @method($method)
                <button type="submit" class="tombol bg-status-terlambat text-white">Ya, lanjutkan</button>
            </form>
        </div>
    </dialog>
</div>
