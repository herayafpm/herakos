@extends('layouts.public')

@push('head')
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $article->seoTitle() }}">
    <meta property="og:description" content="{{ $article->seoDescription() }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="article:published_time" content="{{ $article->published_at?->toAtomString() }}">
    <meta property="article:modified_time" content="{{ $article->updated_at?->toAtomString() }}">
    @if ($article->category)
        <meta property="article:section" content="{{ $article->category }}">
    @endif
    <meta name="twitter:title" content="{{ $article->seoTitle() }}">
    <meta name="twitter:description" content="{{ $article->seoDescription() }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <style>
        .article-body { font-size: 1rem; line-height: 1.85; color: #334155; }
        .article-body > * + * { margin-top: 1.1rem; }
        .article-body h2 { font-size: 1.3rem; font-weight: 800; color: #0f172a; margin-top: 2rem; line-height: 1.35; }
        .article-body h3 { font-size: 1.1rem; font-weight: 800; color: #0f172a; margin-top: 1.6rem; }
        .article-body p { margin: 0; }
        .article-body ul, .article-body ol { margin: 0; padding-left: 1.4rem; }
        .article-body ul { list-style: disc; }
        .article-body ol { list-style: decimal; }
        .article-body li { margin-top: 0.35rem; }
        .article-body strong { font-weight: 700; color: #0f172a; }
        .article-body a { color: #047857; font-weight: 600; text-decoration: underline; }
        .article-body blockquote { border-left: 3px solid #10b981; padding-left: 1rem; color: #475569; font-style: italic; }
        .article-body code { background: #f1f5f9; padding: 0.1rem 0.35rem; border-radius: 0.3rem; font-size: 0.9em; }
    </style>
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $article->title,
            'description' => $article->seoDescription(),
            'image' => [$ogImage],
            'datePublished' => $article->published_at?->toAtomString(),
            'dateModified' => $article->updated_at?->toAtomString(),
            'author' => [
                '@type' => 'Person',
                'name' => $article->author?->name ?? site_setting('site_name', config('app.name')),
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => site_setting('site_name', config('app.name')),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('images/logo/herakos-mark.svg'),
                ],
            ],
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $canonical,
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Artikel', 'item' => route('public.articles.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $article->title, 'item' => $canonical],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endpush

@section('content')
    <div class="border-b border-slate-100 bg-gradient-to-b from-emerald-50/60 to-white">
        <div class="mx-auto max-w-6xl px-4 pt-6 pb-8 sm:px-6">
            <nav class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-emerald-700">Beranda</a>
                <span>/</span>
                <a href="{{ route('public.articles.index') }}" class="hover:text-emerald-700">Artikel</a>
                <span>/</span>
                <span class="text-slate-700">{{ \Illuminate\Support\Str::limit($article->title, 60) }}</span>
            </nav>
        </div>
    </div>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <div class="grid gap-10 lg:grid-cols-12">
            <article class="min-w-0 lg:col-span-8">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    @if ($article->category)
                        <a href="{{ route('public.articles.index', ['kategori' => $article->category]) }}" class="rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-700 hover:bg-emerald-100">{{ $article->category }}</a>
                    @endif
                    <span class="text-slate-400">{{ $article->published_at?->translatedFormat('d F Y') }}</span>
                    <span class="text-slate-300">&middot;</span>
                    <span class="text-slate-400">{{ $article->readingTime() }} menit baca</span>
                    <span class="text-slate-300">&middot;</span>
                    <span class="text-slate-400">{{ number_format($article->views, 0, ',', '.') }} kali dibaca</span>
                </div>
                <h1 class="mt-3 text-3xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl">{{ $article->title }}</h1>
                @if ($article->excerpt)
                    <p class="mt-3 text-base leading-7 text-slate-600">{{ $article->excerpt }}</p>
                @endif

                @if ($article->coverUrl())
                    <div class="mt-6 overflow-hidden rounded-3xl border border-slate-200/80 bg-slate-100 shadow-sm">
                        <img src="{{ $article->coverUrl() }}" alt="{{ $article->title }}" class="aspect-[16/8] w-full object-cover">
                    </div>
                @endif

                <div class="article-body mt-8 max-w-none">
                    {!! $bodyHtml !!}
                </div>

                <div class="mt-10 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-slate-50 px-5 py-4 text-sm">
                    <p class="text-slate-600">
                        Ditulis oleh <span class="font-semibold text-slate-900">{{ $article->author?->name ?? 'Tim '.site_setting('site_name', config('app.name')) }}</span>
                    </p>
                    <a href="{{ route('public.articles.index') }}" class="font-semibold text-emerald-700 hover:underline">&larr; Semua artikel</a>
                </div>
            </article>

            <aside class="min-w-0 space-y-6 lg:col-span-4">
                <div class="rounded-3xl bg-emerald-600 p-6 text-white">
                    <p class="text-lg font-extrabold">Siap mengelola kos lebih rapi?</p>
                    <p class="mt-2 text-sm leading-6 text-emerald-50">Coba Herakos gratis 14 hari: tagihan otomatis, portal penghuni, kuitansi PDF, dan laporan keuangan.</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('register') }}" class="inline-flex rounded-xl bg-white px-4 py-2 text-sm font-bold text-emerald-700 hover:bg-emerald-50">Daftar gratis</a>
                        <a href="{{ route('public.pricing') }}" class="inline-flex rounded-xl bg-emerald-900/40 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-900/60">Lihat harga</a>
                    </div>
                </div>

                @if ($related->isNotEmpty())
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                        <p class="text-sm font-extrabold text-slate-900">Artikel terkait</p>
                        <ul class="mt-3 space-y-4">
                            @foreach ($related as $item)
                                @php($card = $item->toPublicCard())
                                <li class="flex gap-3">
                                    @if ($card['cover_url'])
                                        <img src="{{ $card['cover_url'] }}" alt="" class="h-16 w-24 shrink-0 rounded-xl object-cover" loading="lazy">
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ $card['url'] }}" class="line-clamp-2 text-sm font-bold leading-5 text-slate-800 hover:text-emerald-700">{{ $item->title }}</a>
                                        <p class="mt-1 text-[11px] text-slate-400">{{ $card['published_label'] }} &middot; {{ $card['reading_time'] }} menit</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>
        </div>
    </div>
@endsection
