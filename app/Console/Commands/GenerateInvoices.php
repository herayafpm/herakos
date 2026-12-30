<?php

namespace App\Console\Commands;

use App\Models\Tenancy;
use App\Services\BillingService;
use Illuminate\Console\Command;

class GenerateInvoices extends Command
{
    protected $signature = 'invoices:generate';

    protected $description = 'Buat tagihan otomatis untuk kontrak aktif (H-7 bulanan, H-30 tahunan)';

    public function handle(BillingService $billing): int
    {
        $created = 0;

        Tenancy::query()
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->orderBy('id')
            ->chunkById(100, function ($tenancies) use (&$created, $billing): void {
                foreach ($tenancies as $tenancy) {
                    $invoices = $billing->generateForTenancy($tenancy);

                    foreach ($invoices as $invoice) {
                        $created++;

                        $tenancy->loadMissing(['tenant', 'unit', 'property']);

                        if ($tenancy->tenant?->email) {
                            notify_email(
                                $tenancy->tenant->email,
                                "Tagihan baru {$invoice->invoice_number}",
                                [
                                    "Tagihan sewa {$tenancy->unit?->name} di {$tenancy->property?->name} telah diterbitkan.",
                                    'Periode: '.$invoice->period_start->format('d/m/Y').' – '.$invoice->period_end->format('d/m/Y').'.',
                                    'Jumlah: Rp '.number_format((float) $invoice->amount, 0, ',', '.').', jatuh tempo '.$invoice->due_date->format('d/m/Y').'.',
                                    'Silakan lakukan pembayaran melalui portal penghuni.',
                                ],
                                route('portal.invoices.show', $invoice),
                                'Lihat tagihan',
                                'invoice',
                            );
                        }
                    }
                }
            });

        $this->info("{$created} tagihan baru dibuat.");

        return self::SUCCESS;
    }
}
