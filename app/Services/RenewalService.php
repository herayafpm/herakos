<?php

namespace App\Services;

use App\Models\Tenancy;
use App\Models\TenancyRenewal;
use App\Models\User;
use App\Support\Permissions;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RenewalService
{
    public function __construct(
        private BillingService $billing,
        private BookingService $bookings,
        private AccessService $access,
    ) {}

    public function request(Tenancy $tenancy, User $actor, int $durationCount, ?string $note = null): TenancyRenewal
    {
        $tenancy->loadMissing(['property', 'unit', 'tenant']);

        if ($tenancy->status !== Tenancy::STATUS_ACTIVE) {
            throw ValidationException::withMessages(['tenancy_id' => 'Kontrak ini sudah tidak aktif.']);
        }

        if ($tenancy->end_date === null) {
            throw ValidationException::withMessages(['tenancy_id' => 'Kontrak tanpa tanggal akhir tidak memerlukan perpanjangan.']);
        }

        if ($durationCount < 1 || $durationCount > 24) {
            throw ValidationException::withMessages(['duration_count' => 'Durasi perpanjangan harus antara 1 sampai 24 siklus.']);
        }

        $hasPending = TenancyRenewal::query()
            ->where('tenancy_id', $tenancy->id)
            ->where('status', TenancyRenewal::STATUS_PENDING)
            ->exists();

        if ($hasPending) {
            throw ValidationException::withMessages(['tenancy_id' => 'Masih ada pengajuan perpanjangan yang menunggu keputusan pengelola.']);
        }

        $start = $tenancy->end_date->copy()->addDay()->startOfDay();
        $end = $this->endAfter($tenancy, $start, $durationCount);
        $amount = (float) $tenancy->rent_amount * $durationCount;

        $this->bookings->assertUnitAvailable($tenancy->unit, $start, $end, ignoreTenancyId: $tenancy->id);

        $renewal = TenancyRenewal::create([
            'tenancy_id' => $tenancy->id,
            'requested_by' => $actor->id,
            'duration_count' => $durationCount,
            'proposed_start_date' => $start->toDateString(),
            'proposed_end_date' => $end->toDateString(),
            'proposed_amount' => $amount,
            'status' => TenancyRenewal::STATUS_PENDING,
            'note' => $note,
        ]);

        $this->access->logActivity(
            'renewal.requested',
            "Pengajuan perpanjangan kontrak #{$tenancy->id} selama {$durationCount} siklus.",
            $tenancy->property_id,
            $renewal,
            [
                'tenancy_id' => $tenancy->id,
                'duration_count' => $durationCount,
                'proposed_start_date' => $start->toDateString(),
                'proposed_end_date' => $end->toDateString(),
            ],
            $actor,
        );

        notify_staff(
            $tenancy->property_id,
            Permissions::TENANCIES_MANAGE,
            'Pengajuan perpanjangan sewa',
            [
                "{$tenancy->tenant?->name} mengajukan perpanjangan {$tenancy->unit?->name} selama {$durationCount} ".strtolower($tenancy->cycleLabel()).'.',
                'Periode baru: '.$start->format('d/m/Y').' – '.$end->format('d/m/Y').' · total '.rupiah($amount).'.',
                'Tinjau dan setujui/tolak di menu Kontrak.',
            ],
            '/manage/kontrak',
            'booking',
        );

        return $renewal;
    }

    public function approve(TenancyRenewal $renewal, User $reviewer, ?string $reviewNote = null): TenancyRenewal
    {
        return DB::transaction(function () use ($renewal, $reviewer, $reviewNote): TenancyRenewal {
            $renewal = TenancyRenewal::query()->lockForUpdate()->findOrFail($renewal->id);

            if ($renewal->status !== TenancyRenewal::STATUS_PENDING) {
                throw ValidationException::withMessages(['renewal' => 'Pengajuan ini sudah diproses sebelumnya.']);
            }

            $tenancy = Tenancy::query()->with(['property', 'unit', 'tenant'])->lockForUpdate()->findOrFail($renewal->tenancy_id);

            if ($tenancy->status !== Tenancy::STATUS_ACTIVE || $tenancy->end_date === null) {
                throw ValidationException::withMessages(['renewal' => 'Kontrak sudah tidak aktif atau tidak memiliki tanggal akhir.']);
            }

            $start = $tenancy->end_date->copy()->addDay()->startOfDay();
            $duration = (int) $renewal->duration_count;
            $end = $this->endAfter($tenancy, $start, $duration);

            // Cegah bentrok dengan booking/ kontrak lain yang mungkin dibuat setelah pengajuan.
            $this->bookings->assertUnitAvailable($tenancy->unit, $start, $end, ignoreTenancyId: $tenancy->id);

            $tenancy->update(['end_date' => $end->toDateString()]);

            $createdInvoices = [];
            $cursor = $start->copy();

            for ($index = 0; $index < $duration; $index++) {
                $createdInvoices[] = $this->billing->createInvoiceForPeriod($tenancy, $cursor);
                $cursor = $tenancy->nextPeriodStartFrom($cursor)->startOfDay();
            }

            $renewal->update([
                'status' => TenancyRenewal::STATUS_APPROVED,
                'proposed_start_date' => $start->toDateString(),
                'proposed_end_date' => $end->toDateString(),
                'proposed_amount' => (float) $tenancy->rent_amount * $duration,
                'review_note' => $reviewNote,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            $this->access->logActivity(
                'renewal.approved',
                "Perpanjangan kontrak #{$tenancy->id} disetujui sampai {$end->toDateString()}.",
                $tenancy->property_id,
                $renewal,
                [
                    'tenancy_id' => $tenancy->id,
                    'new_end_date' => $end->toDateString(),
                    'duration_count' => $duration,
                    'invoices_created' => count($createdInvoices),
                ],
                $reviewer,
            );

            if ($tenancy->tenant?->email) {
                notify_email(
                    $tenancy->tenant->email,
                    'Perpanjangan sewa disetujui',
                    [
                        "Perpanjangan kontrak {$tenancy->unit?->name} di {$tenancy->property?->name} telah disetujui.",
                        'Masa sewa diperpanjang hingga '.$end->format('d/m/Y').' ('.$duration.' '.strtolower($tenancy->cycleLabel()).').',
                        count($createdInvoices).' tagihan baru telah diterbitkan. Silakan cek portal penghuni untuk detail dan pembayaran.',
                    ],
                    route('portal.renewal.index'),
                    'Lihat perpanjangan',
                    'invoice',
                );
            }

            return $renewal->fresh(['tenancy.property', 'tenancy.unit', 'tenancy.tenant']);
        });
    }

    public function reject(TenancyRenewal $renewal, User $reviewer, ?string $reason = null): TenancyRenewal
    {
        return DB::transaction(function () use ($renewal, $reviewer, $reason): TenancyRenewal {
            $renewal = TenancyRenewal::query()->lockForUpdate()->findOrFail($renewal->id);

            if ($renewal->status !== TenancyRenewal::STATUS_PENDING) {
                throw ValidationException::withMessages(['renewal' => 'Pengajuan ini sudah diproses sebelumnya.']);
            }

            $tenancy = Tenancy::query()->with(['property', 'unit', 'tenant'])->findOrFail($renewal->tenancy_id);
            $reason = $reason !== null && trim($reason) !== '' ? trim($reason) : 'Ditolak oleh pengelola.';

            $renewal->update([
                'status' => TenancyRenewal::STATUS_REJECTED,
                'review_note' => $reason,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            $this->access->logActivity(
                'renewal.rejected',
                "Pengajuan perpanjangan kontrak #{$tenancy->id} ditolak.",
                $tenancy->property_id,
                $renewal,
                ['tenancy_id' => $tenancy->id, 'reason' => $reason],
                $reviewer,
            );

            if ($tenancy->tenant?->email) {
                notify_email(
                    $tenancy->tenant->email,
                    'Pengajuan perpanjangan sewa ditolak',
                    [
                        "Pengajuan perpanjangan kontrak {$tenancy->unit?->name} di {$tenancy->property?->name} belum dapat disetujui.",
                        'Alasan: '.$reason,
                        'Silakan hubungi pengelola atau ajukan perpanjangan baru.',
                    ],
                    route('portal.renewal.index'),
                    'Lihat perpanjangan',
                    'booking',
                );
            }

            return $renewal->fresh();
        });
    }

    private function endAfter(Tenancy $tenancy, CarbonInterface $start, int $durationCount): CarbonInterface
    {
        $cursor = $start->copy()->startOfDay();
        $end = $cursor->copy();

        for ($index = 0; $index < $durationCount; $index++) {
            $end = $tenancy->periodEndFrom($cursor)->copy()->startOfDay();
            $cursor = $tenancy->nextPeriodStartFrom($cursor)->startOfDay();
        }

        return $end;
    }
}
