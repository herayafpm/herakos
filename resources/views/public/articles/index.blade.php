@extends('layouts.public')

@push('head')
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => 'Artikel & Panduan Kos-Kontrakan',
            'description' => $metaDescription,
            'url' => $canonical,
            'hasPart' => $articles->getCollection()->map(fn ($article) => [
                '@type' => 'BlogPosting',
                'headline' => $article->title,
                'url' => route('public.articles.show', $article->slug),
                'datePublished' => $article->published_at?->toAtomString(),
            ])->all(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endpush

@section('content')
    <div class="border-b border-slate-100 bg-gradient-to-b from-emerald-50/70 to-white">
        <div class="mx-auto max-w-6xl px-4 pt-6 pb-10 sm:px-6">
            <nav class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-emerald-700">Beranda</a>
                <span>/</span>
                <span class="text-slate-700">Artikel</span>
            </nav>
            <div class="mt-4 max-w-3xl">
                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Artikel &amp; Panduan</span>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Wawasan untuk pemilik &amp; penghuni kos</h1>
                <p class="mt-3 text-sm leading-7 text-slate-600 sm:text-base">
                    Tips menentukan harga sewa, memilih kontrakan, menyusun perjanjian, mengelola pembayaran, dan merawat properti — ditulis praktis untuk Anda.
                </p>
            </div>

            <form method="get" action="{{ route('public.articles.index') }}" class="mt-7 flex flex-col gap-2 sm:flex-row">
                @if ($activeCategory !== '')
                    <input type="hidden" name="kategori" value="{{ $activeCategory }}">
                @endif
                <input type="search" name="q" value="{{ $keyword }}" placeholder="Cari artikel, mis. harga sewa atau deposit" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">Cari artikel</button>
            </form>

            @if (count($categories) > 0)
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('public.articles.index', array_filter(['q' => $keyword])) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $activeCategory === '' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">Semua</a>
                    @foreach ($categories as $category)
                        <a href="{{ route('public.articles.index', array_filter(['kategori' => $category, 'q' => $keyword])) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $activeCategory === $category ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $category }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        @if ($articles->isEmpty())
            <div class="rounded-3xl border border-dashed border-slate-200 bg-slate-50 px-6 py-16 text-center">
                <p class="text-base font-bold text-slate-800">Belum ada artikel yang cocok</p>
                <p class="mt-1 text-sm text-slate-500">Coba kata kunci lain atau lihat semua artikel.</p>
                <a href="{{ route('public.articles.index') }}" class="mt-4 inline-flex rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Lihat semua artikel</a>
            </div>
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)
                    @php($card = $article->toPublicCard())
                    <article class="flex flex-col overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <a href="{{ $card['url'] }}" class="block aspect-[16/9] overflow-hidden bg-emerald-50">
                            @if ($card['cover_url'])
                                <img src="{{ $card['cover_url'] }}" alt="{{ $card['title'] }}" class="h-full w-full object-cover" loading="lazy">
                            @else
                                <span class="flex h-full w-full items-center justify-center text-sm font-bold text-emerald-700/60">{{ $card['category'] ?: 'Artikel' }}</span>
                            @endif
                        </a>
                        <div class="flex flex-1 flex-col p-5">
                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                                @if ($card['category'])
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-700">{{ $card['category'] }}</span>
                                @endif
                                <span class="text-slate-400">{{ $card['published_label'] }}</span>
                            </div>
                            <h2 class="mt-3 text-base font-extrabold leading-snug text-slate-900">
                                <a href="{{ $card['url'] }}" class="hover:text-emerald-700">{{ $card['title'] }}</a>
                            </h2>
                            <p class="mt-2 flex-1 text-sm leading-6 text-slate-600">{{ $card['excerpt'] }}</p>
                            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                                <span>{{ $card['reading_time'] }} menit baca</span>
                                <a href="{{ $card['url'] }}" class="font-semibold text-emerald-700 hover:underline">Baca selengkapnya &rarr;</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($articles->hasPages())
                <nav class="mt-10 flex flex-wrap items-center justify-center gap-2" aria-label="Paginasi artikel">
                    @if ($articles->onFirstPage())
                        <span class="rounded-lg px-3 py-1.5 text-sm text-slate-300">Sebelumnya</span>
                    @else
                        <a href="{{ $articles->previousPageUrl() }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Sebelumnya</a>
                    @endif
                    <span class="px-2 text-xs text-slate-500">Halaman {{ $articles->currentPage() }} dari {{ $articles->lastPage() }}</span>
                    @if ($articles->hasMorePages())
                        <a href="{{ $articles->nextPageUrl() }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Berikutnya</a>
                    @else
                        <span class="rounded-lg px-3 py-1.5 text-sm text-slate-300">Berikutnya</span>
                    @endif
                </nav>
            @endif
        @endif

        <div class="mt-14 rounded-3xl bg-emerald-600 px-6 py-8 text-white sm:flex sm:items-center sm:justify-between sm:gap-6">
            <div>
                <p class="text-lg font-extrabold">Kelola kos &amp; kontrakan Anda dengan rapi</p>
                <p class="mt-1 text-sm text-emerald-50">Tagihan, pembayaran, kontrak, dan portal penghuni dalam satu aplikasi. Coba gratis 14 hari.</p>
            </div>
            <div class="mt-4 flex flex-wrap gap-2 sm:mt-0 sm:shrink-0">
                <a href="{{ route('public.pricing') }}" class="inline-flex rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-700 hover:bg-emerald-50">Lihat harga</a>
                <a href="{{ route('register') }}" class="inline-flex rounded-xl bg-emerald-900/40 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-900/60">Daftar sekarang</a>
            </div>
        </div>
    </div>
@endsection
