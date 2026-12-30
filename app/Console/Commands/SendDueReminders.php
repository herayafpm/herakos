<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;

class SendDueReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Kirim pengingat tagihan jatuh tempo (H-3, H, dan lewat jatuh tempo)';

    public function handle(): int
    {
        $sent = 0;
        $today = today();

        $invoices = Invoice::query()
            ->with(['tenancy.tenant', 'tenancy.unit', 'property', 'payments'])
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
            ->whereDate('due_date', '<=', $today->copy()->addDays(3)->toDateString())
            ->get();

        foreach ($invoices as $invoice) {
            if ($invoice->hasPendingPayment()) {
                continue;
            }

            $email = $invoice->tenancy?->tenant?->email;

            if (! $email) {
                continue;
            }

            $daysUntilDue = (int) $today->diffInDays($invoice->due_date, false);
            $remaining = $invoice->remainingAmount();
            $remainingText = 'Rp '.number_format($remaining, 0, ',', '.');
            $unit = $invoice->tenancy?->unit?->name;
            $property = $invoice->property?->name;

            $stage = null;
            $update = [];

            if ($daysUntilDue < 0) {
                $last = $invoice->reminder_overdue_at;

                if ($last === null || $last->lt(now()->subDays(7))) {
                    $stage = 'overdue';
                    $update = ['reminder_overdue_at' => now()];
                }
            } elseif ($daysUntilDue === 0) {
                if ($invoice->reminder_due_at === null) {
                    $stage = 'due';
                    $update = ['reminder_due_at' => now()];
                }
            } elseif ($daysUntilDue <= 3) {
                if ($invoice->reminder_h3_at === null) {
                    $stage = 'h3';
                    $update = ['reminder_h3_at' => now()];
                }
            }

            if ($stage === null) {
                continue;
            }

            $subject = match ($stage) {
                'overdue' => "Tagihan {$invoice->invoice_number} telah lewat jatuh tempo",
                'due' => "Tagihan {$invoice->invoice_number} jatuh tempo hari ini",
                default => "Pengingat: tagihan {$invoice->invoice_number} jatuh tempo dalam {$daysUntilDue} hari",
            };

            $openLine = match ($stage) {
                'overdue' => 'Tagihan Anda telah melewati jatuh tempo '.$invoice->due_date->format('d/m/Y').' (terlambat '.abs($daysUntilDue).' hari).',
                'due' => 'Tagihan Anda jatuh tempo hari ini, '.$invoice->due_date->format('d/m/Y').'.',
                default => 'Tagihan Anda akan jatuh tempo pada '.$invoice->due_date->format('d/m/Y').'.',
            };

            notify_email(
                $email,
                $subject,
                [
                    "Tagihan {$invoice->invoice_number} untuk {$unit} di {$property}.",
                    $openLine,
                    'Sisa yang perlu dibayar: '.$remainingText.'.',
                    'Pembayaran dapat dilakukan melalui QRIS atau transfer bank di portal penghuni, lalu unggah bukti pembayaran.',
                ],
                route('portal.invoices.show', $invoice),
                'Bayar tagihan',
                'invoice',
            );

            $invoice->forceFill($update)->saveQuietly();
            $sent++;
        }

        $this->info("{$sent} pengingat tagihan diproses.");

        return self::SUCCESS;
    }
}
