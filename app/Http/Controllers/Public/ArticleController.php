<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $category = trim((string) $request->query('kategori', ''));
        $keyword = trim((string) $request->query('q', ''));

        $query = Article::query()->published()->orderByDesc('published_at')->orderByDesc('id');

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($keyword !== '') {
            $like = '%'.mb_strtolower($keyword).'%';
            $query->where(function ($inner) use ($like): void {
                $inner->whereRaw('lower(title) like ?', [$like])
                    ->orWhereRaw('lower(excerpt) like ?', [$like])
                    ->orWhereRaw('lower(body) like ?', [$like]);
            });
        }

        $articles = $query->paginate(9)->withQueryString();

        $categories = Article::query()
            ->published()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->all();

        $siteName = site_setting('site_name', config('app.name', 'Herakos'));

        return view('public.articles.index', [
            'articles' => $articles,
            'categories' => $categories,
            'activeCategory' => $category,
            'keyword' => $keyword,
            'metaTitle' => 'Artikel & Panduan Kos-Kontrakan | '.$siteName,
            'metaDescription' => 'Tips, panduan, dan strategi mengelola kos serta kontrakan: harga sewa, perjanjian, pembayaran, perawatan properti, dan pengelolaan penghuni.',
            'canonical' => route('public.articles.index'),
        ]);
    }

    public function show(string $slug): View
    {
        $article = Article::query()->with('author')->where('slug', $slug)->firstOrFail();

        if (! $article->isLive()) {
            abort(404);
        }

        Article::query()->whereKey($article->id)->increment('views');
        $article->views++;

        $related = Article::query()
            ->published()
            ->where('id', '!=', $article->id)
            ->when($article->category, fn ($query) => $query->orderByRaw('case when category = ? then 0 else 1 end', [$article->category]))
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('public.articles.show', [
            'article' => $article,
            'bodyHtml' => $article->renderedBody(),
            'related' => $related,
            'metaTitle' => $article->seoTitle().' | '.site_setting('site_name', config('app.name', 'Herakos')),
            'metaDescription' => $article->seoDescription(),
            'ogImage' => $article->coverUrl() ?? asset('images/logo/herakos-og.png'),
            'ogType' => 'article',
            'canonical' => route('public.articles.show', $article->slug),
        ]);
    }
}
