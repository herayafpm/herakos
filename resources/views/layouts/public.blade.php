<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $metaTitle ?? site_setting('site_name', config('app.name')) }}</title>
    <meta name="description" content="{{ $metaDescription ?? site_setting('site_description', 'Temukan kos dan kontrakan nyaman dengan informasi harga, fasilitas, dan ketersediaan terbaru.') }}">
    <meta name="robots" content="{{ $robots ?? 'index,follow' }}">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:site_name" content="{{ site_setting('site_name', config('app.name')) }}">
    <meta property="og:title" content="{{ $metaTitle ?? site_setting('site_name', config('app.name')) }}">
    <meta property="og:description" content="{{ $metaDescription ?? site_setting('site_description') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @php($ogImageUrl = $ogImage ?? asset('images/logo/herakos-og.png'))
    <meta property="og:image" content="{{ $ogImageUrl }}">
    @if (empty($ogImage))
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ $ogImageUrl }}">
    <meta name="theme-color" content="#059669">

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    @stack('head')

    @vite(['resources/css/app.css', 'resources/js/public.js'])
</head>
<body class="flex min-h-screen flex-col bg-white font-sans text-slate-800">
    <header class="sticky top-0 z-40 border-b border-slate-100 bg-white/90 backdrop-blur" x-data="mobileNav()">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <img src="/images/logo/herakos-mark.svg" alt="" class="h-9 w-9 shrink-0 rounded-xl shadow-sm shadow-emerald-600/25">
                <span class="text-base font-extrabold tracking-tight text-slate-900">{{ site_setting('site_name', config('app.name')) }}</span>
            </a>

            <nav class="hidden items-center gap-1 md:flex">
                <a href="{{ route('home') }}" class="rounded-lg px-3.5 py-2 text-sm font-medium {{ request()->routeIs('home') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">Beranda</a>
                <a href="{{ route('public.properties.index') }}" class="rounded-lg px-3.5 py-2 text-sm font-medium {{ request()->routeIs('public.properties.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">Cari Properti</a>
                <a href="{{ route('public.articles.index') }}" class="rounded-lg px-3.5 py-2 text-sm font-medium {{ request()->routeIs('public.articles.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">Artikel</a>
                <a href="{{ route('public.pricing') }}" class="rounded-lg px-3.5 py-2 text-sm font-medium {{ request()->routeIs('public.pricing') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">Harga</a>
                @php($navWa = wa_link(site_setting('owner_whatsapp'), 'Halo, saya ingin bertanya tentang kos/kontrakan yang tersedia.'))
                @if ($navWa)
                    <a href="{{ $navWa }}" target="_blank" rel="noopener" class="rounded-lg px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">Hubungi Kami</a>
                @endif
            </nav>

            <div class="hidden items-center gap-2 md:flex">
                <button
                    type="button"
                    x-data="pwaInstall"
                    x-show="deferred && !installed"
                    x-cloak
                    @click="install()"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100"
                    title="Pasang Herakos sebagai aplikasi"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/></svg>
                    Pasang aplikasi
                </button>
                @auth
                    <a href="{{ auth()->user()->isTenant() ? route('portal.dashboard') : route('manage.dashboard') }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700">
                        {{ auth()->user()->isTenant() ? 'Portal Penghuni' : 'Dashboard' }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Masuk</a>
                @endauth
            </div>

            <button type="button" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 md:hidden" @click="open = !open" aria-label="Buka menu">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path x-show="!open" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/><path x-show="open" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <div x-show="open" x-cloak class="border-t border-slate-100 bg-white px-4 py-3 md:hidden">
            <nav class="space-y-1">
                <a href="{{ route('home') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Beranda</a>
                <a href="{{ route('public.properties.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cari Properti</a>
                <a href="{{ route('public.articles.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Artikel</a>
                <a href="{{ route('public.pricing') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Harga</a>
                @if ($navWa ?? false)
                    <a href="{{ $navWa }}" target="_blank" rel="noopener" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Hubungi Kami (WhatsApp)</a>
                @endif
                <button
                    type="button"
                    x-data="pwaInstall"
                    x-show="deferred && !installed"
                    x-cloak
                    @click="install()"
                    class="mt-2 flex w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-center text-sm font-semibold text-emerald-700"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/></svg>
                    Pasang aplikasi
                </button>
                @auth
                    <a href="{{ auth()->user()->isTenant() ? route('portal.dashboard') : route('manage.dashboard') }}" class="mt-2 block rounded-xl bg-emerald-600 px-3 py-2 text-center text-sm font-semibold text-white">Buka {{ auth()->user()->isTenant() ? 'Portal' : 'Dashboard' }}</a>
                @else
                    <a href="{{ route('login') }}" class="mt-2 block rounded-xl border border-slate-200 px-3 py-2 text-center text-sm font-semibold text-slate-700">Masuk</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="flex-1">
        @if (session('success'))
            <div class="mx-auto max-w-6xl px-4 pt-5 sm:px-6">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
            </div>
        @endif
        @if (session('error'))
            <div class="mx-auto max-w-6xl px-4 pt-5 sm:px-6">
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">{{ session('error') }}</div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mt-16 border-t border-slate-100 bg-slate-50">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-4">
            <div class="md:col-span-2">
                <div class="flex items-center gap-2.5">
                    <img src="/images/logo/herakos-mark.svg" alt="" class="h-9 w-9 shrink-0 rounded-xl">
                    <span class="text-base font-extrabold text-slate-900">{{ site_setting('site_name', config('app.name')) }}</span>
                </div>
                <p class="mt-3 max-w-md text-sm leading-6 text-slate-500">{{ site_setting('site_description', 'Kos dan kontrakan nyaman dengan pengelolaan yang rapi, transparan, dan mudah diakses.') }}</p>
                @if (site_setting('site_address'))
                    <p class="mt-3 text-sm text-slate-500">{{ site_setting('site_address') }}</p>
                @endif
            </div>
            <div>
                <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Navigasi</p>
                <ul class="mt-3 space-y-2 text-sm text-slate-600">
                    <li><a href="{{ route('home') }}" class="hover:text-emerald-700">Beranda</a></li>
                    <li><a href="{{ route('public.properties.index') }}" class="hover:text-emerald-700">Cari Properti</a></li>
                    <li><a href="{{ route('public.articles.index') }}" class="hover:text-emerald-700">Artikel &amp; Panduan</a></li>
                    <li><a href="{{ route('public.pricing') }}" class="hover:text-emerald-700">Harga &amp; Paket</a></li>
                    <li><a href="{{ route('register') }}" class="hover:text-emerald-700">Daftar Bisnis Kos</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-emerald-700">Masuk Pengelola / Penghuni</a></li>
                    <li><a href="{{ route('legal.privacy') }}" class="hover:text-emerald-700">Kebijakan Privasi</a></li>
                    <li><a href="{{ route('legal.terms') }}" class="hover:text-emerald-700">Syarat &amp; Ketentuan</a></li>
                </ul>
            </div>
            <div>
                <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Kontak</p>
                <ul class="mt-3 space-y-2 text-sm text-slate-600">
                    @if ($footerWa = wa_link(site_setting('owner_whatsapp'), 'Halo, saya ingin bertanya.'))
                        <li><a href="{{ $footerWa }}" target="_blank" rel="noopener" class="hover:text-emerald-700">WhatsApp: {{ site_setting('owner_whatsapp') }}</a></li>
                    @endif
                    @if (site_setting('site_address'))
                        <li>{{ site_setting('site_address') }}</li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="border-t border-slate-200/70">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 py-5 text-xs text-slate-400 sm:flex-row sm:px-6">
                <p>&copy; {{ date('Y') }} {{ site_setting('site_name', config('app.name')) }}. {{ site_setting('footer_note') }}</p>
                <p>Dikelola dengan rapi bersama Herakos.</p>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
