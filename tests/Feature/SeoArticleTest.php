<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeoArticleTest extends TestCase
{
    use RefreshDatabase;

    private function platformAdmin(): User
    {
        return User::factory()->create([
            'email' => 'platform@example.com',
            'role' => User::ROLE_PLATFORM,
            'is_platform_admin' => true,
            'organization_id' => null,
        ]);
    }

    private function article(array $attributes = []): Article
    {
        return Article::create([
            'title' => 'Artikel Uji',
            'slug' => 'artikel-uji-'.uniqid(),
            'category' => 'Tips Kos',
            'excerpt' => 'Ringkasan artikel uji.',
            'body' => "Paragraf pembuka artikel.\n\n## Sub-judul penting\n\n- Poin pertama\n- Poin kedua\n\n**Kesimpulan** tebal.",
            'is_published' => true,
            'published_at' => now()->subDay(),
            'views' => 0,
            ...$attributes,
        ]);
    }

    public function test_public_article_index_only_lists_live_published_articles_and_supports_filters(): void
    {
        $live = $this->article(['title' => 'Panduan Harga Sewa Kos', 'slug' => 'panduan-harga', 'category' => 'Tips Kos']);
        $this->article(['title' => 'Artikel Draf', 'slug' => 'masih-draf', 'is_published' => false]);
        $this->article(['title' => 'Artikel Terjadwal', 'slug' => 'terjadwal', 'published_at' => now()->addDay()]);
        $this->article(['title' => 'Strategi Keuangan', 'slug' => 'strategi-keuangan', 'category' => 'Keuangan']);

        $this->get('/artikel')
            ->assertOk()
            ->assertSee('Panduan Harga Sewa Kos')
            ->assertSee('Strategi Keuangan')
            ->assertDontSee('Artikel Draf')
            ->assertDontSee('Artikel Terjadwal')
            ->assertSee('Wawasan untuk pemilik');

        $this->get('/artikel?kategori=Keuangan')
            ->assertOk()
            ->assertSee('Strategi Keuangan')
            ->assertDontSee('Panduan Harga Sewa Kos');

        $this->get('/artikel?q=deposit')
            ->assertOk()
            ->assertDontSee('Panduan Harga Sewa Kos');

        $this->assertSame(0, Article::query()->where('id', $live->id)->value('views'));
    }

    public function test_article_show_renders_markdown_seo_metadata_and_increments_views(): void
    {
        $article = $this->article([
            'title' => 'Panduan Harga Sewa Kos',
            'slug' => 'panduan-harga-sewa',
            'meta_title' => 'Meta Judul Khusus',
            'meta_description' => 'Meta deskripsi khusus untuk Google.',
            'views' => 5,
        ]);

        $response = $this->get('/artikel/panduan-harga-sewa');

        $response->assertOk()
            ->assertSee('Panduan Harga Sewa Kos')
            ->assertSee('Meta Judul Khusus')
            ->assertSee('Meta deskripsi khusus untuk Google.')
            ->assertSee('<h2>Sub-judul penting</h2>', false)
            ->assertSee('<strong>Kesimpulan</strong>', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('article:published_time', false);

        $this->assertSame(6, $article->fresh()->views);

        $draft = $this->article(['slug' => 'draf-rahasia', 'is_published' => false]);
        $this->get('/artikel/draf-rahasia')->assertNotFound();

        $future = $this->article(['slug' => 'terjadwal-besok', 'published_at' => now()->addDay()]);
        $this->get('/artikel/terjadwal-besok')->assertNotFound();

        $this->assertNotNull($draft);
        $this->assertNotNull($future);
    }

    public function test_sitemap_includes_articles_pricing_and_legal_pages(): void
    {
        $this->article(['title' => 'Artikel Sitemap', 'slug' => 'artikel-sitemap']);
        $this->article(['title' => 'Draf Sitemap', 'slug' => 'draf-sitemap', 'is_published' => false]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $xml = $response->getContent();
        $this->assertStringContainsString(route('public.articles.show', 'artikel-sitemap'), $xml);
        $this->assertStringNotContainsString(route('public.articles.show', 'draf-sitemap'), $xml);
        $this->assertStringContainsString(route('public.articles.index'), $xml);
        $this->assertStringContainsString(route('public.pricing'), $xml);
        $this->assertStringContainsString(route('legal.privacy'), $xml);
    }

    public function test_platform_admin_can_create_update_and_delete_articles_with_cover_upload(): void
    {
        Storage::fake('public');
        $platform = $this->platformAdmin();

        $this->actingAs($platform)
            ->get('/platform/artikel')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Platform/Articles/Index')->has('articles', 0));

        $this->actingAs($platform)
            ->post('/platform/artikel', [
                'title' => '7 Kesalahan Pengelolaan Kos Pemula',
                'slug' => '',
                'category' => 'Tips Pemilik',
                'excerpt' => 'Ringkasan kesalahan umum pengelola kos pemula.',
                'body' => "## Pendahuluan\n\nIsi artikel yang cukup panjang untuk diuji.",
                'meta_title' => '7 Kesalahan Pengelolaan Kos',
                'meta_description' => 'Pelajari 7 kesalahan umum pengelolaan kos pemula dan cara menghindarinya.',
                'is_published' => true,
                'published_at' => '',
                'cover' => UploadedFile::fake()->image('cover.jpg', 1200, 675),
            ])
            ->assertRedirect('/platform/artikel')
            ->assertSessionHas('success');

        $article = Article::query()->firstOrFail();
        $this->assertSame('7-kesalahan-pengelolaan-kos-pemula', $article->slug);
        $this->assertSame($platform->id, $article->author_id);
        $this->assertTrue($article->is_published);
        $this->assertNotNull($article->published_at);
        $this->assertNotNull($article->cover_image);
        Storage::disk('public')->assertExists($article->cover_image);
        $oldCover = $article->cover_image;

        $this->get('/artikel/7-kesalahan-pengelolaan-kos-pemula')
            ->assertOk()
            ->assertSee('7 Kesalahan Pengelolaan Kos Pemula')
            ->assertSee('7 Kesalahan Pengelolaan Kos');

        $this->actingAs($platform)
            ->get("/platform/artikel/{$article->id}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Platform/Articles/Form')->where('article.id', $article->id));

        $this->actingAs($platform)
            ->put("/platform/artikel/{$article->id}", [
                'title' => '7 Kesalahan Pengelolaan Kos Pemula (Edisi Revisi)',
                'slug' => 'kesalahan-pengelolaan-kos',
                'category' => 'Tips Pemilik',
                'excerpt' => 'Ringkasan revisi.',
                'body' => 'Isi artikel yang sudah direvisi.',
                'is_published' => true,
                'published_at' => now()->subHour()->format('Y-m-d\TH:i'),
                'cover' => UploadedFile::fake()->image('cover-baru.jpg', 1200, 675),
            ])
            ->assertRedirect('/platform/artikel')
            ->assertSessionHas('success');

        $article->refresh();
        $this->assertSame('kesalahan-pengelolaan-kos', $article->slug);
        $this->assertStringContainsString('Edisi Revisi', $article->title);
        $this->assertNotSame($oldCover, $article->cover_image);
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertExists($article->cover_image);
        $newCover = $article->cover_image;

        $this->actingAs($platform)
            ->delete("/platform/artikel/{$article->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('articles', ['id' => $article->id]);
        Storage::disk('public')->assertMissing($newCover);
    }

    public function test_article_validation_and_platform_admin_only_access(): void
    {
        $platform = $this->platformAdmin();

        $this->actingAs($platform)
            ->post('/platform/artikel', ['title' => '', 'body' => ''])
            ->assertSessionHasErrors(['title', 'body']);

        $owner = User::factory()->manager()->create();
        $this->actingAs($owner)->get('/platform/artikel')->assertForbidden();
        $this->actingAs($owner)->post('/platform/artikel', ['title' => 'X', 'body' => 'Y'])->assertForbidden();

        $this->actingAs($platform)
            ->get('/platform/artikel/baru')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Platform/Articles/Form')->where('article', null));
    }
}
