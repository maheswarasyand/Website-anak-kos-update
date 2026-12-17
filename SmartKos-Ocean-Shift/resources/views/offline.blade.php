<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Sedang offline · SmartKos</title>
    @include('partials.pwa-head')
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; box-sizing: border-box; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; color: #0f172a; background: #f5f8fd; }
        main { max-width: 26rem; text-align: center; }
        img { width: 5rem; height: 5rem; border-radius: 1.25rem; box-shadow: 0 12px 30px rgba(21, 83, 184, .2); }
        h1 { margin: 1.5rem 0 .5rem; font-size: 1.5rem; }
        p { margin: 0; line-height: 1.6; color: #475569; }
        button { margin-top: 1.5rem; border: 0; border-radius: .75rem; padding: .75rem 1.5rem; font-size: .95rem; font-weight: 600; color: #fff; background: linear-gradient(135deg, #1553b8, #0a9fdc); cursor: pointer; }
    </style>
</head>

<body>
    <main>
        <img src="{{ asset('images/icon-192.png') }}" alt="SmartKos" width="80" height="80">
        <h1>Kamu sedang offline</h1>
        <p>SmartKos butuh koneksi internet untuk memuat datamu. Periksa sinyal atau Wi-Fi, lalu coba lagi.</p>
        <button type="button" onclick="location.reload()">Coba lagi</button>
    </main>
</body>

</html>
