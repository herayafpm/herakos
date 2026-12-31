<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    public function index(): Response
    {
        $articles = Article::query()->with('author')->orderByDesc('published_at')->orderByDesc('id')->get();

        return Inertia::render('Platform/Articles/Index', [
            'articles' => $articles->map(fn (Article $article): array => [
                'id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
                'category' => $article->category,
                'is_published' => $article->is_published,
                'published_at' => $article->published_at?->format('Y-m-d H:i'),
                'published_label' => $article->published_at?->translatedFormat('d F Y'),
                'views' => $article->views,
                'author' => $article->author?->name,
                'public_url' => $article->isLive() ? route('public.articles.show', $article->slug) : null,
                'cover_url' => $article->coverUrl(),
            ])->all(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Platform/Articles/Form', [
            'article' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateArticle($request);
        $data = $this->extractData($request, $validated);
        $data['slug'] = $this->uniqueSlug($validated['slug'] ?: $validated['title']);
        $data['author_id'] = $request->user()->id;

        if ($data['is_published'] && ! $data['published_at']) {
            $data['published_at'] = now();
        }

        if ($request->hasFile('cover')) {
            $data['cover_image'] = $request->file('cover')->store('articles', 'public');
        }

        Article::create($data);

        return redirect()->route('platform.articles.index')->with('success', 'Artikel berhasil dibuat.');
    }

    public function edit(Article $article): Response
    {
        return Inertia::render('Platform/Articles/Form', [
            'article' => [
                'id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
                'category' => $article->category,
                'excerpt' => $article->excerpt,
                'body' => $article->body,
                'meta_title' => $article->meta_title,
                'meta_description' => $article->meta_description,
                'is_published' => $article->is_published,
                'published_at' => $article->published_at?->format('Y-m-d\TH:i'),
                'cover_url' => $article->coverUrl(),
                'public_url' => $article->isLive() ? route('public.articles.show', $article->slug) : null,
            ],
        ]);
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $validated = $this->validateArticle($request, $article);
        $data = $this->extractData($request, $validated);
        $data['slug'] = $this->uniqueSlug($validated['slug'] ?: $validated['title'], $article->id);

        if ($data['is_published'] && ! $data['published_at']) {
            $data['published_at'] = $article->published_at ?? now();
        }

        if ($request->hasFile('cover')) {
            if ($article->cover_image) {
                Storage::disk('public')->delete($article->cover_image);
            }

            $data['cover_image'] = $request->file('cover')->store('articles', 'public');
        }

        $article->update($data);

        return redirect()->route('platform.articles.index')->with('success', 'Artikel berhasil diperbarui.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        if ($article->cover_image) {
            Storage::disk('public')->delete($article->cover_image);
        }

        $article->delete();

        return back()->with('success', 'Artikel berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateArticle(Request $request, ?Article $existing = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:180', 'alpha_dash'],
            'category' => ['nullable', 'string', 'max:60'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:60000'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'is_published' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'cover.mimes' => 'Sampul harus berupa JPG, PNG, atau WEBP.',
            'cover.max' => 'Ukuran sampul maksimal 4 MB.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function extractData(Request $request, array $validated): array
    {
        return [
            'title' => $validated['title'],
            'category' => $validated['category'] ?? null,
            'excerpt' => $validated['excerpt'] ?? null,
            'body' => $validated['body'],
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'is_published' => $request->boolean('is_published'),
            'published_at' => ! empty($validated['published_at']) ? $validated['published_at'] : null,
        ];
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'artikel';
        $slug = $base;
        $counter = 2;

        while (Article::query()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
