<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · SmartKos</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; color: #0f172a; background: radial-gradient(900px 420px at 85% -10%, rgba(10, 159, 220, .14), transparent 60%), radial-gradient(800px 420px at -10% 0%, rgba(21, 83, 184, .1), transparent 60%), #f5f8fd; }
        main { width: 100%; max-width: 30rem; padding: 2.5rem 2rem; text-align: center; background: #fff; border: 1px solid #e2e8f0; border-radius: 1.5rem; box-shadow: 0 24px 60px rgba(21, 83, 184, .12); }
        .logo { width: 4.5rem; height: 4.5rem; border-radius: 1.2rem; box-shadow: 0 10px 26px rgba(21, 83, 184, .2); }
        .code { margin: 1.5rem 0 0; font-size: .85rem; font-weight: 700; letter-spacing: .12em; color: #0a9fdc; }
        h1 { margin: .35rem 0 .75rem; font-size: 1.6rem; line-height: 1.2; }
        p { margin: 0; line-height: 1.65; color: #475569; }
        .actions { display: flex; flex-wrap: wrap; justify-content: center; gap: .75rem; margin-top: 1.75rem; }
        a, button { display: inline-flex; align-items: center; justify-content: center; min-height: 2.75rem; padding: .6rem 1.4rem; border: 0; border-radius: .8rem; font: inherit; font-size: .95rem; font-weight: 600; text-decoration: none; cursor: pointer; }
        .primary { color: #fff; background: linear-gradient(135deg, #1553b8, #0a9fdc); }
        .secondary { color: #1553b8; background: #eef5ff; }
        a:focus-visible, button:focus-visible { outline: 2px solid #1553b8; outline-offset: 2px; }
    </style>
</head>

<body>
    <main>
        <img class="logo" src="{{ asset('images/icon-192.png') }}" alt="SmartKos" width="72" height="72">
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            @hasSection('actions')
                @yield('actions')
            @else
                <a class="primary" href="{{ url('/') }}">Kembali ke beranda</a>
                <button class="secondary" type="button" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/') }}')">Halaman sebelumnya</button>
            @endif
        </div>
    </main>
</body>

</html>
