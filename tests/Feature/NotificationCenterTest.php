<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->seed();
    }

    public function test_guests_cannot_access_notification_routes(): void
    {
        $this->get('/notifikasi')->assertRedirect('/masuk');
        $this->get('/notifikasi/terbaru', ['Accept' => 'application/json'])->assertUnauthorized();
        $this->post('/notifikasi/baca-semua')->assertRedirect('/masuk');
    }

    public function test_notify_email_creates_in_app_notification_that_can_be_read_and_marked(): void
    {
        $tenant = User::query()->where('email', 'penghuni@herakos.test')->firstOrFail();
        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();

        notify_email(
            $tenant->email,
            'Pembayaran terverifikasi',
            ['Tagihan INV-TEST telah diverifikasi.', 'Terima kasih.'],
            'http://localhost/portal/tagihan/3',
        );

        $this->assertDatabaseHas('notifications', ['notifiable_id' => $tenant->id, 'read_at' => null]);

        $notification = $tenant->notifications()->firstOrFail();
        $this->assertSame('Pembayaran terverifikasi', $notification->data['title']);
        $this->assertSame('/portal/tagihan/3', $notification->data['url']);

        $this->actingAs($tenant)
            ->get('/portal')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.unread_count', 1)
                ->where('notifications.items.0.title', 'Pembayaran terverifikasi'));

        $latest = $this->actingAs($tenant)->getJson('/notifikasi/terbaru')->assertOk();
        $latest->assertJsonPath('unread_count', 1);
        $latest->assertJsonPath('items.0.id', $notification->id);
        $latest->assertJsonPath('items.0.url', '/portal/tagihan/3');

        // Pengguna lain tidak dapat menandai notifikasi milik penghuni.
        $this->actingAs($owner)->post("/notifikasi/{$notification->id}/baca")->assertNotFound();

        $this->actingAs($tenant)->post("/notifikasi/{$notification->id}/baca")->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($tenant)
            ->get('/notifikasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index')
                ->where('unread_count', 0)
                ->where('items.total', 1));

        notify_email($tenant->email, 'Notifikasi kedua', ['Isi kedua.']);
        $this->assertSame(1, $tenant->unreadNotifications()->count());

        $this->actingAs($tenant)
            ->postJson('/notifikasi/baca-semua')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertSame(0, $tenant->unreadNotifications()->count());
    }

    public function test_public_inquiry_and_invoice_payment_submission_notify_the_right_staff(): void
    {
        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();
        $finance = User::query()->where('email', 'keuangan@herakos.test')->firstOrFail();
        $operations = User::query()->where('email', 'operasional@herakos.test')->firstOrFail();
        $tenantUser = User::query()->where('email', 'penghuni@herakos.test')->firstOrFail();

        $property = Property::query()->where('slug', 'kos-melati-jaya')->firstOrFail();

        $this->post('/tanya', [
            'property_id' => $property->id,
            'name' => 'Calon Penghuni Baru',
            'phone' => '081234567899',
            'message' => 'Apakah ada kamar kosong bulan depan?',
        ])->assertSessionHas('success');

        $ownerTitles = $owner->notifications()->get()->pluck('data.title')->all();
        $this->assertContains('Pesan baru dari Calon Penghuni Baru', $ownerTitles);
        $this->assertSame('/manage/prospek', $owner->notifications()->first()->data['url']);

        // Operasional memiliki inquiries.manage sehingga ikut mendapat notifikasi prospek;
        // Keuangan tidak memiliki inquiries.manage sehingga belum mendapat notifikasi.
        $this->assertSame(1, $operations->unreadNotifications()->count());
        $this->assertSame(0, $finance->unreadNotifications()->count());

        $invoice = Invoice::query()
            ->whereHas('tenancy', fn ($query) => $query->whereHas('tenant', fn ($inner) => $inner->where('user_id', $tenantUser->id)))
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
            ->whereDoesntHave('payments', fn ($query) => $query->where('status', Payment::STATUS_PENDING))
            ->firstOrFail();

        $this->actingAs($tenantUser)->post(route('portal.invoices.pay', $invoice), [
            'method' => 'transfer',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect(route('portal.invoices.show', $invoice));

        $this->assertContains('Bukti pembayaran menunggu verifikasi', $owner->notifications()->get()->pluck('data.title')->all());
        $this->assertContains('Bukti pembayaran menunggu verifikasi', $finance->notifications()->get()->pluck('data.title')->all());
        $this->assertSame(1, $finance->unreadNotifications()->count());

        // Operasional tidak memiliki payments.verify → tidak mendapat notifikasi pembayaran.
        $this->assertSame(1, $operations->unreadNotifications()->count());
        $this->assertNotContains('Bukti pembayaran menunggu verifikasi', $operations->notifications()->get()->pluck('data.title')->all());
    }

    public function test_new_booking_hold_notifies_owner_and_staff_with_booking_permission(): void
    {
        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();
        $operations = User::query()->where('email', 'operasional@herakos.test')->firstOrFail();
        $finance = User::query()->where('email', 'keuangan@herakos.test')->firstOrFail();

        $ownerBefore = $owner->unreadNotifications()->count();
        $operationsBefore = $operations->unreadNotifications()->count();
        $financeBefore = $finance->unreadNotifications()->count();

        $property = Property::factory()->create(['name' => 'Kos Notifikasi']);
        $unit = Unit::factory()->create([
            'property_id' => $property->id,
            'name' => 'Kamar N1',
            'status' => Unit::STATUS_ACTIVE,
            'price' => 1500000,
            'billing_cycle' => 'monthly',
        ]);

        $booking = app(BookingService::class)->createHold($unit, [
            'start_date' => today()->addDays(5)->toDateString(),
            'duration_count' => 1,
            'guest_name' => 'Tamu Notifikasi',
            'guest_email' => 'tamu.notifikasi@example.com',
            'guest_phone' => '081234567890',
        ]);

        $title = "Booking baru: {$booking->booking_code}";

        $this->assertContains($title, $owner->notifications()->get()->pluck('data.title')->all());
        $this->assertSame($ownerBefore + 1, $owner->unreadNotifications()->count());

        // Staf hanya menerima notifikasi untuk properti yang ditugaskan; properti baru ini bukan milik staf.
        $this->assertNotContains($title, $operations->notifications()->get()->pluck('data.title')->all());
        $this->assertSame($operationsBefore, $operations->unreadNotifications()->count());
        $this->assertSame($financeBefore, $finance->unreadNotifications()->count());
    }
}
