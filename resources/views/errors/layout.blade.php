<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#059669">
    <title>@yield('title', 'Terjadi kesalahan') — {{ config('app.name', 'Herakos') }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif; color: #1e293b;
            background: linear-gradient(135deg, #ecfdf5 0%, #ffffff 45%, #f0fdfa 100%);
        }
        .card {
            width: 100%; max-width: 460px; background: #fff; border: 1px solid #e2e8f0; border-radius: 24px;
            padding: 32px 28px; text-align: center; box-shadow: 0 20px 50px -24px rgba(5, 150, 105, 0.35);
        }
        .brand { display: inline-flex; align-items: center; gap: 10px; text-decoration: none; color: #0f172a; margin-bottom: 18px; }
        .brand img { width: 38px; height: 38px; border-radius: 11px; }
        .brand strong { font-size: 17px; font-weight: 800; letter-spacing: -0.02em; }
        .code { font-size: 56px; font-weight: 800; letter-spacing: -0.04em; line-height: 1; margin: 6px 0 10px; color: #059669; }
        h1 { font-size: 21px; font-weight: 800; letter-spacing: -0.02em; margin: 0 0 8px; }
        p { margin: 0 0 22px; font-size: 14px; line-height: 1.65; color: #64748b; }
        .actions { display: flex; flex-direction: column; gap: 10px; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; text-decoration: none;
            border-radius: 14px; padding: 12px 18px; font-size: 14px; font-weight: 700; color: #fff; background: #059669;
            box-shadow: 0 8px 20px -8px rgba(5, 150, 105, 0.6);
        }
        .link { font-size: 13px; font-weight: 600; color: #047857; text-decoration: none; padding: 6px; }
        .link:hover { text-decoration: underline; }
        .hint { margin-top: 16px; margin-bottom: 0; font-size: 12px; color: #94a3b8; }
    </style>
</head>
<body>
    <main class="card">
        <a class="brand" href="/" aria-label="{{ config('app.name', 'Herakos') }}">
            <img src="/images/logo/herakos-mark.svg" alt="">
            <strong>{{ config('app.name', 'Herakos') }}</strong>
        </a>
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a class="btn" href="/">Kembali ke beranda</a>
            <a class="link" href="/masuk">Masuk ke akun</a>
        </div>
        <p class="hint">Jika masalah berlanjut, hubungi pengelola properti melalui kontak yang tercantum di website.</p>
    </main>
</body>
</html>
