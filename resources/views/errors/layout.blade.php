<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('kode') - @yield('judul') | Rentra</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f6faf9; color: #0b1f24; margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
        .kartu { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 3px rgba(15,23,42,.06); max-width: 420px; width: 100%; padding: 32px 24px; text-align: center; }
        .kode { font-size: 14px; font-weight: 700; letter-spacing: .08em; color: #0f766e; }
        h1 { font-size: 22px; margin: 8px 0 0; }
        p { color: #475569; font-size: 14px; line-height: 1.6; margin: 10px 0 0; }
        a.tombol { display: inline-block; margin-top: 20px; background: #0f766e; color: #fff; text-decoration: none; font-weight: 600; font-size: 14px; padding: 10px 20px; border-radius: 10px; }
        a.tombol:hover { background: #115e59; }
    </style>
</head>
<body>
    <main class="kartu">
        <div class="kode">@yield('kode')</div>
        <h1>@yield('judul')</h1>
        <p>@yield('pesan')</p>
        <a class="tombol" href="{{ url('/') }}">Kembali ke beranda</a>
    </main>
</body>
</html>
