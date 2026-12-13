<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title . ' - ' : '' }}{{ config('app.name', 'Rentra') }}</title>
        <meta name="description" content="Rentra: link publik untuk rental kamu. Cek ketersediaan, kalkulator harga, dan Pemesanan online.">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        <script src="{{ asset('tema-init.js') }}"></script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <a href="#konten-utama" class="skip-link">Lewati ke konten</a>

        @if (session('status'))
            <span data-toast="{{ session('status') }}" data-jenis="sukses" class="hidden"></span>
        @endif

        <div class="min-h-screen flex flex-col transisi-halaman">
            @include('layouts.navigation')

            @isset($header)
                <header class="border-b" style="background-color: var(--warna-permukaan); border-color: var(--warna-tepi);">
                    <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main id="konten-utama" class="flex-1 pb-20 sm:pb-0">
                <h1 class="sr-only">Dashboard Rentra</h1>
                {{ $slot }}
            </main>

            <!-- Navigasi bawah untuk HP -->
            <nav class="sm:hidden fixed bottom-0 inset-x-0 z-20 border-t pb-[env(safe-area-inset-bottom)]" style="background-color: var(--warna-permukaan); border-color: var(--warna-tepi);" aria-label="Navigasi bawah">
                <div class="flex items-center justify-around h-14">
                    <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif class="flex flex-col items-center gap-0.5 {{ request()->routeIs('dashboard') ? 'text-rentra' : 'text-[var(--warna-teks-redup)]' }} px-2 py-1.5">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10l9-7 9 7v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V10Z"/></svg>
                        <span class="text-[9px] font-semibold">Beranda</span>
                    </a>
                    <a href="{{ route('unit.index') }}" @if (request()->routeIs('unit.*')) aria-current="page" @endif class="flex flex-col items-center gap-0.5 {{ request()->routeIs('unit.*') ? 'text-rentra' : 'text-[var(--warna-teks-redup)]' }} px-2 py-1.5">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 7 12 3 4 7v10l8 4 8-4V7Z"/></svg>
                        <span class="text-[9px] font-semibold">Unit</span>
                    </a>
                    <a href="{{ route('verifikasi.index') }}" @if (request()->routeIs('verifikasi.*')) aria-current="page" @endif @if (($jumlahVerifikasi ?? 0) > 0) aria-label="Verifikasi, {{ $jumlahVerifikasi }} menunggu" @endif class="flex flex-col items-center gap-0.5 {{ request()->routeIs('verifikasi.*') ? 'text-rentra' : 'text-[var(--warna-teks-redup)]' }} px-2 py-1.5">
                        <span class="relative">
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                            @if (($jumlahVerifikasi ?? 0) > 0)
                                <span class="absolute -top-1.5 -right-2.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[9px] font-bold text-white" aria-hidden="true">{{ $jumlahVerifikasi > 99 ? '99+' : $jumlahVerifikasi }}</span>
                            @endif
                        </span>
                        <span class="text-[9px] font-semibold">Verifikasi</span>
                    </a>
                    <a href="{{ route('kalender.index') }}" @if (request()->routeIs('kalender.*')) aria-current="page" @endif class="flex flex-col items-center gap-0.5 {{ request()->routeIs('kalender.*') ? 'text-rentra' : 'text-[var(--warna-teks-redup)]' }} px-2 py-1.5">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z"/></svg>
                        <span class="text-[9px] font-semibold">Kalender</span>
                    </a>
                    <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif class="flex flex-col items-center gap-0.5 {{ request()->routeIs('profile.*') ? 'text-rentra' : 'text-[var(--warna-teks-redup)]' }} px-2 py-1.5">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a7 7 0 0 1 14 0v1"/></svg>
                        <span class="text-[9px] font-semibold">Profil</span>
                    </a>
                </div>
            </nav>

            <footer class="border-t hidden sm:block" style="background-color: var(--warna-permukaan); border-color: var(--warna-tepi);">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-sm text-[var(--warna-teks-redup)]">
                    <span>&copy; {{ date('Y') }} {{ config('app.name') }}</span>
                    <span>Dibuat dengan Rentra</span>
                </div>
            </footer>
        </div>

        <x-toast />
    </body>
</html>
