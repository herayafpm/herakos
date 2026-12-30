<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $receiptNumber }}</title>
    <style>
        @page { margin: 34px 38px 38px 38px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #1e293b; line-height: 1.5; margin: 0; }
        .top { border-bottom: 2px solid #059669; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 18px; font-weight: bold; color: #047857; }
        .brand small { font-weight: normal; font-size: 9px; color: #64748b; margin-left: 6px; }
        .title-row { margin-top: 14px; }
        .title { font-size: 15px; font-weight: bold; color: #0f172a; letter-spacing: 0.5px; }
        .receipt-no { float: right; font-size: 9.5px; color: #475569; padding-top: 4px; }
        .clear { clear: both; }
        .amount-box { border: 1px solid #a7f3d0; background: #ecfdf5; border-radius: 8px; padding: 14px 16px; margin: 12px 0 16px; }
        .amount-label { font-size: 8.5px; color: #047857; text-transform: uppercase; letter-spacing: 0.6px; }
        .amount { font-size: 22px; font-weight: bold; color: #065f46; margin-top: 2px; }
        .words { font-size: 9px; color: #115e59; font-style: italic; margin-top: 3px; }
        table.detail { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.detail td { padding: 7px 0; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        table.detail td.label { width: 34%; color: #64748b; }
        table.detail td.value { font-weight: bold; color: #0f172a; }
        .note { margin-top: 14px; font-size: 9px; color: #475569; background: #f8fafc; border: 1px solid #e2e8f0; padding: 9px 11px; border-radius: 6px; }
        .signature { margin-top: 40px; width: 100%; }
        .signature td { width: 50%; vertical-align: top; text-align: center; font-size: 9px; color: #475569; }
        .signature .space { height: 54px; }
        .signature .name { font-weight: bold; color: #0f172a; border-top: 1px solid #94a3b8; display: inline-block; padding: 4px 18px 0; }
        .verified { display: inline-block; margin-top: 8px; border: 1px solid #6ee7b7; color: #047857; background: #ecfdf5; border-radius: 10px; padding: 3px 10px; font-size: 8.5px; font-weight: bold; }
        .footer { margin-top: 26px; padding-top: 8px; border-top: 1px solid #e2e8f0; font-size: 8px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
    @php
        $invoice = $payment->invoice;
        $tenancy = $invoice?->tenancy;
        $booking = $payment->booking;
        $payer = $tenancy?->tenant?->name ?? $booking?->guest_name ?? '-';
        $propertyName = $payment->property?->name ?? '-';
        $unitName = $booking?->unit?->name ?? $tenancy?->unit?->name;
        $isBooking = $payment->booking_id !== null || $booking !== null;
        $purpose = $isBooking
            ? 'Pembayaran DP Booking'.($booking?->booking_code ? ' '.$booking->booking_code : '')
            : 'Pembayaran Tagihan'.($invoice?->invoice_number ? ' '.$invoice->invoice_number : '');
        $period = $invoice && $invoice->period_start && $invoice->period_end
            ? $invoice->period_start->format('d/m/Y').' – '.$invoice->period_end->format('d/m/Y')
            : ($booking?->start_date && $booking?->end_date
                ? $booking->start_date->format('d/m/Y').' – '.$booking->end_date->format('d/m/Y')
                : null);
        $methodLabel = $payment->methodLabel();
        $verifiedBy = $payment->verifier?->name ?? $payment->recorder?->name;
        $verifiedAt = $payment->verified_at ?? $payment->paid_at;
        $paidAt = $payment->paid_at ?? $payment->created_at;
        $siteName = site_setting('site_name', config('app.name', 'Herakos'));
    @endphp

    <div class="top">
        <div class="brand">{{ $siteName }} <small>Kuitansi Pembayaran Resmi</small></div>
        <div class="title-row">
            <span class="receipt-no">No. Kuitansi: <strong>{{ $receiptNumber }}</strong></span>
            <div class="title">KUITANSI PEMBAYARAN</div>
            <div class="clear"></div>
        </div>
    </div>

    <div class="amount-box">
        <div class="amount-label">Telah diterima pembayaran sebesar</div>
        <div class="amount">{{ rupiah($payment->amount) }}</div>
        <div class="words">Terbilang: {{ terbilang($payment->amount) }}</div>
    </div>

    <table class="detail">
        <tr>
            <td class="label">Diterima dari</td>
            <td class="value">{{ $payer }}</td>
        </tr>
        <tr>
            <td class="label">Untuk pembayaran</td>
            <td class="value">{{ $purpose }}</td>
        </tr>
        <tr>
            <td class="label">Properti / Unit</td>
            <td class="value">{{ $propertyName }}{{ $unitName ? ' · '.$unitName : '' }}</td>
        </tr>
        @if ($period)
            <tr>
                <td class="label">Periode</td>
                <td class="value">{{ $period }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">Metode pembayaran</td>
            <td class="value">{{ $methodLabel }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal pembayaran</td>
            <td class="value">{{ $paidAt?->format('d/m/Y H:i') ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Diverifikasi oleh</td>
            <td class="value">
                {{ $verifiedBy ?? 'Pengelola' }}{{ $verifiedAt ? ' · '.$verifiedAt->format('d/m/Y H:i') : '' }}
                <div><span class="verified">TERVERIFIKASI</span></div>
            </td>
        </tr>
        @if ($payment->notes)
            <tr>
                <td class="label">Catatan</td>
                <td class="value" style="font-weight: normal;">{{ $payment->notes }}</td>
            </tr>
        @endif
    </table>

    <div class="note">
        Kuitansi ini diterbitkan secara elektronik oleh {{ $siteName }} dan sah tanpa tanda tangan basah. Pembayaran telah diverifikasi
        secara manual oleh pengelola. Simpan kuitansi ini sebagai bukti pembayaran yang sah.
    </div>

    <table class="signature">
        <tr>
            <td>
                Penghuni / Pembayar
                <div class="space"></div>
                <span class="name">{{ $payer }}</span>
            </td>
            <td>
                Pengelola
                <div class="space"></div>
                <span class="name">{{ $verifiedBy ?? $siteName }}</span>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dicetak otomatis pada {{ $generatedAt }} · {{ $siteName }} · Semua nominal dalam Rupiah (IDR)
    </div>
</body>
</html>
