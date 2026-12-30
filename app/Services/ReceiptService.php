<?php

namespace App\Services;

use App\Models\Payment;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class ReceiptService
{
    public function receiptNumber(Payment $payment): string
    {
        $date = $payment->verified_at ?? $payment->paid_at ?? $payment->created_at ?? now();

        return 'KW-'.$date->format('Ymd').'-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT);
    }

    public function pdf(Payment $payment): Response
    {
        $payment->loadMissing([
            'property',
            'invoice.tenancy.tenant',
            'invoice.tenancy.unit',
            'booking.unit',
            'verifier',
            'recorder',
        ]);

        $receiptNumber = $this->receiptNumber($payment);

        $html = view('receipts.pdf', [
            'payment' => $payment,
            'receiptNumber' => $receiptNumber,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="kuitansi-'.$receiptNumber.'.pdf"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
