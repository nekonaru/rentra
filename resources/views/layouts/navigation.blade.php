<nav x-data="{ open: false }" class="border-b" style="background-color: var(--warna-permukaan); border-color: var(--warna-tepi);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center text-rentra">
                    <a href="{{ route('dashboard') }}" aria-label="Rentra">
                        <x-logo variant="icon" class="h-7 w-7 sm:hidden" />
                        <x-logo variant="full" class="hidden sm:inline-flex items-center gap-2" />
                    </a>
                </div>

                <div class="hidden space-x-6 lg:-my-px lg:ms-10 lg:flex items-center">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">Dashboard</x-nav-link>
                    <x-nav-link :href="route('unit.index')" :active="request()->routeIs('unit.*')">{{ __('Unit') }}</x-nav-link>
                    <x-nav-link :href="route('verifikasi.index')" :active="request()->routeIs('verifikasi.*')">{{ __('Verifikasi') }}</x-nav-link>
                    <x-nav-link :href="route('pemesanan.index')" :active="request()->routeIs('pemesanan.*')">{{ __('Pemesanan') }}</x-nav-link>
                    <x-nav-link :href="route('kalender.index')" :active="request()->routeIs('kalender.*')">{{ __('Kalender') }}</x-nav-link>
                    <x-nav-link :href="route('tarif-musim.index')" :active="request()->routeIs('tarif-musim.*')">{{ __('Tarif musim') }}</x-nav-link>
                    <x-nav-link :href="route('aktivitas.index')" :active="request()->routeIs('aktivitas.*')">{{ __('Aktivitas') }}</x-nav-link>
                    <x-nav-link :href="route('promo.index')" :active="request()->routeIs('promo.*')">{{ __('Promo') }}</x-nav-link>
                    <x-nav-link :href="route('ulasan.index')" :active="request()->routeIs('ulasan.*')">{{ __('Ulasan') }}</x-nav-link>
                    <x-nav-link :href="route('laporan.index')" :active="request()->routeIs('laporan.*')">{{ __('Laporan') }}</x-nav-link>
                    <x-nav-link :href="route('blok.index')" :active="request()->routeIs('blok.*')">{{ __('Blok') }}</x-nav-link>
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-3">
                <x-ganti-tema />
                @if (auth()->user()->rental)
                    @php
                        $rentalAktif = auth()->user()->rental;
                        $jumlahNotif = $rentalAktif->pemesanan()
                            ->whereIn('status', [\App\Enums\StatusPemesanan::MenungguVerifikasi, \App\Enums\StatusPemesanan::Terlambat])
                            ->count();
                    @endphp
                    <a href="{{ route('verifikasi.index') }}" class="relative inline-flex h-9 w-9 items-center justify-center rounded-tombol border border-[var(--warna-tepi)] transition hover:border-rentra" aria-label="Notifikasi: {{ $jumlahNotif }} pemesanan perlu perhatian">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        @if ($jumlahNotif > 0)
                            <span class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-status-terlambat px-1 text-[10px] font-bold text-white">{{ $jumlahNotif }}</span>
                        @endif
                    </a>
                @endif
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-tombol transition" style="color: var(--warna-teks-redup);">
                            <div>{{ Auth::user()->name }}</div>
                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">{{ __('Profil') }}</x-dropdown-link>
                        @if (auth()->user()->rental)
                            <x-dropdown-link :href="route('pengaturan.edit')">{{ __('Pengaturan rental') }}</x-dropdown-link>
                            <x-dropdown-link :href="url('/' . auth()->user()->rental->slug)" target="_blank" rel="noopener">{{ __('Lihat halaman publik') }}</x-dropdown-link>
                        @endif
                        @if (auth()->user()->isAdmin())
                            <x-dropdown-link :href="route('admin.index')">{{ __('Panel admin') }}</x-dropdown-link>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-start px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-[var(--warna-latar)] dark:hover:bg-slate-700 transition">{{ __('Keluar') }}</button>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center gap-2 sm:hidden">
                <x-ganti-tema />
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-tombol" style="color: var(--warna-teks-redup);" aria-label="Buka menu">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden border-t" style="border-color: var(--warna-tepi);">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">Dashboard</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('unit.index')" :active="request()->routeIs('unit.*')">{{ __('Unit') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('verifikasi.index')" :active="request()->routeIs('verifikasi.*')">{{ __('Verifikasi') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('pemesanan.index')" :active="request()->routeIs('pemesanan.*')">{{ __('Pemesanan') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('kalender.index')" :active="request()->routeIs('kalender.*')">{{ __('Kalender') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('tarif-musim.index')" :active="request()->routeIs('tarif-musim.*')">{{ __('Tarif musim') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('aktivitas.index')" :active="request()->routeIs('aktivitas.*')">{{ __('Aktivitas') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('promo.index')" :active="request()->routeIs('promo.*')">{{ __('Promo') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('ulasan.index')" :active="request()->routeIs('ulasan.*')">{{ __('Ulasan') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('laporan.index')" :active="request()->routeIs('laporan.*')">{{ __('Laporan') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('blok.index')" :active="request()->routeIs('blok.*')">{{ __('Blok') }}</x-responsive-nav-link>
        </div>
        <div class="pt-4 pb-1 border-t" style="border-color: var(--warna-tepi);">
            <div class="px-4">
                <div class="font-medium text-base text-rentra-ink">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-[var(--warna-teks-redup)]">{{ Auth::user()->email }}</div>
            </div>
            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">{{ __('Profil') }}</x-responsive-nav-link>
                @if (auth()->user()->rental)
                    <x-responsive-nav-link :href="route('pengaturan.edit')">{{ __('Pengaturan rental') }}</x-responsive-nav-link>
                @endif
                @if (auth()->user()->isAdmin())
                    <x-responsive-nav-link :href="route('admin.index')">{{ __('Panel admin') }}</x-responsive-nav-link>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-start ps-3 pe-4 py-2 border-l-4 border-transparent text-base font-medium text-red-600 dark:text-red-400 hover:bg-[var(--warna-latar)] dark:hover:bg-slate-700 transition">{{ __('Keluar') }}</button>
                </form>
            </div>
        </div>
    </div>
</nav>

