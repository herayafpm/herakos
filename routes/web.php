<?php

use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\BookingController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\InquiryController;
use App\Http\Controllers\Public\LegalController;
use App\Http\Controllers\Public\PricingController;
use App\Http\Controllers\Public\PropertyController;
use App\Models\Article;
use App\Models\Property;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/properti', [PropertyController::class, 'index'])->name('public.properties.index');
Route::get('/properti/{property:slug}', [PropertyController::class, 'show'])->name('public.properties.show');

Route::get('/kebijakan-privasi', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/syarat-ketentuan', [LegalController::class, 'terms'])->name('legal.terms');

Route::get('/harga', [PricingController::class, 'index'])->name('public.pricing');
Route::get('/artikel', [ArticleController::class, 'index'])->name('public.articles.index');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('public.articles.show');

Route::post('/tanya', [InquiryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('public.inquiries.store');

Route::post('/booking', [BookingController::class, 'store'])
    ->middleware('throttle:12,1')
    ->name('public.booking.store');
Route::get('/booking/{booking:guest_token}', [BookingController::class, 'show'])->name('public.booking.show');
Route::post('/booking/{booking:guest_token}/bayar', [BookingController::class, 'pay'])
    ->middleware('throttle:10,1')
    ->name('public.booking.pay');
Route::post('/booking/{booking:guest_token}/batal', [BookingController::class, 'cancel'])->name('public.booking.cancel');

Route::get('/robots.txt', function () {
    $lines = [
        'User-agent: *',
        'Allow: /',
        'Disallow: /manage',
        'Disallow: /portal',
        'Disallow: /booking/',
        'Sitemap: '.url('/sitemap.xml'),
    ];

    return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');

Route::get('/sitemap.xml', function () {
    $urls = [
        ['loc' => route('home'), 'changefreq' => 'daily', 'priority' => '1.0'],
        ['loc' => route('public.properties.index'), 'changefreq' => 'daily', 'priority' => '0.9'],
        ['loc' => route('public.pricing'), 'changefreq' => 'monthly', 'priority' => '0.7'],
        ['loc' => route('public.articles.index'), 'changefreq' => 'daily', 'priority' => '0.9'],
        ['loc' => route('legal.privacy'), 'changefreq' => 'yearly', 'priority' => '0.3'],
        ['loc' => route('legal.terms'), 'changefreq' => 'yearly', 'priority' => '0.3'],
    ];

    foreach (Property::query()->published()->orderBy('id')->get(['slug', 'updated_at']) as $property) {
        $urls[] = [
            'loc' => route('public.properties.show', $property->slug),
            'lastmod' => $property->updated_at?->toAtomString(),
            'changefreq' => 'weekly',
            'priority' => '0.8',
        ];
    }

    foreach (Article::query()->published()->orderByDesc('published_at')->get(['slug', 'updated_at', 'published_at']) as $article) {
        $urls[] = [
            'loc' => route('public.articles.show', $article->slug),
            'lastmod' => ($article->updated_at ?? $article->published_at)?->toAtomString(),
            'changefreq' => 'monthly',
            'priority' => '0.7',
        ];
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

    foreach ($urls as $url) {
        $xml .= "  <url>\n";
        $xml .= '    <loc>'.e($url['loc'])."</loc>\n";

        if (! empty($url['lastmod'])) {
            $xml .= '    <lastmod>'.e($url['lastmod'])."</lastmod>\n";
        }

        $xml .= '    <changefreq>'.e($url['changefreq'])."</changefreq>\n";
        $xml .= '    <priority>'.e($url['priority'])."</priority>\n";
        $xml .= "  </url>\n";
    }

    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');
