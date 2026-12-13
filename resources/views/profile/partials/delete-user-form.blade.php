<section class="space-y-6" x-data="{
    bukaDialog() { this.$refs.dialogHapus.showModal(); },
    tutupDialog() { this.$refs.dialogHapus.close(); },
}" @if ($errors->userDeletion->isNotEmpty()) x-init="bukaDialog()" @endif>
    <header>
        <h2 class="text-lg font-medium text-[var(--warna-teks)]">
            {{ 'Hapus Akun' }}
        </h2>

        <p class="mt-1 text-sm text-[var(--warna-teks-redup)]">
            {{ 'Setelah akun dihapus, semua resource dan datanya akan dihapus permanen. Sebelum menghapus, unduh data atau informasi yang ingin kamu simpan.' }}
        </p>
    </header>

    <x-danger-button @click="bukaDialog()">{{ 'Hapus Akun' }}</x-danger-button>

    <dialog x-ref="dialogHapus" aria-labelledby="judul-hapus-akun" aria-describedby="pesan-hapus-akun" closedby="any" class="kartu p-6 w-full max-w-md">
        <form method="post" action="{{ route('profile.destroy') }}">
            @csrf
            @method('delete')

            <h2 id="judul-hapus-akun" class="text-lg font-medium text-[var(--warna-teks)]">
                {{ 'Yakin ingin menghapus akun kamu?' }}
            </h2>

            <p id="pesan-hapus-akun" class="mt-1 text-sm text-[var(--warna-teks-redup)]">
                {{ 'Setelah akun dihapus, semua resource dan datanya akan dihapus permanen. Masukkan kata sandi untuk mengonfirmasi penghapusan permanen.' }}
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="{{ 'Kata Sandi' }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="{{ 'Kata Sandi' }}"
                    autofocus
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button @click="tutupDialog()">
                    {{ 'Batal' }}
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    {{ 'Hapus Akun' }}
                </x-danger-button>
            </div>
        </form>
    </dialog>
</section>

