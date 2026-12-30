<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\AccessService;
use App\Services\ReceiptService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaymentReceiptController extends Controller
{
    public function __construct(
        private AccessService $access,
        private ReceiptService $receipts,
    ) {}

    public function manager(Request $request, Payment $payment): Response
    {
        $this->access->authorize($request->user(), $payment->property_id);

        abort_unless(
            $payment->status === Payment::STATUS_VERIFIED,
            404,
            'Kuitansi hanya tersedia untuk pembayaran yang sudah terverifikasi.',
        );

        return $this->receipts->pdf($payment);
    }

    public function portal(Request $request, Payment $payment): Response
    {
        $tenant = $request->user()->tenant;

        abort_if($tenant === null, 403, 'Akun Anda belum tertaut ke data penghuni.');

        $payment->loadMissing('invoice.tenancy');

        abort_unless(
            $payment->invoice !== null
                && $payment->invoice->tenancy !== null
                && $payment->invoice->tenancy->tenant_id === $tenant->id,
            404,
        );

        abort_unless(
            $payment->status === Payment::STATUS_VERIFIED,
            404,
            'Kuitansi hanya tersedia untuk pembayaran yang sudah terverifikasi.',
        );

        return $this->receipts->pdf($payment);
    }
}
