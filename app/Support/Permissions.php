<?php

namespace App\Support;

final class Permissions
{
    public const PROPERTIES_UPDATE = 'properties.update';

    public const UNITS_MANAGE = 'units.manage';

    public const TENANTS_MANAGE = 'tenants.manage';

    public const TENANCIES_MANAGE = 'tenancies.manage';

    public const BOOKINGS_VIEW = 'bookings.view';

    public const BOOKINGS_MANAGE = 'bookings.manage';

    public const BOOKINGS_VERIFY = 'bookings.verify';

    public const INQUIRIES_MANAGE = 'inquiries.manage';

    public const MAINTENANCE_MANAGE = 'maintenance.manage';

    public const INVOICES_MANAGE = 'invoices.manage';

    public const PAYMENTS_VERIFY = 'payments.verify';

    public const PAYMENTS_RECORD = 'payments.record';

    public const EXPENSES_MANAGE = 'expenses.manage';

    public const REPORTS_VIEW = 'reports.view';

    public const REPORTS_FINANCE = 'reports.finance';

    /** @var list<string> */
    public const ALL = [
        self::PROPERTIES_UPDATE,
        self::UNITS_MANAGE,
        self::TENANTS_MANAGE,
        self::TENANCIES_MANAGE,
        self::BOOKINGS_VIEW,
        self::BOOKINGS_MANAGE,
        self::BOOKINGS_VERIFY,
        self::INQUIRIES_MANAGE,
        self::MAINTENANCE_MANAGE,
        self::INVOICES_MANAGE,
        self::PAYMENTS_VERIFY,
        self::PAYMENTS_RECORD,
        self::EXPENSES_MANAGE,
        self::REPORTS_VIEW,
        self::REPORTS_FINANCE,
    ];

    /** @var array<string, array{label: string, description: string, permissions: list<string>}> */
    public const PRESETS = [
        'property_admin' => [
            'label' => 'Admin Properti',
            'description' => 'Mengelola seluruh operasional dan keuangan pada properti yang ditugaskan.',
            'permissions' => self::ALL,
        ],
        'operations' => [
            'label' => 'Operasional',
            'description' => 'Unit, penghuni, kontrak, booking, prospek, dan laporan dasar. Tidak memverifikasi pembayaran.',
            'permissions' => [
                self::PROPERTIES_UPDATE,
                self::UNITS_MANAGE,
                self::TENANTS_MANAGE,
                self::TENANCIES_MANAGE,
                self::BOOKINGS_VIEW,
                self::BOOKINGS_MANAGE,
                self::INQUIRIES_MANAGE,
                self::MAINTENANCE_MANAGE,
                self::REPORTS_VIEW,
            ],
        ],
        'finance' => [
            'label' => 'Keuangan',
            'description' => 'Tagihan, verifikasi pembayaran sewa/DP, pencatatan pembayaran, pengeluaran, dan laporan keuangan.',
            'permissions' => [
                self::BOOKINGS_VIEW,
                self::BOOKINGS_VERIFY,
                self::INVOICES_MANAGE,
                self::PAYMENTS_VERIFY,
                self::PAYMENTS_RECORD,
                self::EXPENSES_MANAGE,
                self::REPORTS_VIEW,
                self::REPORTS_FINANCE,
            ],
        ],
    ];

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::PROPERTIES_UPDATE => 'Ubah data properti',
            self::UNITS_MANAGE => 'Kelola kamar/unit',
            self::TENANTS_MANAGE => 'Kelola penghuni',
            self::TENANCIES_MANAGE => 'Kelola kontrak sewa',
            self::BOOKINGS_VIEW => 'Lihat booking',
            self::BOOKINGS_MANAGE => 'Kelola booking & check-in',
            self::BOOKINGS_VERIFY => 'Verifikasi DP booking',
            self::INQUIRIES_MANAGE => 'Kelola prospek',
            self::MAINTENANCE_MANAGE => 'Kelola laporan kerusakan',
            self::INVOICES_MANAGE => 'Kelola tagihan',
            self::PAYMENTS_VERIFY => 'Verifikasi pembayaran',
            self::PAYMENTS_RECORD => 'Catat pembayaran manual',
            self::EXPENSES_MANAGE => 'Kelola pengeluaran',
            self::REPORTS_VIEW => 'Lihat laporan dasar',
            self::REPORTS_FINANCE => 'Lihat laporan keuangan & laba-rugi',
        ];
    }

    /** @return list<string> */
    public static function forPreset(string $preset): array
    {
        return self::PRESETS[$preset]['permissions'] ?? [];
    }

    /** @return array<string, string> */
    public static function presetLabels(): array
    {
        return collect(self::PRESETS)->map(fn (array $preset): string => $preset['label'])->all();
    }
}
