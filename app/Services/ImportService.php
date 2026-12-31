<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImportService
{
    public const TYPES = ['units', 'tenants', 'tenancies', 'payments'];

    public function __construct(
        private SpreadsheetReader $reader,
        private BillingService $billing,
        private AccessService $access,
    ) {}

    /**
     * @return array<string, array{label: string, description: string, columns: list<array{key: string, label: string, required: bool, hint: string, example: string}>}>
     */
    public function definitions(): array
    {
        return [
            'units' => [
                'label' => 'Unit',
                'description' => 'Impor daftar kamar/rumah ke properti yang sudah ada. Unit dengan nama yang sama di properti yang sama akan dilewati.',
                'columns' => [
                    ['key' => 'properti', 'label' => 'properti', 'required' => true, 'hint' => 'Nama atau slug properti yang sudah terdaftar.', 'example' => 'Kos Melati Jaya'],
                    ['key' => 'nama_unit', 'label' => 'nama_unit', 'required' => true, 'hint' => 'Nama kamar/unit, unik per properti.', 'example' => 'Kamar C1'],
                    ['key' => 'tipe_sewa', 'label' => 'tipe_sewa', 'required' => false, 'hint' => 'per_kamar atau unit_utuh (default per_kamar).', 'example' => 'per_kamar'],
                    ['key' => 'siklus', 'label' => 'siklus', 'required' => false, 'hint' => 'bulanan atau tahunan (default bulanan).', 'example' => 'bulanan'],
                    ['key' => 'harga', 'label' => 'harga', 'required' => true, 'hint' => 'Harga sewa per siklus (angka).', 'example' => '1500000'],
                    ['key' => 'deposit', 'label' => 'deposit', 'required' => false, 'hint' => 'Deposit (default 0).', 'example' => '500000'],
                    ['key' => 'luas_m2', 'label' => 'luas_m2', 'required' => false, 'hint' => 'Luas dalam m².', 'example' => '12'],
                    ['key' => 'kapasitas', 'label' => 'kapasitas', 'required' => false, 'hint' => 'Kapasitas orang, 1–20 (default 1).', 'example' => '1'],
                    ['key' => 'status', 'label' => 'status', 'required' => false, 'hint' => 'active, maintenance, atau inactive (default active).', 'example' => 'active'],
                    ['key' => 'deskripsi', 'label' => 'deskripsi', 'required' => false, 'hint' => 'Deskripsi unit (opsional).', 'example' => 'Kamar lantai 1 dekat taman.'],
                ],
            ],
            'tenants' => [
                'label' => 'Penghuni',
                'description' => 'Impor data penghuni ke properti yang sudah ada. Baris dengan email yang sudah terdaftar akan dilewati.',
                'columns' => [
                    ['key' => 'properti', 'label' => 'properti', 'required' => true, 'hint' => 'Nama atau slug properti yang sudah terdaftar.', 'example' => 'Kos Melati Jaya'],
                    ['key' => 'nama', 'label' => 'nama', 'required' => true, 'hint' => 'Nama lengkap penghuni.', 'example' => 'Rani Kusuma'],
                    ['key' => 'email', 'label' => 'email', 'required' => false, 'hint' => 'Email unik (dipakai untuk undangan portal).', 'example' => 'rani@example.com'],
                    ['key' => 'telepon', 'label' => 'telepon', 'required' => false, 'hint' => 'Nomor telepon/WhatsApp.', 'example' => '081234567890'],
                    ['key' => 'nik', 'label' => 'nik', 'required' => false, 'hint' => 'Nomor identitas/KTP.', 'example' => '3374010101010001'],
                    ['key' => 'alamat', 'label' => 'alamat', 'required' => false, 'hint' => 'Alamat asal.', 'example' => 'Jl. Contoh No. 1, Semarang'],
                    ['key' => 'kontak_darurat_nama', 'label' => 'kontak_darurat_nama', 'required' => false, 'hint' => 'Nama kontak darurat.', 'example' => 'Budi Kusuma'],
                    ['key' => 'kontak_darurat_telepon', 'label' => 'kontak_darurat_telepon', 'required' => false, 'hint' => 'Telepon kontak darurat.', 'example' => '081234567891'],
                    ['key' => 'catatan', 'label' => 'catatan', 'required' => false, 'hint' => 'Catatan tambahan.', 'example' => 'Rekan kerja, butuh parkir motor.'],
                ],
            ],
            'tenancies' => [
                'label' => 'Kontrak',
                'description' => 'Impor kontrak sewa. Penghuni dicari berdasarkan email/nama (atau dibuat baru), tagihan pertama otomatis dibuat untuk kontrak aktif. Kontrak yang bentrok dengan kontrak aktif lain pada unit yang sama akan dilewati.',
                'columns' => [
                    ['key' => 'properti', 'label' => 'properti', 'required' => true, 'hint' => 'Nama atau slug properti.', 'example' => 'Kos Melati Jaya'],
                    ['key' => 'unit', 'label' => 'unit', 'required' => true, 'hint' => 'Nama unit yang sudah terdaftar di properti tersebut.', 'example' => 'Kamar A3'],
                    ['key' => 'nama_penghuni', 'label' => 'nama_penghuni', 'required' => false, 'hint' => 'Wajib bila penghuni belum terdaftar (dicari lewat email/nama).', 'example' => 'Rani Kusuma'],
                    ['key' => 'email_penghuni', 'label' => 'email_penghuni', 'required' => false, 'hint' => 'Email penghuni untuk mencocokkan/membuat data penghuni.', 'example' => 'rani@example.com'],
                    ['key' => 'telepon_penghuni', 'label' => 'telepon_penghuni', 'required' => false, 'hint' => 'Telepon penghuni bila data penghuni dibuat baru.', 'example' => '081234567890'],
                    ['key' => 'tanggal_mulai', 'label' => 'tanggal_mulai', 'required' => true, 'hint' => 'Format YYYY-MM-DD atau DD/MM/YYYY.', 'example' => '2026-01-01'],
                    ['key' => 'tanggal_akhir', 'label' => 'tanggal_akhir', 'required' => false, 'hint' => 'Opsional; wajib untuk status ended.', 'example' => '2026-12-31'],
                    ['key' => 'harga_sewa', 'label' => 'harga_sewa', 'required' => true, 'hint' => 'Harga sewa per siklus.', 'example' => '1500000'],
                    ['key' => 'siklus', 'label' => 'siklus', 'required' => false, 'hint' => 'bulanan atau tahunan (default bulanan).', 'example' => 'bulanan'],
                    ['key' => 'tanggal_jatuh_tempo', 'label' => 'tanggal_jatuh_tempo', 'required' => false, 'hint' => 'Tanggal jatuh tempo 1–28 (default 1).', 'example' => '1'],
                    ['key' => 'deposit', 'label' => 'deposit', 'required' => false, 'hint' => 'Deposit (default 0).', 'example' => '500000'],
                    ['key' => 'status', 'label' => 'status', 'required' => false, 'hint' => 'active atau ended (default active).', 'example' => 'active'],
                    ['key' => 'catatan', 'label' => 'catatan', 'required' => false, 'hint' => 'Catatan kontrak.', 'example' => 'Kontrak 12 bulan.'],
                ],
            ],
            'payments' => [
                'label' => 'Pembayaran / Saldo Awal',
                'description' => 'Impor riwayat pembayaran atau saldo awal untuk tagihan yang sudah ada (berdasarkan nomor tagihan). Pembayaran terverifikasi langsung mengurangi sisa tagihan dan tercatat di laporan; tidak mengirim notifikasi ke penghuni.',
                'columns' => [
                    ['key' => 'properti', 'label' => 'properti', 'required' => true, 'hint' => 'Nama atau slug properti pemilik tagihan.', 'example' => 'Kos Melati Jaya'],
                    ['key' => 'nomor_tagihan', 'label' => 'nomor_tagihan', 'required' => true, 'hint' => 'Nomor tagihan yang sudah terdaftar (lihat menu Tagihan).', 'example' => 'INV-202601-ABC123'],
                    ['key' => 'tanggal_bayar', 'label' => 'tanggal_bayar', 'required' => true, 'hint' => 'Tanggal pembayaran (YYYY-MM-DD / DD/MM/YYYY), boleh dengan jam HH:MM.', 'example' => '2026-01-05'],
                    ['key' => 'nominal', 'label' => 'nominal', 'required' => true, 'hint' => 'Nominal dibayar, maksimal sisa tagihan/cicilan.', 'example' => '1500000'],
                    ['key' => 'metode', 'label' => 'metode', 'required' => false, 'hint' => 'transfer, qris, atau tunai (default transfer).', 'example' => 'transfer'],
                    ['key' => 'status', 'label' => 'status', 'required' => false, 'hint' => 'verified (default) atau pending.', 'example' => 'verified'],
                    ['key' => 'cicilan_ke', 'label' => 'cicilan_ke', 'required' => false, 'hint' => 'Opsional untuk tagihan bercicilan: nomor cicilan (1, 2, ...). Kosong = cicilan belum lunas pertama.', 'example' => '1'],
                    ['key' => 'referensi', 'label' => 'referensi', 'required' => false, 'hint' => 'Nomor referensi transaksi (opsional).', 'example' => 'TRF-001'],
                    ['key' => 'catatan', 'label' => 'catatan', 'required' => false, 'hint' => 'Catatan pembayaran (opsional).', 'example' => 'Saldo awal migrasi.'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function aliases(string $type): array
    {
        return match ($type) {
            'units' => [
                'property' => 'properti', 'nama_properti' => 'properti', 'properti' => 'properti',
                'unit' => 'nama_unit', 'nama' => 'nama_unit', 'name' => 'nama_unit', 'nama_unit' => 'nama_unit',
                'tipe' => 'tipe_sewa', 'rental_type' => 'tipe_sewa', 'tipe_sewa' => 'tipe_sewa',
                'billing_cycle' => 'siklus', 'periode' => 'siklus', 'siklus' => 'siklus',
                'price' => 'harga', 'harga_sewa' => 'harga', 'harga' => 'harga',
                'deposit' => 'deposit',
                'luas' => 'luas_m2', 'size_sqm' => 'luas_m2', 'luas_m2' => 'luas_m2',
                'capacity' => 'kapasitas', 'kapasitas' => 'kapasitas',
                'status' => 'status',
                'description' => 'deskripsi', 'keterangan' => 'deskripsi', 'deskripsi' => 'deskripsi',
            ],
            'tenants' => [
                'property' => 'properti', 'nama_properti' => 'properti', 'properti' => 'properti',
                'nama' => 'nama', 'nama_penghuni' => 'nama', 'name' => 'nama',
                'email' => 'email',
                'telepon' => 'telepon', 'phone' => 'telepon', 'no_hp' => 'telepon', 'whatsapp' => 'telepon', 'hp' => 'telepon',
                'nik' => 'nik', 'id_number' => 'nik', 'no_ktp' => 'nik',
                'alamat' => 'alamat', 'address' => 'alamat',
                'kontak_darurat_nama' => 'kontak_darurat_nama', 'emergency_name' => 'kontak_darurat_nama',
                'kontak_darurat_telepon' => 'kontak_darurat_telepon', 'emergency_phone' => 'kontak_darurat_telepon',
                'catatan' => 'catatan', 'notes' => 'catatan',
            ],
            'payments' => [
                'property' => 'properti', 'nama_properti' => 'properti', 'properti' => 'properti',
                'nomor_tagihan' => 'nomor_tagihan', 'invoice_number' => 'nomor_tagihan', 'invoice' => 'nomor_tagihan', 'no_tagihan' => 'nomor_tagihan',
                'tanggal_bayar' => 'tanggal_bayar', 'paid_at' => 'tanggal_bayar', 'tanggal' => 'tanggal_bayar', 'tgl_bayar' => 'tanggal_bayar', 'tanggal_pembayaran' => 'tanggal_bayar',
                'nominal' => 'nominal', 'amount' => 'nominal', 'jumlah' => 'nominal',
                'metode' => 'metode', 'method' => 'metode',
                'status' => 'status',
                'cicilan_ke' => 'cicilan_ke', 'installment_no' => 'cicilan_ke', 'cicilan' => 'cicilan_ke',
                'referensi' => 'referensi', 'reference' => 'referensi', 'ref' => 'referensi',
                'catatan' => 'catatan', 'notes' => 'catatan', 'keterangan' => 'catatan',
            ],
            default => [
                'property' => 'properti', 'nama_properti' => 'properti', 'properti' => 'properti',
                'unit' => 'unit', 'nama_unit' => 'unit',
                'nama_penghuni' => 'nama_penghuni', 'nama' => 'nama_penghuni', 'tenant' => 'nama_penghuni',
                'email_penghuni' => 'email_penghuni', 'email' => 'email_penghuni',
                'telepon_penghuni' => 'telepon_penghuni', 'telepon' => 'telepon_penghuni', 'phone' => 'telepon_penghuni',
                'tanggal_mulai' => 'tanggal_mulai', 'start_date' => 'tanggal_mulai', 'mulai' => 'tanggal_mulai',
                'tanggal_akhir' => 'tanggal_akhir', 'end_date' => 'tanggal_akhir', 'akhir' => 'tanggal_akhir',
                'harga_sewa' => 'harga_sewa', 'harga' => 'harga_sewa', 'rent_amount' => 'harga_sewa', 'price' => 'harga_sewa',
                'siklus' => 'siklus', 'billing_cycle' => 'siklus',
                'tanggal_jatuh_tempo' => 'tanggal_jatuh_tempo', 'due_day' => 'tanggal_jatuh_tempo', 'jatuh_tempo' => 'tanggal_jatuh_tempo',
                'deposit' => 'deposit', 'deposit_amount' => 'deposit',
                'status' => 'status',
                'catatan' => 'catatan', 'notes' => 'catatan',
            ],
        };
    }

    /**
     * @return list<string>
     */
    public function templateHeaders(string $type): array
    {
        $this->assertType($type);

        return array_map(fn (array $column): string => $column['label'], $this->definitions()[$type]['columns']);
    }

    /**
     * @return list<list<string>>
     */
    public function templateRows(string $type): array
    {
        return [$this->templateHeaders($type)];
    }

    /**
     * @return array{type: string, label: string, total: int, imported: int, skipped: int, errors: list<array{row: int, message: string}>, error_count: int}
     */
    public function import(string $type, UploadedFile $file, User $actor): array
    {
        $this->assertType($type);
        $definition = $this->definitions()[$type];
        $rows = $this->reader->read($file);

        [$headerMap, $missing] = $this->mapHeaders($type, $rows[0]);

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'file' => 'Kolom wajib tidak ditemukan di baris header: '.implode(', ', $missing).'. Gunakan template yang tersedia.',
            ]);
        }

        $properties = $this->propertyMap();
        $imported = 0;
        $skipped = 0;
        $errors = [];
        $errorCount = 0;
        $dataRows = array_slice($rows, 1);

        foreach ($dataRows as $index => $row) {
            $rowNumber = $index + 2;
            $data = [];

            foreach ($headerMap as $columnIndex => $key) {
                $data[$key] = trim((string) ($row[$columnIndex] ?? ''));
            }

            try {
                DB::transaction(function () use ($type, $data, $properties, $actor): void {
                    match ($type) {
                        'units' => $this->importUnit($data, $properties),
                        'tenants' => $this->importTenant($data, $properties),
                        'payments' => $this->importPayment($data, $properties, $actor),
                        default => $this->importTenancy($data, $properties),
                    };
                });
                $imported++;
            } catch (ValidationException $exception) {
                $skipped++;
                $errorCount++;
                $message = implode(' ', array_map('strval', Arr::flatten($exception->errors())));

                if (count($errors) < 100) {
                    $errors[] = ['row' => $rowNumber, 'message' => $message];
                }
            } catch (Throwable $exception) {
                report($exception);
                $skipped++;
                $errorCount++;

                if (count($errors) < 100) {
                    $errors[] = ['row' => $rowNumber, 'message' => 'Baris gagal diproses karena kesalahan data.'];
                }
            }
        }

        $this->access->logActivity(
            'data.imported',
            "Impor data {$definition['label']}: {$imported} berhasil, {$skipped} dilewati.",
            null,
            null,
            ['type' => $type, 'total' => count($dataRows), 'imported' => $imported, 'skipped' => $skipped],
            $actor,
        );

        return [
            'type' => $type,
            'label' => $definition['label'],
            'total' => count($dataRows),
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
            'error_count' => $errorCount,
        ];
    }

    /**
     * @param  list<string>  $headerRow
     * @return array{0: array<int, string>, 1: list<string>}
     */
    private function mapHeaders(string $type, array $headerRow): array
    {
        $aliases = $this->aliases($type);
        $map = [];
        $found = [];

        foreach ($headerRow as $index => $header) {
            $normalized = $this->normalizeHeader($header);
            $key = $aliases[$normalized] ?? null;

            if ($key !== null && ! in_array($key, $found, true)) {
                $map[(int) $index] = $key;
                $found[] = $key;
            }
        }

        $missing = [];

        foreach ($this->definitions()[$type]['columns'] as $column) {
            if ($column['required'] && ! in_array($column['key'], $found, true)) {
                $missing[] = $column['label'];
            }
        }

        return [$map, $missing];
    }

    private function normalizeHeader(string $header): string
    {
        $header = strtolower(trim($header));
        $header = preg_replace('/[^a-z0-9]+/', '_', $header) ?? '';

        return trim($header, '_');
    }

    /**
     * @return array<string, Property>
     */
    private function propertyMap(): array
    {
        $map = [];

        foreach (Property::query()->get() as $property) {
            $map[mb_strtolower(trim($property->name))] = $property;
            $map[mb_strtolower(trim($property->slug))] = $property;
        }

        return $map;
    }

    /**
     * @param  array<string, Property>  $properties
     */
    private function resolveProperty(string $value, array $properties): Property
    {
        $key = mb_strtolower(trim($value));

        if ($key === '' || ! isset($properties[$key])) {
            throw ValidationException::withMessages(['properti' => "Properti \"{$value}\" tidak ditemukan."]);
        }

        return $properties[$key];
    }

    /**
     * @param  array<string, string>  $data
     * @param  array<string, Property>  $properties
     */
    private function importUnit(array $data, array $properties): void
    {
        $property = $this->resolveProperty($data['properti'] ?? '', $properties);
        $name = trim($data['nama_unit'] ?? '');
        $organization = $property->organization;

        if ($organization && $organization->properties()->count() > 0) {
            $unitCount = Unit::query()->whereIn('property_id', $organization->properties()->pluck('id'))->count();

            if ($unitCount >= $organization->maxUnits()) {
                throw ValidationException::withMessages(['nama_unit' => "Batas paket {$organization->planLabel()} tercapai ({$organization->maxUnits()} unit)."]);
            }
        }

        if ($name === '' || mb_strlen($name) > 120) {
            throw ValidationException::withMessages(['nama_unit' => 'Nama unit wajib diisi (maks. 120 karakter).']);
        }

        $exists = Unit::query()
            ->where('property_id', $property->id)
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['nama_unit' => "Unit \"{$name}\" sudah ada di {$property->name}."]);
        }

        $price = $this->parseMoney($data['harga'] ?? null);

        if ($price === null || $price <= 0) {
            throw ValidationException::withMessages(['harga' => 'Harga wajib berupa angka lebih dari 0.']);
        }

        $deposit = $this->parseMoney($data['deposit'] ?? null) ?? 0.0;

        if ($deposit < 0) {
            throw ValidationException::withMessages(['deposit' => 'Deposit tidak boleh negatif.']);
        }

        $capacity = $this->parseInt($data['kapasitas'] ?? null) ?? 1;

        if ($capacity < 1 || $capacity > 20) {
            throw ValidationException::withMessages(['kapasitas' => 'Kapasitas harus antara 1 dan 20.']);
        }

        $size = trim($data['luas_m2'] ?? '');

        if (mb_strlen($size) > 20) {
            throw ValidationException::withMessages(['luas_m2' => 'Luas maksimal 20 karakter.']);
        }

        $description = trim($data['deskripsi'] ?? '');

        if (mb_strlen($description) > 2000) {
            throw ValidationException::withMessages(['deskripsi' => 'Deskripsi maksimal 2.000 karakter.']);
        }

        $maxSort = (int) Unit::query()->where('property_id', $property->id)->max('sort_order');

        Unit::create([
            'property_id' => $property->id,
            'name' => $name,
            'rental_type' => $this->parseRentalType($data['tipe_sewa'] ?? ''),
            'billing_cycle' => $this->parseCycle($data['siklus'] ?? ''),
            'price' => $price,
            'deposit' => $deposit,
            'size_sqm' => $size !== '' ? $size : null,
            'capacity' => $capacity,
            'description' => $description !== '' ? $description : null,
            'status' => $this->parseUnitStatus($data['status'] ?? ''),
            'sort_order' => $maxSort + 1,
        ]);
    }

    /**
     * @param  array<string, string>  $data
     * @param  array<string, Property>  $properties
     */
    private function importTenant(array $data, array $properties): void
    {
        $property = $this->resolveProperty($data['properti'] ?? '', $properties);
        $name = trim($data['nama'] ?? '');

        if ($name === '' || mb_strlen($name) > 255) {
            throw ValidationException::withMessages(['nama' => 'Nama penghuni wajib diisi (maks. 255 karakter).']);
        }

        $email = mb_strtolower(trim($data['email'] ?? ''));

        if ($email !== '' && (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255)) {
            throw ValidationException::withMessages(['email' => 'Format email tidak valid.']);
        }

        if ($email !== '' && Tenant::query()->whereRaw('lower(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => "Email {$email} sudah terdaftar sebagai penghuni."]);
        }

        $this->createTenant($property, [
            'name' => $name,
            'email' => $email !== '' ? $email : null,
            'phone' => $this->nullableString($data['telepon'] ?? '', 30, 'telepon'),
            'id_number' => $this->nullableString($data['nik'] ?? '', 50, 'nik'),
            'address' => $this->nullableString($data['alamat'] ?? '', 500, 'alamat'),
            'emergency_name' => $this->nullableString($data['kontak_darurat_nama'] ?? '', 255, 'kontak_darurat_nama'),
            'emergency_phone' => $this->nullableString($data['kontak_darurat_telepon'] ?? '', 30, 'kontak_darurat_telepon'),
            'notes' => $this->nullableString($data['catatan'] ?? '', 1000, 'catatan'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createTenant(Property $property, array $attributes): Tenant
    {
        return Tenant::create([
            'property_id' => $property->id,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, string>  $data
     * @param  array<string, Property>  $properties
     */
    private function importTenancy(array $data, array $properties): void
    {
        $property = $this->resolveProperty($data['properti'] ?? '', $properties);
        $unitName = trim($data['unit'] ?? '');

        if ($unitName === '') {
            throw ValidationException::withMessages(['unit' => 'Nama unit wajib diisi.']);
        }

        $unit = Unit::query()
            ->where('property_id', $property->id)
            ->whereRaw('lower(name) = ?', [mb_strtolower($unitName)])
            ->first();

        if (! $unit) {
            throw ValidationException::withMessages(['unit' => "Unit \"{$unitName}\" tidak ditemukan di {$property->name}."]);
        }

        $start = $this->parseDate($data['tanggal_mulai'] ?? '');

        if (! $start) {
            throw ValidationException::withMessages(['tanggal_mulai' => 'Tanggal mulai wajib diisi dengan format YYYY-MM-DD atau DD/MM/YYYY.']);
        }

        $end = $this->parseDate($data['tanggal_akhir'] ?? '');

        if (trim($data['tanggal_akhir'] ?? '') !== '' && ! $end) {
            throw ValidationException::withMessages(['tanggal_akhir' => 'Tanggal akhir tidak valid.']);
        }

        if ($end && $end->lt($start)) {
            throw ValidationException::withMessages(['tanggal_akhir' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.']);
        }

        $rent = $this->parseMoney($data['harga_sewa'] ?? null);

        if ($rent === null || $rent <= 0) {
            throw ValidationException::withMessages(['harga_sewa' => 'Harga sewa wajib berupa angka lebih dari 0.']);
        }

        $deposit = $this->parseMoney($data['deposit'] ?? null) ?? 0.0;

        if ($deposit < 0) {
            throw ValidationException::withMessages(['deposit' => 'Deposit tidak boleh negatif.']);
        }

        $dueDay = $this->parseInt($data['tanggal_jatuh_tempo'] ?? null) ?? 1;

        if ($dueDay < 1 || $dueDay > 28) {
            throw ValidationException::withMessages(['tanggal_jatuh_tempo' => 'Tanggal jatuh tempo harus antara 1 dan 28.']);
        }

        $cycle = $this->parseCycle($data['siklus'] ?? '');
        $status = $this->parseTenancyStatus($data['status'] ?? '');

        if ($status === Tenancy::STATUS_ENDED && ! $end) {
            throw ValidationException::withMessages(['tanggal_akhir' => 'Tanggal akhir wajib diisi untuk kontrak berstatus ended.']);
        }

        $notes = $this->nullableString($data['catatan'] ?? '', 1000, 'catatan');

        $email = mb_strtolower(trim($data['email_penghuni'] ?? ''));

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email_penghuni' => 'Format email penghuni tidak valid.']);
        }

        $name = trim($data['nama_penghuni'] ?? '');
        $tenant = null;

        if ($email !== '') {
            $tenant = Tenant::query()->whereRaw('lower(email) = ?', [$email])->first();

            if ($tenant && $tenant->property_id !== $property->id) {
                throw ValidationException::withMessages(['email_penghuni' => "Email {$email} sudah dipakai penghuni di properti lain."]);
            }
        }

        if (! $tenant && $name !== '') {
            $tenant = Tenant::query()
                ->where('property_id', $property->id)
                ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
                ->when($email !== '', fn ($query) => $query->where(function ($inner) use ($email): void {
                    $inner->whereNull('email')->orWhereRaw('lower(email) = ?', [$email]);
                }))
                ->first();
        }

        if (! $tenant) {
            if ($name === '' || mb_strlen($name) > 255) {
                throw ValidationException::withMessages(['nama_penghuni' => 'Nama penghuni wajib diisi bila data penghuni belum terdaftar.']);
            }

            if ($email !== '' && Tenant::query()->whereRaw('lower(email) = ?', [$email])->exists()) {
                throw ValidationException::withMessages(['email_penghuni' => "Email {$email} sudah terdaftar."]);
            }

            $tenant = $this->createTenant($property, [
                'name' => $name,
                'email' => $email !== '' ? $email : null,
                'phone' => $this->nullableString($data['telepon_penghuni'] ?? '', 30, 'telepon_penghuni'),
            ]);
        }

        if ($status === Tenancy::STATUS_ACTIVE) {
            $conflict = Tenancy::query()
                ->where('unit_id', $unit->id)
                ->where('status', Tenancy::STATUS_ACTIVE)
                ->whereDate('start_date', '<=', ($end ?? Carbon::create(9999, 12, 31))->toDateString())
                ->where(function ($query) use ($start): void {
                    $query->whereNull('end_date')->orWhereDate('end_date', '>=', $start->toDateString());
                })
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'unit' => "Unit \"{$unitName}\" sudah memiliki kontrak aktif pada rentang tanggal tersebut.",
                ]);
            }
        }

        $tenancy = Tenancy::create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
            'start_date' => $start->toDateString(),
            'end_date' => $end?->toDateString(),
            'rent_amount' => $rent,
            'billing_cycle' => $cycle,
            'due_day' => $dueDay,
            'deposit_amount' => $deposit,
            'status' => $status,
            'notes' => $notes,
            'ended_at' => $status === Tenancy::STATUS_ENDED ? ($end ?? today())->copy()->endOfDay() : null,
        ]);

        if ($status === Tenancy::STATUS_ACTIVE) {
            $this->billing->createInvoiceForPeriod($tenancy, $start, $start);
        }
    }

    /**
     * @param  array<string, string>  $data
     * @param  array<string, Property>  $properties
     */
    private function importPayment(array $data, array $properties, User $actor): void
    {
        $property = $this->resolveProperty($data['properti'] ?? '', $properties);
        $number = trim($data['nomor_tagihan'] ?? '');

        if ($number === '') {
            throw ValidationException::withMessages(['nomor_tagihan' => 'Nomor tagihan wajib diisi.']);
        }

        $invoice = Invoice::query()
            ->with(['tenancy.tenant', 'installments.payments', 'payments'])
            ->where('invoice_number', $number)
            ->first();

        if (! $invoice) {
            throw ValidationException::withMessages(['nomor_tagihan' => "Tagihan \"{$number}\" tidak ditemukan."]);
        }

        if ($invoice->property_id !== $property->id) {
            throw ValidationException::withMessages(['nomor_tagihan' => "Tagihan \"{$number}\" bukan milik properti {$property->name}."]);
        }

        if ($invoice->status === Invoice::STATUS_CANCELLED) {
            throw ValidationException::withMessages(['nomor_tagihan' => "Tagihan \"{$number}\" sudah dibatalkan."]);
        }

        if ($invoice->status === Invoice::STATUS_PAID) {
            throw ValidationException::withMessages(['nomor_tagihan' => "Tagihan \"{$number}\" sudah lunas."]);
        }

        if ($invoice->payments->contains('status', Payment::STATUS_PENDING)) {
            throw ValidationException::withMessages(['nomor_tagihan' => "Tagihan \"{$number}\" masih memiliki pembayaran pending; selesaikan verifikasi/tolak terlebih dahulu."]);
        }

        $rawDate = trim($data['tanggal_bayar'] ?? '');
        $datePart = preg_replace('/\s+\d{1,2}:\d{2}.*$/', '', $rawDate) ?? $rawDate;
        $paidAt = $datePart !== '' ? $this->parseDate($datePart) : null;

        if (! $paidAt) {
            throw ValidationException::withMessages(['tanggal_bayar' => 'Tanggal bayar tidak valid (gunakan YYYY-MM-DD atau DD/MM/YYYY).']);
        }

        if (preg_match('/(\d{1,2}):(\d{2})/', $rawDate, $time)) {
            $hour = (int) $time[1];
            $minute = (int) $time[2];

            if ($hour > 23 || $minute > 59) {
                throw ValidationException::withMessages(['tanggal_bayar' => 'Jam pada tanggal bayar tidak valid.']);
            }

            $paidAt->setTime($hour, $minute);
        }

        $amount = $this->parseMoney($data['nominal'] ?? null);

        if ($amount === null || $amount <= 0) {
            throw ValidationException::withMessages(['nominal' => 'Nominal pembayaran wajib berupa angka lebih dari 0.']);
        }

        $method = $this->parsePaymentMethod($data['metode'] ?? '');
        $status = $this->parsePaymentStatus($data['status'] ?? '');
        $installment = null;

        if ($invoice->installments->isNotEmpty()) {
            $installmentNo = $this->parseInt($data['cicilan_ke'] ?? null);

            if ($installmentNo !== null) {
                $installment = $invoice->installments->firstWhere('installment_no', $installmentNo);

                if (! $installment) {
                    throw ValidationException::withMessages(['cicilan_ke' => "Cicilan ke-{$installmentNo} tidak ditemukan pada tagihan {$number}."]);
                }
            } else {
                $installment = $invoice->installments->first(fn ($item): bool => $item->remainingAmount() > 0);
            }

            if (! $installment) {
                throw ValidationException::withMessages(['nomor_tagihan' => "Semua cicilan pada tagihan \"{$number}\" sudah lunas."]);
            }

            if ($installment->remainingAmount() <= 0) {
                throw ValidationException::withMessages(['cicilan_ke' => "Cicilan ke-{$installment->installment_no} sudah lunas."]);
            }

            if ($installment->hasPendingPayment()) {
                throw ValidationException::withMessages(['cicilan_ke' => "Cicilan ke-{$installment->installment_no} masih memiliki pembayaran pending."]);
            }

            $remaining = $installment->remainingAmount();
            $label = "cicilan ke-{$installment->installment_no}";
        } else {
            $remaining = $invoice->remainingAmount();
            $label = 'tagihan';
        }

        if ($amount > $remaining + 0.005) {
            throw ValidationException::withMessages(['nominal' => 'Nominal melebihi sisa '.$label.' (Rp '.number_format($remaining, 0, ',', '.').').']);
        }

        $notes = trim($data['catatan'] ?? '');
        $reference = trim($data['referensi'] ?? '');

        if ($reference !== '') {
            $notes = trim($notes.' Ref: '.$reference);
        }

        $notes = $notes !== '' ? 'Impor riwayat: '.$notes : 'Impor riwayat pembayaran.';

        Payment::create([
            'property_id' => $invoice->property_id,
            'invoice_id' => $invoice->id,
            'installment_id' => $installment?->id,
            'amount' => $amount,
            'method' => $method,
            'status' => $status,
            'paid_at' => $paidAt,
            'verified_by' => $status === Payment::STATUS_VERIFIED ? $actor->id : null,
            'verified_at' => $status === Payment::STATUS_VERIFIED ? now() : null,
            'notes' => $notes,
            'recorded_by' => $actor->id,
        ]);

        $invoice->recalculateStatus();
    }

    private function parsePaymentMethod(string $value): string
    {
        $value = mb_strtolower(trim($value));

        if ($value === '' || in_array($value, ['transfer', 'transfer bank', 'bank', 'trf'], true)) {
            return Payment::METHOD_TRANSFER;
        }

        if ($value === 'qris') {
            return Payment::METHOD_QRIS;
        }

        if (in_array($value, ['tunai', 'cash', 'kas'], true)) {
            return Payment::METHOD_CASH;
        }

        throw ValidationException::withMessages(['metode' => "Metode pembayaran \"{$value}\" tidak dikenal. Gunakan transfer, qris, atau tunai."]);
    }

    private function parsePaymentStatus(string $value): string
    {
        $value = mb_strtolower(trim($value));

        if ($value === '' || in_array($value, ['verified', 'terverifikasi', 'lunas', 'selesai'], true)) {
            return Payment::STATUS_VERIFIED;
        }

        if (in_array($value, ['pending', 'menunggu'], true)) {
            return Payment::STATUS_PENDING;
        }

        throw ValidationException::withMessages(['status' => "Status pembayaran \"{$value}\" tidak dikenal. Gunakan verified atau pending."]);
    }

    private function parseRentalType(string $value): string
    {
        $value = mb_strtolower(trim($value));

        if ($value === '' || in_array($value, ['per_kamar', 'per kamar', 'kamar', 'room', 'perkamar'], true)) {
            return 'per_kamar';
        }

        if (in_array($value, ['unit_utuh', 'unit utuh', 'rumah', 'whole_unit', 'whole unit', 'unit'], true)) {
            return 'unit_utuh';
        }

        throw ValidationException::withMessages(['tipe_sewa' => "Tipe sewa \"{$value}\" tidak dikenal. Gunakan per_kamar atau unit_utuh."]);
    }

    private function parseCycle(string $value): string
    {
        $value = mb_strtolower(trim($value));

        if ($value === '' || in_array($value, ['bulanan', 'bulan', 'monthly', 'month'], true)) {
            return 'monthly';
        }

        if (in_array($value, ['tahunan', 'tahun', 'yearly', 'year'], true)) {
            return 'yearly';
        }

        throw ValidationException::withMessages(['siklus' => "Siklus \"{$value}\" tidak dikenal. Gunakan bulanan atau tahunan."]);
    }

    private function parseUnitStatus(string $value): string
    {
        $value = mb_strtolower(trim($value));

        if ($value === '' || in_array($value, ['active', 'aktif'], true)) {
            return Unit::STATUS_ACTIVE;
        }

        if (in_array($value, ['maintenance', 'perbaikan'], true)) {
            return Unit::STATUS_MAINTENANCE;
        }

        if (in_array($value, ['inactive', 'nonaktif', 'tidak_aktif'], true)) {
            return Unit::STATUS_INACTIVE;
        }

        throw ValidationException::withMessages(['status' => "Status unit \"{$value}\" tidak dikenal. Gunakan active, maintenance, atau inactive."]);
    }

    private function parseTenancyStatus(string $value): string
    {
        $value = mb_strtolower(trim($value));

        if ($value === '' || in_array($value, ['active', 'aktif'], true)) {
            return Tenancy::STATUS_ACTIVE;
        }

        if (in_array($value, ['ended', 'berakhir', 'selesai'], true)) {
            return Tenancy::STATUS_ENDED;
        }

        throw ValidationException::withMessages(['status' => "Status kontrak \"{$value}\" tidak dikenal. Gunakan active atau ended."]);
    }

    private function parseMoney(?string $value): ?float
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $negative = str_starts_with($value, '-');
        $value = preg_replace('/[^0-9,.\-]/', '', $value) ?? '';

        if ($value === '' || $value === '-') {
            return null;
        }

        if (str_contains($value, ',') && str_contains($value, '.')) {
            if (strrpos($value, ',') > strrpos($value, '.')) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif (str_contains($value, ',')) {
            $value = preg_match('/^-?\d{1,3}(,\d{3})+$/', $value)
                ? str_replace(',', '', $value)
                : str_replace(',', '.', $value);
        } elseif (str_contains($value, '.')) {
            if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $value)) {
                $value = str_replace('.', '', $value);
            }
        }

        if (! is_numeric($value)) {
            return null;
        }

        return $negative ? -abs((float) $value) : (float) $value;
    }

    private function parseInt(?string $value): ?int
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (! preg_match('/^-?\d+$/', $value)) {
            $number = $this->parseMoney($value);

            return $number === null ? null : (int) round($number);
        }

        return (int) $value;
    }

    private function parseDate(string $value): ?Carbon
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value > 20000 && (float) $value < 80000) {
            return Carbon::create(1899, 12, 30, 0, 0, 0)->addDays((int) $value)->startOfDay();
        }

        foreach (['Y-m-d', 'Y-n-j', 'd/m/Y', 'd-m-Y', 'd/m/y', 'Y/m/d', 'd.m.Y'] as $format) {
            $date = \DateTime::createFromFormat('!'.$format, $value);
            $errors = \DateTime::getLastErrors();

            if ($date instanceof \DateTime && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) && $date->format($format) === $value) {
                return Carbon::instance($date)->startOfDay();
            }
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    private function nullableString(string $value, int $max, string $field): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (mb_strlen($value) > $max) {
            throw ValidationException::withMessages([$field => "Kolom {$field} maksimal {$max} karakter."]);
        }

        return $value;
    }

    private function assertType(string $type): void
    {
        if (! in_array($type, self::TYPES, true)) {
            throw ValidationException::withMessages(['type' => 'Jenis data impor tidak dikenal.']);
        }
    }
}
