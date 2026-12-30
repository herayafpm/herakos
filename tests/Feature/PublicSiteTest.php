<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Inquiry;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyQris;
use App\Models\Unit;
use App\Notifications\AppMailNotification;
use App\Services\BookingService;
use Database\Factories\PropertyQrisFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_only_published_properties_and_never_exposes_qris_payload(): void
    {
        $published = Property::factory()->create([
            'name' => 'Kos Melati Jaya',
            'slug' => 'kos-melati-jaya',
            'city' => 'Semarang',
            'cover_image' => null,
        ]);
        Unit::factory()->create([
            'property_id' => $published->id,
            'name' => 'Kamar A1',
            'price' => 1500000,
            'status' => Unit::STATUS_ACTIVE,
        ]);
        PropertyQris::factory()->create(['property_id' => $published->id]);

        Property::factory()->unpublished()->create(['name' => 'Properti Rahasia']);

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('Kos Melati Jaya');
        $home->assertDontSee('Properti Rahasia');
        $home->assertDontSee('ID.CO.QRIS.WWW');

        $index = $this->get('/properti?city=Semarang&type=kos&max_price=2000000');
        $index->assertOk();
        $index->assertSee('Kos Melati Jaya');
        $index->assertDontSee('Properti Rahasia');

        $filteredOut = $this->get('/properti?max_price=100000');
        $filteredOut->assertOk();
        $filteredOut->assertDontSee('Kos Melati Jaya');
    }

    public function test_public_pages_use_herakos_branding_logo_and_open_graph_image(): void
    {
        $property = Property::factory()->create([
            'name' => 'Kos Melati Jaya',
            'slug' => 'kos-melati-jaya',
            'cover_image' => null,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Herakos')
            ->assertSee('images/logo/herakos-mark.svg', false)
            ->assertSee('images/logo/herakos-og.png', false)
            ->assertSee('favicon.svg', false)
            ->assertSee('href="/site.webmanifest"', false);

        $this->get('/properti/kos-melati-jaya')
            ->assertOk()
            ->assertSee('images/logo/herakos-mark.svg', false)
            ->assertSee('images/logo/herakos-og.png', false);

        foreach ([
            'images/logo/herakos-mark.svg',
            'images/logo/herakos-logo.svg',
            'images/logo/herakos-logo-white.svg',
            'images/logo/herakos-logo.png',
            'images/logo/herakos-og.png',
            'favicon.svg',
            'favicon.ico',
            'apple-touch-icon.png',
            'icons/icon-192.png',
            'icons/icon-512.png',
            'site.webmanifest',
            'sw.js',
            'offline.html',
            'images/pwa/screenshot-wide.png',
            'images/pwa/screenshot-mobile.png',
        ] as $asset) {
            $this->assertFileExists(public_path($asset));
        }
    }

    public function test_pwa_manifest_service_worker_and_offline_page_are_complete(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('site.webmanifest')), true);

        $this->assertIsArray($manifest);
        $this->assertSame('Herakos', $manifest['short_name']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#059669', $manifest['theme_color']);
        $this->assertNotEmpty($manifest['shortcuts']);
        $this->assertNotEmpty($manifest['screenshots']);

        $iconSizes = collect($manifest['icons'])->pluck('sizes')->all();
        $this->assertContains('192x192', $iconSizes);
        $this->assertContains('512x512', $iconSizes);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }

        $expectedScreenshots = ['wide' => [1280, 720], 'narrow' => [720, 1280]];

        foreach ($manifest['screenshots'] as $screenshot) {
            $path = public_path(ltrim($screenshot['src'], '/'));
            $this->assertFileExists($path);
            [$width, $height] = getimagesize($path) ?: [0, 0];
            $this->assertSame($expectedScreenshots[$screenshot['form_factor']], [$width, $height]);
            $this->assertSame($width.'x'.$height, $screenshot['sizes']);
        }

        $sw = (string) file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("const OFFLINE_URL = '/offline.html'", $sw);
        $this->assertStringContainsString('notificationclick', $sw);
        $this->assertStringContainsString("addEventListener('push'", $sw);
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringContainsString('caches.match(OFFLINE_URL)', $sw);
        $this->assertStringContainsString("request.headers.get('X-Inertia') === 'true'", $sw);

        $offline = (string) file_get_contents(public_path('offline.html'));
        $this->assertStringContainsString('Anda sedang offline', $offline);
        $this->assertStringContainsString('/images/logo/herakos-mark.svg', $offline);
    }

    public function test_property_detail_page_renders_units_facilities_and_bank_accounts(): void
    {
        $property = Property::factory()->create([
            'name' => 'Griya Asri Kontrakan',
            'slug' => 'griya-asri-kontrakan',
            'type' => 'kontrakan',
            'description' => 'Kontrakan nyaman untuk keluarga.',
        ]);
        $property->facilities()->attach(Facility::factory()->create(['name' => 'Carport'])->id);
        Unit::factory()->wholeUnit()->create([
            'property_id' => $property->id,
            'name' => 'Rumah Type 36',
            'price' => 3500000,
            'status' => Unit::STATUS_ACTIVE,
        ]);
        BankAccount::factory()->create([
            'property_id' => $property->id,
            'bank_name' => 'BNI',
            'account_number' => '0987654321',
            'account_holder' => 'Rina Wijaya',
        ]);

        $response = $this->get('/properti/griya-asri-kontrakan');

        $response->assertOk();
        $response->assertSee('Griya Asri Kontrakan');
        $response->assertSee('Rumah Type 36');
        $response->assertSee('Carport');
        $response->assertSee('0987654321');
        $response->assertSee('wa.me', false);

        $hidden = Property::factory()->unpublished()->create(['slug' => 'properti-tersembunyi']);
        $this->get('/properti/'.$hidden->slug)->assertNotFound();
        $this->get('/properti/tidak-ada')->assertNotFound();
    }

    public function test_sitemap_and_robots_are_available_to_search_engines(): void
    {
        $published = Property::factory()->create(['slug' => 'kos-melati-jaya']);
        Property::factory()->unpublished()->create(['slug' => 'kos-belum-terbit']);

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $sitemap->assertSee('<urlset', false);
        $sitemap->assertSee($published->slug);
        $sitemap->assertDontSee('kos-belum-terbit');

        $robots = $this->get('/robots.txt');
        $robots->assertOk();
        $robots->assertSee('Disallow: /manage', false);
        $robots->assertSee('Disallow: /portal', false);
        $robots->assertSee('Sitemap: '.url('/sitemap.xml'), false);
    }

    public function test_visitor_can_submit_an_inquiry_and_honeypot_submissions_are_ignored(): void
    {
        $property = Property::factory()->create(['name' => 'Kos Melati Jaya']);
        $unit = Unit::factory()->create(['property_id' => $property->id]);

        $response = $this->from('/properti/'.$property->slug)->post('/tanya', [
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'name' => 'Calon Penghuni',
            'phone' => '081234567890',
            'email' => 'calon@example.com',
            'message' => 'Apakah kamar masih tersedia bulan depan?',
        ]);

        $response->assertRedirect('/properti/'.$property->slug);
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('inquiries', [
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'name' => 'Calon Penghuni',
            'phone' => '081234567890',
            'status' => 'new',
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'inquiry.created']);

        Inquiry::query()->delete();

        $this->post('/tanya', [
            'name' => 'Bot',
            'phone' => '000',
            'website' => 'http://spam.example.com',
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_guest_can_create_booking_then_submit_dp_payment_via_booking_page(): void
    {
        Storage::fake('local');

        $property = Property::factory()->create([
            'name' => 'Kos Melati Jaya',
            'dp_type' => 'percent',
            'dp_value' => 20,
            'booking_hold_minutes' => 60,
        ]);
        $unit = Unit::factory()->create([
            'property_id' => $property->id,
            'name' => 'Kamar A1',
            'price' => 1500000,
            'billing_cycle' => 'monthly',
        ]);
        PropertyQris::factory()->create([
            'property_id' => $property->id,
            'payload' => PropertyQrisFactory::staticPayload('Kos Melati Jaya', 'Semarang', 'ID1020000000001'),
        ]);
        BankAccount::factory()->create(['property_id' => $property->id]);

        $start = today()->addDays(4);

        $create = $this->post('/booking', [
            'unit_id' => $unit->id,
            'start_date' => $start->toDateString(),
            'duration_count' => 1,
            'guest_name' => 'Tamu Pertama',
            'guest_email' => 'tamu.pertama@example.com',
            'guest_phone' => '081234567890',
            'notes' => 'Datang sore.',
        ]);

        $booking = Booking::query()->firstOrFail();

        $create->assertRedirect(route('public.booking.show', $booking->guest_token));

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->status);
        $this->assertSame(300000.0, (float) $booking->dp_amount);
        $this->assertSame('Tamu Pertama', $booking->guest_name);

        $show = $this->get(route('public.booking.show', $booking->guest_token));
        $show->assertOk();
        $show->assertSee($booking->booking_code);
        $show->assertSee('Kamar A1');
        $show->assertSee('Kos Melati Jaya');
        $show->assertDontSee('ID.CO.QRIS.WWW');

        $pay = $this->post(route('public.booking.pay', $booking->guest_token), [
            'method' => 'qris',
            'proof' => UploadedFile::fake()->image('bukti-qris.jpg'),
            'notes' => 'Sudah scan QRIS',
        ]);

        $pay->assertRedirect(route('public.booking.show', $booking->guest_token));
        $pay->assertSessionHas('success');

        $booking->refresh();

        $this->assertSame(Booking::STATUS_WAITING_VERIFICATION, $booking->status);
        $this->assertNull($booking->expires_at);
        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'property_id' => $property->id,
            'amount' => 300000,
            'method' => Payment::METHOD_QRIS,
            'status' => Payment::STATUS_PENDING,
            'notes' => 'Sudah scan QRIS',
        ]);

        $payment = Payment::query()->where('booking_id', $booking->id)->firstOrFail();
        $this->assertNotNull($payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);

        $afterPay = $this->get(route('public.booking.show', $booking->guest_token));
        $afterPay->assertOk();
        $afterPay->assertSee($booking->booking_code);
    }

    public function test_booking_page_expires_stale_hold_and_blocks_new_dp_payment_afterwards(): void
    {
        Storage::fake('local');

        $property = Property::factory()->create();
        $unit = Unit::factory()->create(['property_id' => $property->id]);

        $booking = Booking::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'start_date' => today()->addDays(3)->toDateString(),
            'duration_count' => 1,
            'billing_cycle' => 'monthly',
            'rent_amount' => 1500000,
            'total_rent' => 1500000,
            'dp_amount' => 300000,
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'expires_at' => now()->subMinutes(5),
        ]);

        $this->get(route('public.booking.show', $booking->guest_token))->assertOk();

        $this->assertSame(Booking::STATUS_EXPIRED, $booking->fresh()->status);

        $this->post(route('public.booking.pay', $booking->guest_token), [
            'method' => 'transfer',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_booking_qris_payment_is_rejected_when_property_qris_is_inactive_or_missing(): void
    {
        Storage::fake('local');

        $property = Property::factory()->create();
        $unit = Unit::factory()->create(['property_id' => $property->id]);
        $booking = app(BookingService::class)->createHold($unit, [
            'start_date' => today()->addDays(2)->toDateString(),
            'duration_count' => 1,
            'guest_name' => 'Tamu QRIS',
            'guest_email' => 'tamu.qris@example.com',
            'guest_phone' => '081234567890',
        ]);

        $this->post(route('public.booking.pay', $booking->guest_token), [
            'method' => 'qris',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasErrors('method');

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->fresh()->status);
        $this->assertDatabaseCount('payments', 0);

        PropertyQris::factory()->inactive()->create(['property_id' => $property->id]);

        $this->post(route('public.booking.pay', $booking->guest_token), [
            'method' => 'qris',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasErrors('method');

        $this->post(route('public.booking.pay', $booking->guest_token), [
            'method' => 'transfer',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'method' => Payment::METHOD_TRANSFER,
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    public function test_guest_can_cancel_a_pending_booking_from_the_public_page(): void
    {
        $property = Property::factory()->create();
        $unit = Unit::factory()->create(['property_id' => $property->id]);
        $booking = app(BookingService::class)->createHold($unit, [
            'start_date' => today()->addDays(2)->toDateString(),
            'duration_count' => 1,
            'guest_name' => 'Tamu Batal',
            'guest_email' => 'tamu.batal@example.com',
            'guest_phone' => '081234567890',
        ]);

        $this->post(route('public.booking.cancel', $booking->guest_token))
            ->assertRedirect(route('public.booking.show', $booking->guest_token))
            ->assertSessionHas('success');

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
    }

    public function test_legal_pages_are_available_and_linked_from_the_public_site(): void
    {
        $this->get('/kebijakan-privasi')
            ->assertOk()
            ->assertSee('Kebijakan Privasi')
            ->assertSee('Data yang Kami Kumpulkan');

        $this->get('/syarat-ketentuan')
            ->assertOk()
            ->assertSee('Syarat &amp; Ketentuan', false)
            ->assertSee('Booking Online');

        $this->get('/')
            ->assertOk()
            ->assertSee('Kebijakan Privasi')
            ->assertSee('Syarat &amp; Ketentuan', false);
    }

    public function test_property_page_shows_map_embed_and_legal_consent_links(): void
    {
        $property = Property::factory()->create([
            'slug' => 'kos-dengan-peta',
            'latitude' => -7.0512,
            'longitude' => 110.4381,
        ]);

        $this->get('/properti/kos-dengan-peta')
            ->assertOk()
            ->assertSee('output=embed', false)
            ->assertSee('Peta lokasi '.$property->name)
            ->assertSee('Kebijakan Privasi')
            ->assertSee('Syarat &amp; Ketentuan', false);
    }

    public function test_custom_error_pages_are_branded(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan')->assertSee('Herakos');

        $titles = [
            403 => 'Akses ditolak',
            404 => 'Halaman tidak ditemukan',
            419 => 'Sesi sudah berakhir',
            429 => 'Terlalu banyak permintaan',
            500 => 'Terjadi kesalahan server',
            503 => 'Layanan sedang dalam pemeliharaan',
        ];

        foreach ($titles as $code => $title) {
            $html = view('errors.'.$code)->render();
            $this->assertStringContainsString($title, $html);
            $this->assertStringContainsString('Herakos', $html);
        }
    }

    public function test_notification_emails_use_herakos_branded_theme(): void
    {
        $html = (string) (new AppMailNotification(
            'Undangan bergabung di Herakos',
            ['Anda diundang untuk bergabung sebagai staf.'],
            'https://example.test/undangan/token',
            'Aktifkan akun',
        ))->toMail(new AnonymousNotifiable)->render();

        $this->assertStringContainsString('#047857', $html);
        $this->assertStringContainsString('#f0fdfa', $html);
        $this->assertStringNotContainsString('#16a34a', $html);
        $this->assertStringContainsString('Herakos', $html);
        $this->assertStringContainsString('Aktifkan akun', $html);
    }
}
