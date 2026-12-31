<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Article;
use App\Models\BankAccount;
use App\Models\BankMutation;
use App\Models\Booking;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Facility;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\MaintenanceTicket;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyPhoto;
use App\Models\PropertyQris;
use App\Models\PropertyUser;
use App\Models\Setting;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\BillingService;
use Carbon\Carbon;
use Database\Factories\PropertyQrisFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    private int $organizationId;

    public function run(): void
    {
        $organization = Organization::query()->updateOrCreate(
            ['slug' => 'herakos'],
            [
                'name' => 'Herakos',
                'plan' => 'business',
                'subscription_status' => Organization::STATUS_ACTIVE,
                'trial_ends_at' => null,
                'subscription_ends_at' => now()->addYears(10),
            ],
        );
        $this->organizationId = $organization->id;

        $this->seedSettings();
        $facilities = $this->seedFacilities();
        $categories = $this->seedExpenseCategories();

        $properties = $this->seedProperties($facilities);

        foreach ($properties as $entry) {
            $entry['property']->update(['organization_id' => $this->organizationId]);
        }

        $users = $this->seedUsers($properties);
        $organization->update(['owner_user_id' => $users['owner']->id]);

        $this->seedTenantsAndBilling($properties, $users);
        $this->seedCommunity($properties, $users);
        $this->seedReconciliation($properties);
        $this->seedBookings($properties, $users);
        $this->seedExpenses($properties, $categories, $users);
        $this->seedInquiries($properties);
        $this->seedArticles($users['platform']);
        $this->seedActivityLogs($properties, $users);
    }

    private function seedSettings(): void
    {
        Setting::set('site_name', 'Herakos');
        Setting::set('site_tagline', 'Kos & kontrakan nyaman, pengelolaan rapi.');
        Setting::set(
            'site_description',
            'Temukan kos dan kontrakan nyaman di Semarang dan Salatiga. Cek ketersediaan unit, ajukan booking online dengan DP, dan bayar sewa via QRIS atau transfer bank.'
        );
        Setting::set('owner_whatsapp', '6281234567890');
        Setting::set('site_address', 'Jl. Melati Raya No. 12, Banyumanik, Semarang, Jawa Tengah 50263');
        Setting::set('footer_note', 'Semua hak dilindungi.');
    }

    /**
     * @return array<string, Facility>
     */
    private function seedFacilities(): array
    {
        $names = [
            'WiFi', 'AC', 'Kamar Mandi Dalam', 'Kasur & Lemari', 'Meja Belajar', 'Parkir Motor', 'Parkir Mobil',
            'Dapur Bersama', 'Laundry', 'CCTV', 'Listrik Termasuk', 'Air Panas', 'Keamanan 24 Jam', 'Carport',
            'Taman', 'Kulkas',
        ];

        $facilities = [];

        foreach ($names as $name) {
            $facilities[$name] = Facility::query()->firstOrCreate(['name' => $name]);
        }

        return $facilities;
    }

    /**
     * @return array<string, ExpenseCategory>
     */
    private function seedExpenseCategories(): array
    {
        $names = ['Listrik', 'Air', 'Internet', 'Kebersihan', 'Perbaikan', 'Gaji & Honor', 'Perlengkapan', 'Pajak & Retribusi', 'Lainnya'];

        $categories = [];

        foreach ($names as $name) {
            $categories[$name] = ExpenseCategory::query()->firstOrCreate(['name' => $name]);
        }

        return $categories;
    }

    /**
     * @param  array<string, Facility>  $facilities
     * @return array<string, array{property: Property, units: array<string, Unit>}>
     */
    private function seedProperties(array $facilities): array
    {
        $melati = Property::query()->updateOrCreate(
            ['slug' => 'kos-melati-jaya'],
            [
                'name' => 'Kos Melati Jaya',
                'type' => 'kos',
                'description' => "Kos nyaman dan tenang di kawasan Banyumanik dengan kamar mandi dalam, AC, WiFi cepat, dan parkir luas. Dekat dengan kampus UNDIP, pusat kuliner, dan akses tol.\n\nLingkungan bersih, penerangan 24 jam, dan pengelola tinggal di lokasi sehingga keamanan lebih terjamin. Harga sudah termasuk listrik, air, dan WiFi.",
                'address' => 'Jl. Melati Raya No. 12, Banyumanik',
                'city' => 'Semarang',
                'province' => 'Jawa Tengah',
                'postal_code' => '50263',
                'latitude' => -7.0500000,
                'longitude' => 110.4200000,
                'whatsapp' => '081234567890',
                'cover_image' => 'properties/demo-kos-melati-jaya.jpg',
                'is_published' => true,
                'booking_enabled' => true,
                'booking_hold_minutes' => 60,
                'dp_type' => 'percent',
                'dp_value' => 20,
                'late_fee_type' => 'fixed',
                'late_fee_value' => 50000,
                'late_fee_grace_days' => 3,
                'sort_order' => 1,
            ],
        );

        $asri = Property::query()->updateOrCreate(
            ['slug' => 'griya-asri-kontrakan'],
            [
                'name' => 'Griya Asri Kontrakan',
                'type' => 'kontrakan',
                'description' => "Kontrakan rumah tinggal di perumahan tenang kawasan Tembalang. Unit utuh dengan carport, dapur, kamar mandi, dan halaman kecil. Cocok untuk keluarga kecil atau pekerja yang menginginkan rumah sendiri.\n\nLingkungan perumahan dengan satpam 24 jam, dekat pasar, sekolah, dan akses kampus.",
                'address' => 'Jl. Asri Raya No. 8, Tembalang',
                'city' => 'Semarang',
                'province' => 'Jawa Tengah',
                'postal_code' => '50275',
                'latitude' => -7.0520000,
                'longitude' => 110.4380000,
                'whatsapp' => '081298765432',
                'cover_image' => 'properties/demo-griya-asri-kontrakan.jpg',
                'is_published' => true,
                'booking_enabled' => true,
                'booking_hold_minutes' => 90,
                'dp_type' => 'fixed',
                'dp_value' => 1000000,
                'late_fee_type' => 'percent',
                'late_fee_value' => 2,
                'late_fee_grace_days' => 5,
                'sort_order' => 2,
            ],
        );

        $anggrek = Property::query()->updateOrCreate(
            ['slug' => 'kos-putri-anggrek'],
            [
                'name' => 'Kos Putri Anggrek',
                'type' => 'kos',
                'description' => "Kos khusus putri di Sidorejo, Salatiga. Lingkungan aman, bersih, dan strategis dekat kampus serta pusat perbelanjaan.\n\nSetiap kamar dilengkapi tempat tidur, lemari, meja belajar, dan kipas angin/AC. Dapur bersama dan area jemuran tersedia untuk penghuni.",
                'address' => 'Jl. Anggrek No. 5, Sidorejo',
                'city' => 'Salatiga',
                'province' => 'Jawa Tengah',
                'postal_code' => '50711',
                'latitude' => -7.3200000,
                'longitude' => 110.5000000,
                'whatsapp' => '081211223344',
                'cover_image' => 'properties/demo-kos-putri-anggrek.jpg',
                'is_published' => true,
                'booking_enabled' => true,
                'booking_hold_minutes' => 45,
                'dp_type' => 'percent',
                'dp_value' => 25,
                'late_fee_type' => 'none',
                'late_fee_value' => 0,
                'late_fee_grace_days' => 0,
                'sort_order' => 3,
            ],
        );

        $this->generateImage('public', 'properties/demo-kos-melati-jaya.jpg', 'Kos Melati Jaya', ['Banyumanik, Semarang', 'Kamar mandi dalam · AC · WiFi'], [6, 95, 70], [13, 148, 136]);
        $this->generateImage('public', 'properties/demo-kos-melati-jaya-1.jpg', 'Area Parkir & Taman', ['Parkir luas · Penerangan 24 jam'], [6, 78, 59], [16, 122, 87]);
        $this->generateImage('public', 'properties/demo-kos-melati-jaya-2.jpg', 'Kamar Tidur Nyaman', ['Kasur, lemari, meja belajar, AC'], [15, 118, 110], [20, 184, 166]);

        $this->generateImage('public', 'properties/demo-griya-asri-kontrakan.jpg', 'Griya Asri Kontrakan', ['Tembalang, Semarang', 'Rumah utuh · Carport · Keamanan 24 jam'], [15, 118, 110], [2, 132, 199]);
        $this->generateImage('public', 'properties/demo-griya-asri-kontrakan-1.jpg', 'Ruang Keluarga', ['Ruang tamu luas dan terang'], [12, 74, 110], [3, 105, 161]);
        $this->generateImage('public', 'properties/demo-griya-asri-kontrakan-2.jpg', 'Halaman & Carport', ['Halaman kecil untuk keluarga'], [13, 148, 136], [56, 189, 248]);

        $this->generateImage('public', 'properties/demo-kos-putri-anggrek.jpg', 'Kos Putri Anggrek', ['Sidorejo, Salatiga', 'Khusus putri · Aman · Dekat kampus'], [5, 122, 85], [101, 163, 13]);
        $this->generateImage('public', 'properties/demo-kos-putri-anggrek-1.jpg', 'Kamar Nyaman', ['Tempat tidur, lemari, meja belajar'], [6, 95, 70], [22, 163, 74]);
        $this->generateImage('public', 'properties/demo-kos-putri-anggrek-2.jpg', 'Dapur & Area Bersama', ['Dapur bersama dan area jemuran'], [77, 124, 15], [163, 230, 53]);

        PropertyPhoto::query()->updateOrCreate(
            ['property_id' => $melati->id, 'path' => 'properties/demo-kos-melati-jaya-1.jpg'],
            ['caption' => 'Area parkir dan taman depan', 'sort_order' => 1],
        );
        PropertyPhoto::query()->updateOrCreate(
            ['property_id' => $melati->id, 'path' => 'properties/demo-kos-melati-jaya-2.jpg'],
            ['caption' => 'Kamar tidur dengan AC dan meja belajar', 'sort_order' => 2],
        );
        PropertyPhoto::query()->updateOrCreate(
            ['property_id' => $asri->id, 'path' => 'properties/demo-griya-asri-kontrakan-1.jpg'],
            ['caption' => 'Ruang keluarga', 'sort_order' => 1],
        );
        PropertyPhoto::query()->updateOrCreate(
            ['property_id' => $asri->id, 'path' => 'properties/demo-griya-asri-kontrakan-2.jpg'],
            ['caption' => 'Halaman dan carport', 'sort_order' => 2],
        );
        PropertyPhoto::query()->updateOrCreate(
            ['property_id' => $anggrek->id, 'path' => 'properties/demo-kos-putri-anggrek-1.jpg'],
            ['caption' => 'Kamar tidur', 'sort_order' => 1],
        );
        PropertyPhoto::query()->updateOrCreate(
            ['property_id' => $anggrek->id, 'path' => 'properties/demo-kos-putri-anggrek-2.jpg'],
            ['caption' => 'Dapur bersama', 'sort_order' => 2],
        );

        $melati->facilities()->sync($this->facilityIds($facilities, [
            'WiFi', 'AC', 'Kamar Mandi Dalam', 'Kasur & Lemari', 'Meja Belajar', 'Parkir Motor', 'Parkir Mobil',
            'Dapur Bersama', 'Laundry', 'CCTV', 'Listrik Termasuk', 'Air Panas',
        ]));
        $asri->facilities()->sync($this->facilityIds($facilities, [
            'WiFi', 'Kamar Mandi Dalam', 'Parkir Mobil', 'Dapur Bersama', 'Keamanan 24 Jam', 'Carport', 'Taman', 'Listrik Termasuk', 'Kulkas',
        ]));
        $anggrek->facilities()->sync($this->facilityIds($facilities, [
            'WiFi', 'AC', 'Kasur & Lemari', 'Meja Belajar', 'Parkir Motor', 'Dapur Bersama', 'Laundry', 'CCTV', 'Listrik Termasuk', 'Air Panas',
        ]));

        $melatiUnits = [
            $this->ensureUnit($melati, 'Kamar A1', ['rental_type' => 'per_kamar', 'billing_cycle' => 'monthly', 'price' => 1500000, 'deposit' => 500000, 'size_sqm' => '12', 'capacity' => 1, 'description' => 'Kamar lantai 1 menghadap taman, kamar mandi dalam, AC, kasur, lemari, dan meja belajar.', 'status' => Unit::STATUS_ACTIVE, 'sort_order' => 1]),
            $this->ensureUnit($melati, 'Kamar A2', ['rental_type' => 'per_kamar', 'billing_cycle' => 'monthly', 'price' => 1500000, 'deposit' => 500000, 'size_sqm' => '12', 'capacity' => 1, 'description' => 'Kamar lantai 1 dekat dapur bersama, kamar mandi dalam, AC, kasur, lemari, dan meja belajar.', 'status' => Unit::STATUS_ACTIVE, 'sort_order' => 2]),
            $this->ensureUnit($melati, 'Kamar A3', ['rental_type' => 'per_kamar', 'billing_cycle' => 'monthly', 'price' => 1500000, 'deposit' => 500000, 'size_sqm' => '12', 'capacity' => 1, 'description' => 'Kamar lantai 1 paling tenang, kamar mandi dalam, AC, kasur, lemari, dan meja belajar.', 'status' => Unit::STATUS_ACTIVE, 'sort_order' => 3]),
            $this->ensureUnit($melati, 'Kamar B1', ['rental_type' => 'per_kamar', 'billing_cycle' => 'monthly', 'price' => 1800000, 'deposit' => 500000, 'size_sqm' => '16', 'capacity' => 1, 'description' => 'Kamar lantai 2 lebih luas dengan balkon kecil, kamar mandi dalam, AC, kasur queen, lemari, dan meja belajar.', 'status' => Unit::STATUS_ACTIVE, 'sort_order' => 4]),
            $this->ensureUnit($melati, 'Kamar B2', ['rental_type' => 'per_kamar', 'billing_cycle' => 'monthly', 'price' => 1800000, 'deposit' => 500000, 'size_sqm' => '16', 'capacity' => 1, 'description' => 'Kamar lantai 2 dengan balkon. Sedang dalam perbaikan AC dan pengecatan.', 'status' => Unit::STATUS_MAINTENANCE, 'sort_order' => 5]),
        ];

        $asriUnits = [
            $this->ensureUnit($asri, 'Rumah Type 36', ['rental_type' => 'unit_utuh', 'billing_cycle' => 'monthly', 'price' => 3500000, 'deposit' => 1000000, 'size_sqm' => '36', 'capacity' => 4, 'description' => 'Rumah satu lantai dengan 2 kamar tidur, 1 kamar mandi, ruang tamu, dapur, dan carport.', 'status' => Unit::STATUS_ACTIVE, 'sort_order' => 1]),
            $this->ensureUnit($asri, 'Rumah Type 45', ['rental_type' => 'unit_utuh', 'billing_cycle' => 'yearly', 'price' => 42000000, 'deposit' => 2000000, 'size_sqm' => '45', 'capacity' => 5, 'description' => 'Rumah satu lantai lebih luas dengan 2 kamar tidur, ruang keluarga, dapur, kamar mandi dalam, dan carport. Sewa tahunan.', 'status' => Unit::STATUS_ACTIVE, 'sort_order' => 2]),
            $this->ensureUnit($asri, 'Rumah Type 36 B', ['rental_type' => 'unit_utuh', 'billing_cycle' => 'monthly', 'price' => 3200000, 'deposit' => 1000000, 'size_sqm' => '36', 'capacity' => 4, 'description' => 'Rumah satu lantai di deretan belakang, 2 kamar tidur, 1 kamar mandi, dapur, dan carport.', 'status' => Unit::STATUS_ACTIVE, 'sort_order' => 3]),
        ];

        $anggrekUnits = [
            $this->ensureUnit($anggrek, 'Kamar 1', ['rental_type' => 'per_kamar', 'billing_cycle' => 'monthly', 'price' => 1250000, 'deposit' => 300000, 'size_sqm' => '10', 'capacity' => 1, 'description' => 'Kamar lantai 1 dekat teras, AC, kasur, lemari, dan meja belajar.', 'status' => Unit::STATUS_ACTIVE, 'sort_order' => 1]),
            $this->ensureUnit($anggrek, 'Kamar 2', ['rental_type' => 'per_kamar', 'billing_cycle' => 'monthly', 'price' => 1250000, 'deposit' => 300000, 'size_sqm' => '10', 'capacity' => 1, 'description' => 'Kamar lantai 1 menghadap taman, AC, kasur, lemari, dan meja belajar.', 'status' => Unit::STATUS_ACTIVE, 'sort_order' => 2]),
            $this->ensureUnit($anggrek, 'Kamar 3', ['rental_type' => 'per_kamar', 'billing_cycle' => 'monthly', 'price' => 1350000, 'deposit' => 300000, 'size_sqm' => '12', 'capacity' => 1, 'description' => 'Kamar lantai 2 lebih luas dengan balkon kecil, AC, kasur, lemari, dan meja belajar.', 'status' => Unit::STATUS_ACTIVE, 'sort_order' => 3]),
            $this->ensureUnit($anggrek, 'Kamar 4', ['rental_type' => 'per_kamar', 'billing_cycle' => 'monthly', 'price' => 1100000, 'deposit' => 300000, 'size_sqm' => '9', 'capacity' => 1, 'description' => 'Kamar tanpa AC (kipas angin), sedang tidak disewakan.', 'status' => Unit::STATUS_INACTIVE, 'sort_order' => 4]),
        ];

        $this->ensureBankAccount($melati, 'BCA', '1234567890', 'Rina Wijaya', 1);
        $this->ensureBankAccount($melati, 'Mandiri', '1300012345678', 'Rina Wijaya', 2);
        $this->ensureBankAccount($asri, 'BNI', '0987654321', 'Rina Wijaya', 1);
        $this->ensureBankAccount($anggrek, 'BRI', '002101000123456', 'Rina Wijaya', 1);

        PropertyQris::query()->updateOrCreate(
            ['property_id' => $melati->id],
            [
                'payload' => PropertyQrisFactory::staticPayload('Kos Melati Jaya', 'Semarang', 'ID1020000000001'),
                'merchant_name' => 'Kos Melati Jaya',
                'merchant_city' => 'Semarang',
                'nmid' => 'ID1020000000001',
                'is_active' => true,
                'verified_at' => now(),
            ],
        );

        PropertyQris::query()->updateOrCreate(
            ['property_id' => $asri->id],
            [
                'payload' => PropertyQrisFactory::staticPayload('Griya Asri Kontrakan', 'Semarang', 'ID1020000000002'),
                'merchant_name' => 'Griya Asri Kontrakan',
                'merchant_city' => 'Semarang',
                'nmid' => 'ID1020000000002',
                'is_active' => true,
                'verified_at' => now(),
            ],
        );

        return [
            'melati' => ['property' => $melati, 'units' => array_combine(array_map(fn (Unit $unit): string => $unit->name, $melatiUnits), $melatiUnits)],
            'asri' => ['property' => $asri, 'units' => array_combine(array_map(fn (Unit $unit): string => $unit->name, $asriUnits), $asriUnits)],
            'anggrek' => ['property' => $anggrek, 'units' => array_combine(array_map(fn (Unit $unit): string => $unit->name, $anggrekUnits), $anggrekUnits)],
        ];
    }

    /**
     * @param  array<string, array{property: Property, units: array<string, Unit>}>  $properties
     * @return array<string, User>
     */
    private function seedUsers(array $properties): array
    {
        $owner = User::query()->updateOrCreate(
            ['email' => 'owner@herakos.test'],
            ['organization_id' => $this->organizationId, 'is_platform_admin' => false, 'name' => 'Rina Wijaya', 'phone' => '081234567890', 'password' => 'password', 'role' => User::ROLE_MANAGER, 'is_active' => true, 'email_verified_at' => now()],
        );

        $operasional = User::query()->updateOrCreate(
            ['email' => 'operasional@herakos.test'],
            ['organization_id' => $this->organizationId, 'is_platform_admin' => false, 'name' => 'Dimas Prasetyo', 'phone' => '081298765431', 'password' => 'password', 'role' => User::ROLE_STAFF, 'is_active' => true, 'email_verified_at' => now()],
        );

        $keuangan = User::query()->updateOrCreate(
            ['email' => 'keuangan@herakos.test'],
            ['organization_id' => $this->organizationId, 'is_platform_admin' => false, 'name' => 'Sari Wulandari', 'phone' => '081298765432', 'password' => 'password', 'role' => User::ROLE_STAFF, 'is_active' => true, 'email_verified_at' => now()],
        );

        $penghuni = User::query()->updateOrCreate(
            ['email' => 'penghuni@herakos.test'],
            ['organization_id' => $this->organizationId, 'is_platform_admin' => false, 'name' => 'Budi Santoso', 'phone' => '081298765433', 'password' => 'password', 'role' => User::ROLE_TENANT, 'is_active' => true, 'email_verified_at' => now()],
        );

        $platform = User::query()->updateOrCreate(
            ['email' => 'platform@herakos.test'],
            ['organization_id' => null, 'is_platform_admin' => true, 'name' => 'Admin Platform', 'phone' => null, 'password' => 'password', 'role' => User::ROLE_PLATFORM, 'is_active' => true, 'email_verified_at' => now()],
        );

        PropertyUser::query()->updateOrCreate(
            ['property_id' => $properties['melati']['property']->id, 'user_id' => $operasional->id],
            ['preset' => 'operations', 'permissions' => null, 'status' => 'active', 'invited_by' => $owner->id],
        );

        foreach (['melati', 'asri'] as $key) {
            PropertyUser::query()->updateOrCreate(
                ['property_id' => $properties[$key]['property']->id, 'user_id' => $keuangan->id],
                ['preset' => 'finance', 'permissions' => null, 'status' => 'active', 'invited_by' => $owner->id],
            );
        }

        return [
            'owner' => $owner,
            'operasional' => $operasional,
            'keuangan' => $keuangan,
            'penghuni' => $penghuni,
            'platform' => $platform,
        ];
    }

    private function seedArticles(User $platform): void
    {
        $this->generateImage('public', 'articles/demo-harga-sewa-kos.jpg', 'Menentukan Harga Sewa Kos', ['Studi pasar · Fasilitas · Margin'], [6, 95, 70], [16, 185, 129]);
        $this->generateImage('public', 'articles/demo-kontrakan-keluarga.jpg', 'Memilih Kontrakan Keluarga', ['Lokasi · Ruang · Keamanan'], [12, 74, 110], [56, 189, 248]);
        $this->generateImage('public', 'articles/demo-perjanjian-sewa.jpg', 'Perjanjian Sewa yang Jelas', ['Hak · Kewajiban · Deposit'], [77, 124, 15], [163, 230, 53]);
        $this->generateImage('public', 'articles/demo-tunggakan-sewa.jpg', 'Mengelola Tunggakan Sewa', ['Pengingat · Cicilan · Denda'], [15, 118, 110], [20, 184, 166]);

        $articles = [
            [
                'slug' => 'cara-menghitung-harga-sewa-kos-yang-wajar',
                'title' => 'Cara Menghitung Harga Sewa Kos yang Wajar',
                'category' => 'Tips Pemilik',
                'excerpt' => 'Panduan praktis menentukan harga sewa kamar kos berdasarkan lokasi, fasilitas, biaya operasional, dan harga pasar di sekitarnya.',
                'cover_image' => 'articles/demo-harga-sewa-kos.jpg',
                'published_at' => now()->subDays(12)->setTime(9, 0),
                'body' => <<<'MD'
Menentukan harga sewa kos bukan sekadar mengikuti tetangga. Harga yang terlalu rendah membuat usaha sulit berkembang, sedangkan harga yang terlalu tinggi membuat kamar lama kosong. Berikut langkah praktis yang bisa Anda terapkan.

## 1. Hitung biaya operasional per kamar

Mulai dari biaya tetap dan variabel: listrik, air, internet, kebersihan, perawatan, gaji penjaga, hingga penyusutan perabot. Bagi total biaya bulanan dengan jumlah kamar yang realistis terisi untuk mendapatkan biaya pokok per kamar.

## 2. Bandingkan dengan pasar sekitar

Survei 5–10 kos sejenis dalam radius 1–2 km. Catat harga, fasilitas, ukuran kamar, dan aturan kos. Gunakan angka rata-rata sebagai acuan, lalu posisikan kos Anda berdasarkan keunggulan yang benar-benar dimiliki.

## 3. Pertimbangkan fasilitas yang benar-benar dipakai penghuni

AC, kamar mandi dalam, WiFi cepat, parkir, dan keamanan 24 jam memang menambah nilai. Namun, jangan menaikkan harga untuk fasilitas yang jarang dipakai. Lebih baik fokus pada kualitas yang paling dicari target penghuni Anda.

## 4. Sisihkan margin untuk pengembangan

Targetkan margin sehat setelah seluruh biaya terbayar. Margin ini penting untuk perbaikan berkala, renovasi, dan promosi saat tingkat hunian menurun.

## 5. Evaluasi setiap 6–12 bulan

Pantau tingkat hunian dan keluhan penghuni. Jika hampir selalu penuh dengan daftar tunggu, Anda mungkin bisa menyesuaikan harga secara bertahap. Jika banyak kamar kosong, tinjau ulang fasilitas dan strategi pemasaran sebelum menurunkan harga.

Dengan pencatatan yang rapi di aplikasi, Anda dapat melihat pemasukan, pengeluaran, dan laba per properti sehingga keputusan harga lebih berbasis data.
MD,
            ],
            [
                'slug' => 'tips-memilih-kontrakan-untuk-keluarga-muda',
                'title' => 'Tips Memilih Kontrakan untuk Keluarga Muda',
                'category' => 'Panduan Penghuni',
                'excerpt' => 'Aspek penting sebelum menyewa kontrakan: lokasi, keamanan, kondisi bangunan, biaya tersembunyi, dan isi perjanjian sewa.',
                'cover_image' => 'articles/demo-kontrakan-keluarga.jpg',
                'published_at' => now()->subDays(8)->setTime(9, 0),
                'body' => <<<'MD'
Menyewa kontrakan adalah keputusan besar bagi keluarga muda. Selain harga, ada beberapa hal yang sebaiknya diperiksa sebelum membayar DP.

## Periksa lokasi dan akses harian

Lihat jarak ke tempat kerja, sekolah, pasar, dan fasilitas kesehatan. Coba rute perjalanan pada jam sibuk untuk mengetahui kondisi lalu lintas yang sebenarnya.

## Nilai kondisi bangunan

Perhatikan atap, dinding, instalasi listrik, saluran air, dan kunci. Pastikan ventilasi dan pencahayaan cukup. Tanyakan kapan terakhir renovasi dan siapa yang menanggung perbaikan besar.

## Tanyakan biaya di luar sewa

Biaya listrik, air, kebersihan, keamanan, dan parkir bisa berbeda-beda. Minta rincian tertulis agar tidak ada kejutan di bulan pertama.

## Pastikan keamanan lingkungan

Datangi lokasi pada siang dan malam hari. Perhatikan penerangan jalan, pagar, akses keluar-masuk, serta keberadaan pos keamanan.

## Baca perjanjian dengan teliti

Pastikan jangka waktu, harga sewa, deposit, aturan perbaikan, dan ketentuan pengakhiran tertulis jelas. Simpan salinan perjanjian sewa dan kuitansi pembayaran.

Di Herakos, kontrak sewa dan tagihan dapat diunduh dalam format PDF sehingga keluarga Anda memiliki arsip yang rapi dan mudah ditemukan.
MD,
            ],
            [
                'slug' => 'panduan-perjanjian-sewa-kos-hak-dan-kewajiban',
                'title' => 'Panduan Perjanjian Sewa Kos: Hak dan Kewajiban Penghuni',
                'category' => 'Panduan Pemilik',
                'excerpt' => 'Hal-hal yang perlu dicantumkan dalam perjanjian sewa kos agar hubungan pemilik dan penghuni jelas sejak hari pertama.',
                'cover_image' => 'articles/demo-perjanjian-sewa.jpg',
                'published_at' => now()->subDays(4)->setTime(9, 0),
                'body' => <<<'MD'
Perjanjian sewa yang jelas melindungi pemilik dan penghuni. Dokumen ini tidak harus rumit, tetapi harus memuat kesepakatan utama secara tertulis.

## Identitas para pihak

Cantumkan nama, kontak, dan nomor identitas pemilik serta penghuni. Untuk penghuni, lampirkan kontak darurat yang dapat dihubungi.

## Objek sewa dan jangka waktu

Sebutkan nama properti, nomor kamar atau unit, tanggal mulai, dan tanggal berakhir. Jika kontrak dapat diperpanjang, jelaskan tata cara pengajuannya.

## Harga sewa, deposit, dan denda

Tuliskan nominal sewa, siklus pembayaran, tanggal jatuh tempo, serta berapa deposit. Jelaskan juga potongan deposit yang diperbolehkan dan kapan dana dikembalikan setelah check-out.

## Aturan penggunaan fasilitas

Bahas aturan jam tamu, kebersihan, parkir, penggunaan dapur bersama, dan hal-hal yang dilarang. Aturan yang jelas mencegah salah paham antar penghuni.

## Perbaikan dan pengakhiran kontrak

Sepakati siapa yang menanggung perbaikan kecil dan besar, bagaimana melaporkan kerusakan, serta prosedur bila kontrak diakhiri lebih awal.

Dengan aplikasi pengelolaan yang baik, perjanjian sewa dapat dibuat otomatis dari data kontrak dan diunduh sebagai PDF ketika dibutuhkan.
MD,
            ],
            [
                'slug' => 'strategi-mengurangi-tunggakan-pembayaran-kos',
                'title' => 'Strategi Mengurangi Tunggakan Pembayaran Kos',
                'category' => 'Keuangan',
                'excerpt' => 'Langkah preventif dan penanganan manusiawi untuk menjaga arus kas sewa tetap sehat tanpa merusak hubungan dengan penghuni.',
                'cover_image' => 'articles/demo-tunggakan-sewa.jpg',
                'published_at' => now()->subDays(1)->setTime(9, 0),
                'body' => <<<'MD'
Tunggakan sewa adalah salah satu masalah paling umum pengelola kos. Kabar baiknya, sebagian besar tunggakan dapat dicegah dengan sistem yang rapi.

## Buat pembayaran mudah dan transparan

Sediakan QRIS dan rekening resmi, tampilkan sisa tagihan secara real-time di portal penghuni, dan kirim pengingat sebelum jatuh tempo. Semakin mudah membayar, semakin kecil kemungkinan lupa.

## Terapkan pengingat berjenjang

Mulai dari pengingat halus H-3 sebelum jatuh tempo, pada hari jatuh tempo, lalu setelah lewat jatuh tempo. Gunakan pesan yang sopan dan sertakan tautan tagihan langsung.

## Tawarkan rencana cicilan

Untuk tagihan besar, berikan opsi cicilan dengan jadwal yang jelas. Cicilan membantu penghuni mengatur arus kas sekaligus memberi kepastian penerimaan bagi pengelola. Denda keterlambatan sebaiknya dijelaskan sejak awal dan diterapkan konsisten.

## Catat setiap kesepakatan

Setiap pembayaran sebagian, janji bayar, atau potongan deposit harus tercatat di sistem. Riwayat yang rapi memudahkan pengecekan dan mencegah kesalahpahaman.

## Tindak lanjuti dengan empati

Jika tunggakan berlanjut, hubungi penghuni secara langsung untuk memahami kendala. Solusi seperti perpanjangan tenggang, cicilan, atau kesepakatan pengakhiran kontrak sering lebih efektif daripada konfrontasi.

Dengan laporan piutang dan umur tunggakan yang tersedia otomatis, Anda dapat fokus pada tindakan yang paling mendesak setiap minggu.
MD,
            ],
        ];

        foreach ($articles as $article) {
            Article::query()->updateOrCreate(
                ['slug' => $article['slug']],
                [
                    ...$article,
                    'meta_title' => null,
                    'meta_description' => $article['excerpt'],
                    'is_published' => true,
                    'author_id' => $platform->id,
                    'views' => random_int(18, 140),
                ],
            );
        }
    }

    /**
     * @param  array<string, array{property: Property, units: array<string, Unit>}>  $properties
     * @param  array<string, User>  $users
     */
    private function seedTenantsAndBilling(array $properties, array $users): void
    {
        $billing = app(BillingService::class);
        $owner = $users['owner'];
        $keuangan = $users['keuangan'];
        $portalUser = $users['penghuni'];

        $this->generateImage('local', 'payment-proofs/demo-bukti-qris.jpg', 'BUKTI PEMBAYARAN QRIS', ['Rp 1.500.000', 'Kos Melati Jaya · Demo Herakos'], [15, 118, 110], [6, 95, 70]);
        $this->generateImage('local', 'payment-proofs/demo-bukti-transfer.jpg', 'BUKTI TRANSFER BANK', ['Rp 1.000.000', 'BNI a.n. Lina Marlina · Demo Herakos'], [30, 64, 175], [2, 132, 199]);

        $melati = $properties['melati']['property'];
        $asri = $properties['asri']['property'];
        $anggrek = $properties['anggrek']['property'];

        $budi = Tenant::query()->updateOrCreate(
            ['email' => 'budi.santoso@example.com'],
            [
                'property_id' => $melati->id,
                'user_id' => $portalUser->id,
                'name' => 'Budi Santoso',
                'phone' => '081298765433',
                'id_number' => '3374011205900001',
                'address' => 'Jl. Ngesrep Timur V No. 21, Semarang',
                'emergency_name' => 'Sri Rahayu',
                'emergency_phone' => '081234500011',
                'notes' => 'Penghuni Kamar A1, bekerja sebagai karyawan swasta.',
            ],
        );

        $siti = Tenant::query()->updateOrCreate(
            ['email' => 'siti.aminah@example.com'],
            [
                'property_id' => $melati->id,
                'name' => 'Siti Aminah',
                'phone' => '081311112222',
                'id_number' => '3374024506910002',
                'address' => 'Jl. Pleburan Barat No. 3, Semarang',
                'emergency_name' => 'Ahmad Fauzi',
                'emergency_phone' => '081311113333',
            ],
        );

        $andi = Tenant::query()->updateOrCreate(
            ['email' => 'andi.pratama@example.com'],
            [
                'property_id' => $asri->id,
                'name' => 'Andi Pratama',
                'phone' => '085711112222',
                'id_number' => '3374030101880003',
                'address' => 'Perum Graha Asri Blok C No. 2, Semarang',
                'emergency_name' => 'Rina Pratama',
                'emergency_phone' => '085711113333',
                'notes' => 'Penyewa Rumah Type 36, kontrak 1 tahun.',
            ],
        );

        $dewi = Tenant::query()->updateOrCreate(
            ['email' => 'dewi.lestari@example.com'],
            [
                'property_id' => $anggrek->id,
                'name' => 'Dewi Lestari',
                'phone' => '081399998888',
                'id_number' => '3374045507990004',
                'address' => 'Jl. Diponegoro No. 10, Salatiga',
                'emergency_name' => 'Bambang Lestari',
                'emergency_phone' => '081399997777',
            ],
        );

        // --- Budi Santoso: Kamar A1, Kos Melati Jaya (dengan portal penghuni) ---
        $budiStart = today()->startOfMonth()->subMonthsNoOverflow(2);
        $budiEnd = $budiStart->copy()->addYearNoOverflow()->subDay();

        $tenancyBudi = $this->ensureTenancy(
            $melati,
            $properties['melati']['units']['Kamar A1'],
            $budi,
            $budiStart,
            $budiEnd,
            1500000,
            'monthly',
            1,
            500000,
            null,
            'Kontrak 12 bulan, deposit Rp 500.000.',
        );

        $budiInv0 = $billing->createInvoiceForPeriod($tenancyBudi, $budiStart, $budiStart);
        $budiInv1 = $billing->createInvoiceForPeriod($tenancyBudi, $budiStart->copy()->addMonthNoOverflow(), $budiStart->copy()->addMonthNoOverflow());
        $budiInv2 = $billing->createInvoiceForPeriod($tenancyBudi, $budiStart->copy()->addMonthsNoOverflow(2), $budiStart->copy()->addMonthsNoOverflow(2));
        $budiInv3 = $billing->createInvoiceForPeriod($tenancyBudi, $budiStart->copy()->addMonthsNoOverflow(3), $budiStart->copy()->addMonthsNoOverflow(3));

        $this->ensurePayment($budiInv0, [
            'amount' => 1500000, 'method' => Payment::METHOD_TRANSFER, 'status' => Payment::STATUS_VERIFIED,
            'paid_at' => $budiStart->copy()->addDays(2)->setTime(9, 15), 'verified_at' => $budiStart->copy()->addDays(2)->setTime(10, 5),
            'verified_by' => $keuangan->id, 'recorded_by' => $keuangan->id, 'notes' => 'Transfer BCA a.n. Budi Santoso',
        ]);
        $this->ensurePayment($budiInv1, [
            'amount' => 1500000, 'method' => Payment::METHOD_QRIS, 'status' => Payment::STATUS_VERIFIED,
            'paid_at' => $budiStart->copy()->addMonthNoOverflow()->addDay()->setTime(19, 40),
            'verified_at' => $budiStart->copy()->addMonthNoOverflow()->addDay()->setTime(20, 10),
            'verified_by' => $keuangan->id, 'recorded_by' => $portalUser->id, 'notes' => 'QRIS dinamis',
        ]);
        $this->ensurePayment($budiInv2, [
            'amount' => 1500000, 'method' => Payment::METHOD_TRANSFER, 'status' => Payment::STATUS_REJECTED,
            'paid_at' => $budiStart->copy()->addMonthsNoOverflow(2)->addDays(2)->setTime(10, 0),
            'verified_at' => $budiStart->copy()->addMonthsNoOverflow(2)->addDays(2)->setTime(13, 0),
            'verified_by' => $keuangan->id, 'recorded_by' => $portalUser->id, 'notes' => 'Transfer Mandiri',
            'rejection_reason' => 'Dana masuk Rp 1.400.000, tidak sesuai nominal tagihan Rp 1.500.000. Silakan unggah ulang bukti pembayaran yang benar.',
        ]);
        $this->ensurePayment($budiInv3, [
            'amount' => 1500000, 'method' => Payment::METHOD_QRIS, 'status' => Payment::STATUS_PENDING,
            'paid_at' => now()->subHours(3), 'recorded_by' => $portalUser->id,
            'proof_path' => 'payment-proofs/demo-bukti-qris.jpg', 'notes' => 'Sudah scan QRIS, menunggu verifikasi pengelola',
        ]);

        $budiInv0->recalculateStatus();
        $budiInv1->recalculateStatus();
        $budiInv2->recalculateStatus();
        $budiInv3->recalculateStatus();

        // --- Siti Aminah: Kamar A2, Kos Melati Jaya ---
        $sitiStart = today()->startOfMonth()->subMonthsNoOverflow(3);
        $sitiEnd = $sitiStart->copy()->addYearNoOverflow()->subDay();

        $tenancySiti = $this->ensureTenancy(
            $melati,
            $properties['melati']['units']['Kamar A2'],
            $siti,
            $sitiStart,
            $sitiEnd,
            1500000,
            'monthly',
            1,
            500000,
            null,
            'Kontrak 12 bulan.',
        );

        $sitiInv0 = $billing->createInvoiceForPeriod($tenancySiti, $sitiStart, $sitiStart);
        $sitiInv1 = $billing->createInvoiceForPeriod($tenancySiti, $sitiStart->copy()->addMonthNoOverflow(), $sitiStart->copy()->addMonthNoOverflow());
        $sitiInv2 = $billing->createInvoiceForPeriod($tenancySiti, $sitiStart->copy()->addMonthsNoOverflow(2), $sitiStart->copy()->addMonthsNoOverflow(2));
        $sitiInv3 = $billing->createInvoiceForPeriod($tenancySiti, $sitiStart->copy()->addMonthsNoOverflow(3), $sitiStart->copy()->addMonthsNoOverflow(3));

        $this->ensurePayment($sitiInv0, [
            'amount' => 1500000, 'method' => Payment::METHOD_TRANSFER, 'status' => Payment::STATUS_VERIFIED,
            'paid_at' => $sitiStart->copy()->addDays(1)->setTime(8, 30), 'verified_at' => $sitiStart->copy()->addDays(1)->setTime(9, 0),
            'verified_by' => $keuangan->id, 'recorded_by' => $keuangan->id, 'notes' => 'Transfer BCA a.n. Siti Aminah',
        ]);
        $this->ensurePayment($sitiInv1, [
            'amount' => 1500000, 'method' => Payment::METHOD_QRIS, 'status' => Payment::STATUS_VERIFIED,
            'paid_at' => $sitiStart->copy()->addMonthNoOverflow()->setTime(7, 45),
            'verified_at' => $sitiStart->copy()->addMonthNoOverflow()->setTime(8, 20),
            'verified_by' => $keuangan->id, 'recorded_by' => $keuangan->id, 'notes' => 'QRIS dinamis',
        ]);

        $sitiInv0->recalculateStatus();
        $sitiInv1->recalculateStatus();
        $sitiInv2->recalculateStatus();
        $sitiInv3->recalculateStatus();

        // Contoh rencana cicilan 3x untuk tagihan bulan berjalan Siti (Rp 1.500.000).
        $this->ensureInstallmentPlan($sitiInv3, [500000, 500000, 500000], today()->addDays(7));

        // --- Andi Pratama: Rumah Type 36, Griya Asri Kontrakan (dari booking yang dikonversi) ---
        $andiStart = today()->startOfMonth()->subMonthsNoOverflow(1);
        $andiEnd = $andiStart->copy()->addYearNoOverflow()->subDay();

        $bookingAndi = Booking::query()->updateOrCreate(
            ['unit_id' => $properties['asri']['units']['Rumah Type 36']->id, 'guest_email' => 'andi.pratama@example.com'],
            [
                'booking_code' => 'BK-'.$andiStart->format('ymd').'-ANDI',
                'guest_token' => str_repeat('a', 60).substr(md5('andi-booking'), 0, 4),
                'property_id' => $asri->id,
                'guest_name' => 'Andi Pratama',
                'guest_phone' => '085711112222',
                'start_date' => $andiStart->toDateString(),
                'end_date' => $andiEnd->toDateString(),
                'duration_count' => 12,
                'billing_cycle' => 'monthly',
                'rent_amount' => 3500000,
                'total_rent' => 42000000,
                'dp_amount' => 1000000,
                'status' => Booking::STATUS_CONVERTED,
                'expires_at' => null,
                'verified_by' => $owner->id,
                'verified_at' => $andiStart->copy()->subDays(3)->setTime(11, 0),
                'notes' => 'Booking tahunan, check-in sesuai tanggal mulai.',
            ],
        );

        $tenancyAndi = $this->ensureTenancy(
            $asri,
            $properties['asri']['units']['Rumah Type 36'],
            $andi,
            $andiStart,
            $andiEnd,
            3500000,
            'monthly',
            1,
            1000000,
            $bookingAndi,
            "Dibuat dari booking {$bookingAndi->booking_code}.",
        );

        $andiInvNov = $billing->createInvoiceForPeriod($tenancyAndi, $andiStart, $andiStart);
        $andiInvDec = $billing->createInvoiceForPeriod($tenancyAndi, $andiStart->copy()->addMonthNoOverflow(), $andiStart->copy()->addMonthNoOverflow());
        $andiInvJan = $billing->createInvoiceForPeriod($tenancyAndi, $andiStart->copy()->addMonthsNoOverflow(2), $andiStart->copy()->addMonthsNoOverflow(2));

        $dpAndi = Payment::query()->firstOrCreate(
            ['booking_id' => $bookingAndi->id, 'status' => Payment::STATUS_VERIFIED, 'amount' => 1000000],
            [
                'property_id' => $asri->id,
                'invoice_id' => $andiInvNov->id,
                'method' => Payment::METHOD_TRANSFER,
                'paid_at' => $andiStart->copy()->subDays(2)->setTime(14, 20),
                'verified_by' => $owner->id,
                'verified_at' => $andiStart->copy()->subDays(2)->setTime(15, 0),
                'notes' => 'DP booking via transfer BNI, dialokasikan ke tagihan pertama.',
            ],
        );

        if (! $dpAndi->invoice_id) {
            $dpAndi->update(['invoice_id' => $andiInvNov->id]);
        }

        $this->ensurePayment($andiInvNov, [
            'amount' => 2500000, 'method' => Payment::METHOD_TRANSFER, 'status' => Payment::STATUS_VERIFIED,
            'paid_at' => $andiStart->copy()->addDays(1)->setTime(10, 10), 'verified_at' => $andiStart->copy()->addDays(1)->setTime(10, 40),
            'verified_by' => $keuangan->id, 'recorded_by' => $keuangan->id, 'notes' => 'Pelunasan sewa bulan pertama via transfer BNI',
        ]);
        $this->ensurePayment($andiInvDec, [
            'amount' => 2000000, 'method' => Payment::METHOD_TRANSFER, 'status' => Payment::STATUS_VERIFIED,
            'paid_at' => $andiStart->copy()->addMonthNoOverflow()->addDays(4)->setTime(16, 0),
            'verified_at' => $andiStart->copy()->addMonthNoOverflow()->addDays(4)->setTime(16, 30),
            'verified_by' => $keuangan->id, 'recorded_by' => $keuangan->id, 'notes' => 'Cicilan pertama transfer BNI',
        ]);

        $andiInvNov->recalculateStatus();
        $andiInvDec->recalculateStatus();
        $andiInvJan->recalculateStatus();

        // --- Dewi Lestari: Kamar 1, Kos Putri Anggrek ---
        $dewiStart = today()->startOfMonth()->subMonthsNoOverflow(1);
        $dewiEnd = $dewiStart->copy()->addYearNoOverflow()->subDay();

        $tenancyDewi = $this->ensureTenancy(
            $anggrek,
            $properties['anggrek']['units']['Kamar 1'],
            $dewi,
            $dewiStart,
            $dewiEnd,
            1250000,
            'monthly',
            1,
            300000,
            null,
            'Kontrak 12 bulan.',
        );

        $dewiInv0 = $billing->createInvoiceForPeriod($tenancyDewi, $dewiStart, $dewiStart);
        $dewiInv1 = $billing->createInvoiceForPeriod($tenancyDewi, $dewiStart->copy()->addMonthNoOverflow(), $dewiStart->copy()->addMonthNoOverflow());

        $this->ensurePayment($dewiInv0, [
            'amount' => 1250000, 'method' => Payment::METHOD_QRIS, 'status' => Payment::STATUS_VERIFIED,
            'paid_at' => $dewiStart->copy()->addDays(1)->setTime(9, 0), 'verified_at' => $dewiStart->copy()->addDays(1)->setTime(9, 30),
            'verified_by' => $owner->id, 'recorded_by' => $owner->id, 'notes' => 'QRIS dinamis',
        ]);
        $this->ensurePayment($dewiInv1, [
            'amount' => 1250000, 'method' => Payment::METHOD_QRIS, 'status' => Payment::STATUS_VERIFIED,
            'paid_at' => $dewiStart->copy()->addMonthNoOverflow()->addDay()->setTime(8, 15),
            'verified_at' => $dewiStart->copy()->addMonthNoOverflow()->addDay()->setTime(8, 45),
            'verified_by' => $owner->id, 'recorded_by' => $owner->id, 'notes' => 'QRIS dinamis',
        ]);

        $dewiInv0->recalculateStatus();
        $dewiInv1->recalculateStatus();
    }

    /**
     * @param  array<string, array{property: Property, units: array<string, Unit>}>  $properties
     * @param  array<string, User>  $users
     */
    /**
     * @param  array<string, array{property: Property, units: array<string, Unit>}>  $properties
     * @param  array<string, User>  $users
     */
    private function seedCommunity(array $properties, array $users): void
    {
        $melati = $properties['melati']['property'];
        $portalUser = $users['penghuni'];
        $operasional = $users['operasional'];

        // Kontrak yang sudah berakhir dengan deposit belum diselesaikan (contoh alur check-out).
        $rizky = Tenant::query()->updateOrCreate(
            ['email' => 'rizky.maulana@example.com'],
            [
                'property_id' => $melati->id,
                'name' => 'Rizky Maulana',
                'phone' => '081355556666',
                'id_number' => '3374052003950005',
                'address' => 'Jl. Sekaran Raya No. 7, Semarang',
                'emergency_name' => 'Dian Maulana',
                'emergency_phone' => '081355557777',
                'notes' => 'Mantan penghuni Kamar B1, kontrak selesai dan menunggu penyelesaian deposit.',
            ],
        );

        $endedAt = today()->subDays(5);
        $endedStart = $endedAt->copy()->subYear()->addDay();
        $unitB1 = $properties['melati']['units']['Kamar B1'];

        Tenancy::query()->updateOrCreate(
            [
                'unit_id' => $unitB1->id,
                'tenant_id' => $rizky->id,
                'start_date' => $endedStart->toDateString(),
            ],
            [
                'property_id' => $melati->id,
                'end_date' => $endedAt->toDateString(),
                'rent_amount' => 1800000,
                'billing_cycle' => 'monthly',
                'due_day' => 1,
                'deposit_amount' => 500000,
                'status' => Tenancy::STATUS_ENDED,
                'ended_at' => $endedAt->copy()->setTime(10, 0),
                'notes' => 'Kontrak 1 tahun selesai. Deposit Rp 500.000 belum diselesaikan.',
            ],
        );

        Announcement::query()->updateOrCreate(
            ['property_id' => $melati->id, 'title' => 'Pemeliharaan air PAM hari Sabtu'],
            [
                'body' => "Yth. penghuni Kos Melati Jaya,\n\nPada hari Sabtu pukul 08.00-12.00 akan dilakukan perbaikan pipa air PAM. Selama perbaikan, air mungkin tersedia dengan tekanan lebih rendah. Mohon menampung air secukupnya untuk kebutuhan pagi.\n\nTerima kasih atas pengertiannya.",
                'created_by' => $users['owner']->id,
                'published_at' => now()->subDay()->setTime(9, 0),
            ],
        );

        Announcement::query()->updateOrCreate(
            ['property_id' => $melati->id, 'title' => 'Jadwal kebersihan area parkir'],
            [
                'body' => 'Area parkir akan dibersihkan setiap hari Minggu pagi. Mohon pastikan kendaraan tidak menghalangi jalur pembersihan.',
                'created_by' => $users['owner']->id,
                'published_at' => now()->subDays(4)->setTime(10, 0),
            ],
        );

        $budiTenancy = Tenancy::query()
            ->whereHas('tenant', fn ($query) => $query->where('email', 'budi.santoso@example.com'))
            ->first();

        if ($budiTenancy) {
            MaintenanceTicket::query()->updateOrCreate(
                ['tenancy_id' => $budiTenancy->id, 'title' => 'AC kamar kurang dingin'],
                [
                    'property_id' => $budiTenancy->property_id,
                    'unit_id' => $budiTenancy->unit_id,
                    'tenant_id' => $budiTenancy->tenant_id,
                    'created_by' => $portalUser->id,
                    'description' => 'AC menyala normal tetapi udara tidak terasa dingin sejak dua hari terakhir, terutama siang hari. Mohon dibantu pengecekan.',
                    'status' => MaintenanceTicket::STATUS_OPEN,
                    'review_note' => null,
                    'handled_by' => null,
                    'handled_at' => null,
                ],
            );
        }

        $sitiTenancy = Tenancy::query()
            ->whereHas('tenant', fn ($query) => $query->where('email', 'siti.aminah@example.com'))
            ->first();

        if ($sitiTenancy) {
            MaintenanceTicket::query()->updateOrCreate(
                ['tenancy_id' => $sitiTenancy->id, 'title' => 'Keran wastafel kamar mandi bocor'],
                [
                    'property_id' => $sitiTenancy->property_id,
                    'unit_id' => $sitiTenancy->unit_id,
                    'tenant_id' => $sitiTenancy->tenant_id,
                    'created_by' => null,
                    'description' => 'Keran wastafel menetes terus walau sudah ditutup rapat, membuat lantai kamar mandi basah.',
                    'status' => MaintenanceTicket::STATUS_IN_PROGRESS,
                    'review_note' => 'Teknisi sudah mengecek, penggantian karet keran dijadwalkan Kamis pagi.',
                    'handled_by' => $operasional->id,
                    'handled_at' => now()->subHours(20),
                ],
            );
        }
    }

    /**
     * @param  array<string, array{property: Property, units: array<string, Unit>}>  $properties
     */
    private function seedReconciliation(array $properties): void
    {
        $asri = $properties['asri']['property'];
        $melati = $properties['melati']['property'];

        $mutations = [
            [
                'raw_hash' => hash('sha256', 'demo-mutasi-001'),
                'organization_id' => $asri->organization_id,
                'property_id' => $asri->id,
                'mutation_date' => today()->subDay()->toDateString(),
                'amount' => 3500000,
                'bank_name' => 'BCA',
                'method' => 'transfer',
                'description' => 'Transfer Andi Pratama sewa Rumah Type 36',
                'reference' => 'TRF-DEMO-001',
                'status' => BankMutation::STATUS_UNMATCHED,
            ],
            [
                'raw_hash' => hash('sha256', 'demo-mutasi-002'),
                'organization_id' => $melati->organization_id,
                'property_id' => $melati->id,
                'mutation_date' => today()->toDateString(),
                'amount' => 1500000,
                'bank_name' => 'BCA',
                'method' => 'transfer',
                'description' => 'Transfer masuk',
                'reference' => 'TRF-DEMO-002',
                'status' => BankMutation::STATUS_UNMATCHED,
            ],
        ];

        foreach ($mutations as $mutation) {
            BankMutation::query()->updateOrCreate(['raw_hash' => $mutation['raw_hash']], $mutation);
        }
    }

    /**
     * @param  list<float|int>  $amounts
     */
    private function ensureInstallmentPlan(Invoice $invoice, array $amounts, Carbon $firstDue): void
    {
        foreach (array_values($amounts) as $index => $amount) {
            InvoiceInstallment::query()->updateOrCreate(
                ['invoice_id' => $invoice->id, 'installment_no' => $index + 1],
                [
                    'amount' => $amount,
                    'due_date' => $firstDue->copy()->addMonthsNoOverflow($index)->toDateString(),
                ],
            );
        }
    }

    private function seedBookings(array $properties, array $users): void
    {
        $owner = $users['owner'];
        $keuangan = $users['keuangan'];

        // Booking terkonfirmasi (DP terverifikasi) — Kamar A3, Kos Melati Jaya
        $fajarStart = today()->addDays(3);
        $fajarBooking = Booking::query()->updateOrCreate(
            ['unit_id' => $properties['melati']['units']['Kamar A3']->id, 'guest_email' => 'fajar.nugroho@example.com'],
            [
                'booking_code' => 'BK-'.today()->format('ymd').'-FJR1',
                'guest_token' => str_repeat('b', 60).substr(md5('fajar-booking'), 0, 4),
                'property_id' => $properties['melati']['property']->id,
                'guest_name' => 'Fajar Nugroho',
                'guest_phone' => '081212341234',
                'start_date' => $fajarStart->toDateString(),
                'end_date' => $fajarStart->copy()->addMonthNoOverflow()->subDay()->toDateString(),
                'duration_count' => 1,
                'billing_cycle' => 'monthly',
                'rent_amount' => 1500000,
                'total_rent' => 1500000,
                'dp_amount' => 300000,
                'status' => Booking::STATUS_CONFIRMED,
                'expires_at' => null,
                'verified_by' => $keuangan->id,
                'verified_at' => now()->subDay()->setTime(14, 0),
                'notes' => 'Rencana check-in tanggal mulai, datang sekitar pukul 13.00.',
            ],
        );

        Payment::query()->firstOrCreate(
            ['booking_id' => $fajarBooking->id, 'status' => Payment::STATUS_VERIFIED, 'amount' => 300000],
            [
                'property_id' => $properties['melati']['property']->id,
                'method' => Payment::METHOD_TRANSFER,
                'paid_at' => now()->subDay()->setTime(12, 30),
                'verified_by' => $keuangan->id,
                'verified_at' => now()->subDay()->setTime(14, 0),
                'notes' => 'DP booking via transfer BCA',
            ],
        );

        // Booking menunggu verifikasi DP — Rumah Type 45, Griya Asri Kontrakan (tahunan)
        $linaStart = today()->addDays(7);
        $linaBooking = Booking::query()->updateOrCreate(
            ['unit_id' => $properties['asri']['units']['Rumah Type 45']->id, 'guest_email' => 'lina.marlina@example.com'],
            [
                'booking_code' => 'BK-'.today()->format('ymd').'-LNA2',
                'guest_token' => str_repeat('c', 60).substr(md5('lina-booking'), 0, 4),
                'property_id' => $properties['asri']['property']->id,
                'guest_name' => 'Lina Marlina',
                'guest_phone' => '081312345678',
                'start_date' => $linaStart->toDateString(),
                'end_date' => $linaStart->copy()->addYearNoOverflow()->subDay()->toDateString(),
                'duration_count' => 1,
                'billing_cycle' => 'yearly',
                'rent_amount' => 42000000,
                'total_rent' => 42000000,
                'dp_amount' => 1000000,
                'status' => Booking::STATUS_WAITING_VERIFICATION,
                'expires_at' => null,
                'notes' => 'Sewa tahunan untuk keluarga, rencana pindah awal bulan.',
            ],
        );

        Payment::query()->firstOrCreate(
            ['booking_id' => $linaBooking->id, 'status' => Payment::STATUS_PENDING, 'amount' => 1000000],
            [
                'property_id' => $properties['asri']['property']->id,
                'method' => Payment::METHOD_TRANSFER,
                'paid_at' => now()->subHours(2),
                'proof_path' => 'payment-proofs/demo-bukti-transfer.jpg',
                'notes' => 'Transfer BNI a.n. Lina Marlina, mohon diverifikasi.',
            ],
        );

        // Booking menunggu pembayaran DP (slot ditahan sementara) — Kamar B1, Kos Melati Jaya
        $rizkyStart = today()->addDays(5);
        Booking::query()->updateOrCreate(
            ['unit_id' => $properties['melati']['units']['Kamar B1']->id, 'guest_email' => 'rizky.maulana@example.com'],
            [
                'booking_code' => 'BK-'.today()->format('ymd').'-RZK3',
                'guest_token' => str_repeat('d', 60).substr(md5('rizky-booking'), 0, 4),
                'property_id' => $properties['melati']['property']->id,
                'guest_name' => 'Rizky Maulana',
                'guest_phone' => '085712345678',
                'start_date' => $rizkyStart->toDateString(),
                'end_date' => $rizkyStart->copy()->addMonthNoOverflow()->subDay()->toDateString(),
                'duration_count' => 1,
                'billing_cycle' => 'monthly',
                'rent_amount' => 1800000,
                'total_rent' => 1800000,
                'dp_amount' => 360000,
                'status' => Booking::STATUS_PENDING_PAYMENT,
                'expires_at' => now()->addMinutes(55),
                'notes' => 'Ingin kamar lantai 2 dengan balkon.',
            ],
        );

        // Booking kedaluwarsa (contoh riwayat) — Rumah Type 36 B, Griya Asri Kontrakan
        $agusStart = today()->addDays(2);
        Booking::query()->updateOrCreate(
            ['unit_id' => $properties['asri']['units']['Rumah Type 36 B']->id, 'guest_email' => 'agus.saputra@example.com'],
            [
                'booking_code' => 'BK-'.today()->subDay()->format('ymd').'-AGS4',
                'guest_token' => str_repeat('e', 60).substr(md5('agus-booking'), 0, 4),
                'property_id' => $properties['asri']['property']->id,
                'guest_name' => 'Agus Saputra',
                'guest_phone' => '085699998888',
                'start_date' => $agusStart->toDateString(),
                'end_date' => $agusStart->copy()->addMonthNoOverflow()->subDay()->toDateString(),
                'duration_count' => 1,
                'billing_cycle' => 'monthly',
                'rent_amount' => 3200000,
                'total_rent' => 3200000,
                'dp_amount' => 1000000,
                'status' => Booking::STATUS_EXPIRED,
                'expires_at' => now()->subMinutes(30),
                'notes' => 'Tidak menyelesaikan pembayaran DP sampai batas waktu.',
            ],
        );
    }

    /**
     * @param  array<string, array{property: Property, units: array<string, Unit>}>  $properties
     * @param  array<string, ExpenseCategory>  $categories
     * @param  array<string, User>  $users
     */
    private function seedExpenses(array $properties, array $categories, array $users): void
    {
        $owner = $users['owner'];
        $keuangan = $users['keuangan'];
        $thisMonth = today()->startOfMonth();
        $lastMonth = $thisMonth->copy()->subMonthNoOverflow();

        $rows = [
            ['melati', $lastMonth->copy()->day(4), 'Listrik', 420000, 'Token listrik area bersama dan kamar.', $keuangan],
            ['melati', $lastMonth->copy()->day(5), 'Internet', 300000, 'Tagihan internet 100 Mbps.', $keuangan],
            ['melati', $lastMonth->copy()->day(10), 'Kebersihan', 350000, 'Honor petugas kebersihan bulanan.', $keuangan],
            ['melati', $lastMonth->copy()->day(25), 'Perbaikan', 275000, 'Servis AC Kamar B2.', $keuangan],

            ['melati', $thisMonth->copy()->day(3), 'Internet', 300000, 'Tagihan internet 100 Mbps.', $keuangan],
            ['melati', $thisMonth->copy()->day(5), 'Listrik', 450000, 'Token listrik area bersama dan kamar.', $keuangan],
            ['melati', $thisMonth->copy()->day(8), 'Kebersihan', 350000, 'Honor petugas kebersihan bulanan.', $keuangan],
            ['melati', $thisMonth->copy()->day(15), 'Perbaikan', 275000, 'Pengecatan ulang dan perbaikan AC Kamar B2.', $owner],

            ['asri', $lastMonth->copy()->day(12), 'Perbaikan', 500000, 'Perbaikan keran dan saluran air Rumah Type 36 B.', $keuangan],
            ['asri', $lastMonth->copy()->day(20), 'Pajak & Retribusi', 300000, 'Iuran keamanan dan kebersihan lingkungan.', $keuangan],
            ['asri', $thisMonth->copy()->day(6), 'Perbaikan', 850000, 'Perbaikan atap bocor Rumah Type 36.', $keuangan],
            ['asri', $thisMonth->copy()->day(12), 'Pajak & Retribusi', 400000, 'PBB tahunan dan iuran lingkungan.', $owner],

            ['anggrek', $lastMonth->copy()->day(5), 'Listrik', 260000, 'Token listrik area bersama.', $owner],
            ['anggrek', $lastMonth->copy()->day(10), 'Kebersihan', 200000, 'Honor petugas kebersihan.', $owner],
            ['anggrek', $thisMonth->copy()->day(5), 'Listrik', 280000, 'Token listrik area bersama.', $owner],
            ['anggrek', $thisMonth->copy()->day(10), 'Kebersihan', 200000, 'Honor petugas kebersihan.', $owner],
            ['anggrek', $thisMonth->copy()->day(14), 'Perlengkapan', 175000, 'Penggantian lampu teras dan alat kebersihan.', $owner],
        ];

        foreach ($rows as [$key, $date, $categoryName, $amount, $description, $recorder]) {
            $expense = Expense::query()
                ->where('property_id', $properties[$key]['property']->id)
                ->whereDate('date', $date->toDateString())
                ->where('description', $description)
                ->first();

            if ($expense) {
                continue;
            }

            Expense::query()->create([
                'property_id' => $properties[$key]['property']->id,
                'expense_category_id' => $categories[$categoryName]->id,
                'date' => $date->toDateString(),
                'amount' => $amount,
                'description' => $description,
                'recorded_by' => $recorder->id,
            ]);
        }
    }

    /**
     * @param  array<string, array{property: Property, units: array<string, Unit>}>  $properties
     */
    private function seedInquiries(array $properties): void
    {
        $rows = [
            ['melati', 'Kamar A3', 'Yoga Pratama', 'yoga.pratama@example.com', '081255556666', 'Apakah Kamar A3 masih tersedia untuk bulan depan? Apakah bisa bayar bulanan dan bagaimana cara booking-nya?', 'new'],
            ['asri', 'Rumah Type 45', 'Maya Kartika', 'maya.kartika@example.com', '081266667777', 'Tanya kontrakan tahunan Rumah Type 45, apakah harga bisa nego jika perpanjang 2 tahun? Apakah boleh survei lokasi akhir pekan?', 'contacted'],
            ['anggrek', 'Kamar 2', 'Nadia Putri', 'nadia.putri@example.com', '081277778888', 'Kos putri masih ada kamar kosong? Apakah listrik dan WiFi sudah termasuk harga sewa?', 'new'],
        ];

        foreach ($rows as [$key, $unitName, $name, $email, $phone, $message, $status]) {
            Inquiry::query()->firstOrCreate(
                ['property_id' => $properties[$key]['property']->id, 'phone' => $phone],
                [
                    'unit_id' => $properties[$key]['units'][$unitName]->id,
                    'name' => $name,
                    'email' => $email,
                    'message' => $message,
                    'status' => $status,
                ],
            );
        }
    }

    /**
     * @param  array<string, array{property: Property, units: array<string, Unit>}>  $properties
     * @param  array<string, User>  $users
     */
    private function seedActivityLogs(array $properties, array $users): void
    {
        $logs = [
            ['property.created', 'Properti Kos Melati Jaya dibuat.', $properties['melati']['property']->id, $users['owner']->id],
            ['property.created', 'Properti Griya Asri Kontrakan dibuat.', $properties['asri']['property']->id, $users['owner']->id],
            ['qris.updated', 'QRIS statis properti Kos Melati Jaya disimpan (merchant: Kos Melati Jaya).', $properties['melati']['property']->id, $users['owner']->id],
            ['qris.updated', 'QRIS statis properti Griya Asri Kontrakan disimpan (merchant: Griya Asri Kontrakan).', $properties['asri']['property']->id, $users['owner']->id],
            ['settings.updated', 'Pengaturan situs diperbarui.', null, $users['owner']->id],
        ];

        foreach ($logs as [$action, $description, $propertyId, $userId]) {
            ActivityLog::query()->firstOrCreate(
                ['action' => $action, 'description' => $description],
                ['organization_id' => $this->organizationId, 'property_id' => $propertyId, 'user_id' => $userId],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ensureUnit(Property $property, string $name, array $attributes): Unit
    {
        return Unit::query()->updateOrCreate(
            ['property_id' => $property->id, 'name' => $name],
            $attributes,
        );
    }

    private function ensureTenancy(
        Property $property,
        Unit $unit,
        Tenant $tenant,
        Carbon $start,
        ?Carbon $end,
        float $rent,
        string $billingCycle,
        int $dueDay,
        float $deposit,
        ?Booking $booking = null,
        ?string $notes = null,
    ): Tenancy {
        $tenancy = Tenancy::query()
            ->where('unit_id', $unit->id)
            ->where('tenant_id', $tenant->id)
            ->whereDate('start_date', $start->toDateString())
            ->first();

        $attributes = [
            'property_id' => $property->id,
            'booking_id' => $booking?->id,
            'end_date' => $end?->toDateString(),
            'rent_amount' => $rent,
            'billing_cycle' => $billingCycle,
            'due_day' => $dueDay,
            'deposit_amount' => $deposit,
            'status' => Tenancy::STATUS_ACTIVE,
            'notes' => $notes,
        ];

        if ($tenancy) {
            $tenancy->update($attributes);

            return $tenancy->refresh();
        }

        return Tenancy::query()->create([
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
            'start_date' => $start->toDateString(),
            ...$attributes,
        ]);
    }

    private function ensureBankAccount(Property $property, string $bank, string $number, string $holder, int $sortOrder): BankAccount
    {
        return BankAccount::query()->updateOrCreate(
            ['property_id' => $property->id, 'account_number' => $number],
            ['bank_name' => $bank, 'account_holder' => $holder, 'is_active' => true, 'sort_order' => $sortOrder],
        );
    }

    /**
     * @param  array<string, Facility>  $facilities
     * @param  list<string>  $names
     * @return list<int>
     */
    private function facilityIds(array $facilities, array $names): array
    {
        return array_map(fn (string $name): int => $facilities[$name]->id, $names);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ensurePayment(Invoice $invoice, array $attributes): Payment
    {
        return Payment::query()->firstOrCreate(
            [
                'invoice_id' => $invoice->id,
                'amount' => $attributes['amount'],
                'method' => $attributes['method'],
                'status' => $attributes['status'],
                'notes' => $attributes['notes'] ?? null,
            ],
            [
                'property_id' => $invoice->property_id,
                'booking_id' => $attributes['booking_id'] ?? null,
                'proof_path' => $attributes['proof_path'] ?? null,
                'paid_at' => $attributes['paid_at'] ?? now(),
                'verified_by' => $attributes['verified_by'] ?? null,
                'verified_at' => $attributes['verified_at'] ?? null,
                'rejection_reason' => $attributes['rejection_reason'] ?? null,
                'recorded_by' => $attributes['recorded_by'] ?? null,
            ],
        );
    }

    /**
     * Generate a simple gradient JPEG illustration with GD (falls back to a tiny valid JPEG when GD is unavailable).
     *
     * @param  array{0: int, 1: int, 2: int}  $fromColor
     * @param  array{0: int, 1: int, 2: int}  $toColor
     * @param  list<string>  $extraLines
     */
    private function generateImage(string $disk, string $path, string $title, array $extraLines, array $fromColor, array $toColor): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            Storage::disk($disk)->put($path, $this->fallbackJpeg());

            return;
        }

        $width = 1200;
        $height = 800;
        $image = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / $height;
            $color = imagecolorallocate(
                $image,
                (int) round($fromColor[0] + ($toColor[0] - $fromColor[0]) * $ratio),
                (int) round($fromColor[1] + ($toColor[1] - $fromColor[1]) * $ratio),
                (int) round($fromColor[2] + ($toColor[2] - $fromColor[2]) * $ratio),
            );
            imageline($image, 0, $y, $width, $y, $color);
        }

        $soft = imagecolorallocatealpha($image, 255, 255, 255, 112);
        imagefilledellipse($image, 1030, 140, 420, 420, $soft);
        imagefilledellipse($image, 120, 720, 360, 360, $soft);
        imagefilledellipse($image, 880, 640, 260, 260, $soft);

        $white = imagecolorallocate($image, 255, 255, 255);
        $whiteSoft = imagecolorallocatealpha($image, 255, 255, 255, 30);

        imagefilledrectangle($image, 84, 110, 92, 148, $white);

        $fontPath = $this->findFont();
        $y = 196;

        if ($fontPath !== null) {
            imagettftext($image, 54, 0, 112, $y, $white, $fontPath, $title);
            $lineY = 264;

            foreach ($extraLines as $index => $line) {
                imagettftext($image, $index === 0 ? 24 : 20, 0, 114, $lineY, $index === 0 ? $white : $whiteSoft, $fontPath, $line);
                $lineY += 46;
            }
        } else {
            imagestring($image, 5, 112, 140, strtoupper($title), $white);
            $lineY = 180;

            foreach ($extraLines as $line) {
                imagestring($image, 3, 112, $lineY, strtoupper($line), $white);
                $lineY += 28;
            }
        }

        imagestring($image, 2, $width - 190, $height - 36, 'Herakos Demo', $whiteSoft);

        ob_start();
        imagejpeg($image, null, 82);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        Storage::disk($disk)->put($path, $binary);
    }

    private function findFont(): ?string
    {
        $candidates = [
            'C:\\Windows\\Fonts\\segoeuib.ttf',
            'C:\\Windows\\Fonts\\arialbd.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function fallbackJpeg(): string
    {
        return (string) base64_decode(
            '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=',
            true
        );
    }
}
