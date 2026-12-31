<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tagihan {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 32px 36px 36px 36px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; color: #1e293b; line-height: 1.5; margin: 0; }
        .top { border-bottom: 2px solid #059669; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 18px; font-weight: bold; color: #047857; }
        .brand small { font-weight: normal; font-size: 8.5px; color: #64748b; margin-left: 6px; }
        .title-row { margin-top: 12px; }
        .title { font-size: 16px; font-weight: bold; color: #0f172a; letter-spacing: 0.5px; }
        .doc-no { float: right; font-size: 9px; color: #475569; padding-top: 4px; text-align: right; }
        .clear { clear: both; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta td { vertical-align: top; padding: 2px 0; font-size: 9px; }
        .meta td.right { text-align: right; }
        .label { color: #64748b; }
        .value { font-weight: bold; color: #0f172a; }
        .badge { display: inline-block; border: 1px solid #a7f3d0; color: #047857; background: #ecfdf5; border-radius: 10px; padding: 2px 9px; font-size: 8px; font-weight: bold; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.items th { background: #f1f5f9; color: #334155; text-align: left; padding: 7px 8px; font-size: 8.5px; text-transform: uppercase; letter-spacing: 0.4px; border-bottom: 1px solid #cbd5e1; }
        table.items td { padding: 7px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        table.items td.amount, table.items th.amount { text-align: right; white-space: nowrap; }
        table.summary { width: 46%; margin-left: 54%; border-collapse: collapse; margin-top: 10px; }
        table.summary td { padding: 5px 8px; font-size: 9.5px; }
        table.summary td.amount { text-align: right; font-weight: bold; white-space: nowrap; }
        table.summary tr.total td { background: #0f172a; color: #ffffff; font-weight: bold; }
        table.summary tr.remaining td { background: #ecfdf5; color: #065f46; font-weight: bold; }
        .section-title { font-size: 10px; font-weight: bold; color: #0f172a; margin: 16px 0 5px; }
        table.installments { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.installments th { background: #f8fafc; color: #475569; text-align: left; padding: 5px 7px; font-size: 8px; border-bottom: 1px solid #cbd5e1; }
        table.installments td { padding: 5px 7px; font-size: 8.5px; border-bottom: 1px solid #e2e8f0; }
        table.installments td.amount, table.installments th.amount { text-align: right; }
        .box { border: 1px solid #e2e8f0; background: #f8fafc; border-radius: 6px; padding: 9px 11px; margin-top: 12px; font-size: 8.8px; color: #475569; }
        .box strong { color: #0f172a; }
        .bank { margin-top: 4px; }
        .footer { margin-top: 22px; padding-top: 8px; border-top: 1px solid #e2e8f0; font-size: 8px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
    @php
        $tenant = $invoice->tenancy?->tenant;
        $unit = $invoice->tenancy?->unit;
        $property = $invoice->property;
        $statusLabel = $invoice->isOverdue() && $invoice->remainingAmount() > 0 ? 'Terlambat' : $invoice->statusLabel();
        $baseAmount = $invoice->baseAmount();
        $lateFee = (float) $invoice->late_fee_amount;
        $isPlan = $invoice->installments->isNotEmpty();
    @endphp

    <div class="top">
        <div class="brand">{{ $siteName }} <small>Tagihan Sewa Resmi</small></div>
        <div class="title-row">
            <span class="doc-no">No. Tagihan: <strong>{{ $invoice->invoice_number }}</strong><br>Diterbitkan: {{ $invoice->created_at?->format('d/m/Y') ?? '-' }}</span>
            <div class="title">TAGIHAN SEWA</div>
            <div class="clear"></div>
        </div>
    </div>

    <table class="meta">
        <tr>
            <td width="55%">
                <div class="label">Ditagihkan kepada</div>
                <div class="value">{{ $tenant?->name ?? '-' }}</div>
                <div>{{ $tenant?->phone ?? '-' }}{{ $tenant?->email ? ' &middot; '.$tenant->email : '' }}</div>
                @if ($tenant?->id_number)
                    <div>No. Identitas: {{ $tenant->id_number }}</div>
                @endif
            </td>
            <td width="45%" class="right">
                <div class="label">Status pembayaran</div>
                <div><span class="badge">{{ strtoupper($statusLabel) }}</span></div>
                <div style="margin-top:5px;"><span class="label">Jatuh tempo:</span> <span class="value">{{ $invoice->due_date->format('d/m/Y') }}</span></div>
                <div><span class="label">Properti / Unit:</span> <span class="value">{{ $property?->name ?? '-' }}{{ $unit ? ' / '.$unit->name : '' }}</span></div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th width="46%">Deskripsi</th>
                <th width="22%">Periode</th>
                <th width="14%">Jatuh tempo</th>
                <th width="18%" class="amount">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>Biaya sewa {{ $unit?->name ?? '' }}</strong><br>
                    <span class="label">{{ $property?->name ?? '-' }} &middot; siklus {{ $invoice->tenancy?->cycleLabel() ?? '-' }}</span>
                </td>
                <td>{{ $invoice->period_start->format('d/m/Y') }} &ndash; {{ $invoice->period_end->format('d/m/Y') }}</td>
                <td>{{ $invoice->due_date->format('d/m/Y') }}</td>
                <td class="amount">{{ rupiah($baseAmount) }}</td>
            </tr>
            @if ($lateFee > 0)
                <tr>
                    <td>
                        <strong>Denda keterlambatan</strong><br>
                        <span class="label">Diterapkan {{ $invoice->late_fee_applied_at?->format('d/m/Y') ?? '-' }}</span>
                    </td>
                    <td>&ndash;</td>
                    <td>&ndash;</td>
                    <td class="amount">{{ rupiah($lateFee) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td>Total tagihan</td>
            <td class="amount">{{ rupiah($invoice->amount) }}</td>
        </tr>
        <tr>
            <td>Sudah dibayar</td>
            <td class="amount">{{ rupiah($invoice->paidAmount()) }}</td>
        </tr>
        <tr class="{{ $invoice->remainingAmount() > 0 ? 'remaining' : '' }}">
            <td>Sisa pembayaran</td>
            <td class="amount">{{ rupiah($invoice->remainingAmount()) }}</td>
        </tr>
    </table>
    <div class="clear"></div>

    @if ($isPlan)
        <div class="section-title">Rencana Cicilan</div>
        <table class="installments">
            <thead>
                <tr>
                    <th width="16%">Cicilan</th>
                    <th width="22%">Jatuh tempo</th>
                    <th width="20%" class="amount">Nominal</th>
                    <th width="20%" class="amount">Dibayar</th>
                    <th width="22%" class="amount">Sisa</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->installments as $installment)
                    <tr>
                        <td>Cicilan ke-{{ $installment->installment_no }}</td>
                        <td>{{ $installment->due_date->format('d/m/Y') }}</td>
                        <td class="amount">{{ rupiah($installment->amount) }}</td>
                        <td class="amount">{{ rupiah($installment->paidAmount()) }}</td>
                        <td class="amount">{{ rupiah($installment->remainingAmount()) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($invoice->notes)
        <div class="box"><strong>Catatan:</strong> {{ $invoice->notes }}</div>
    @endif

    <div class="box">
        <strong>Cara pembayaran</strong><br>
        Pembayaran dapat dilakukan melalui QRIS dinamis atau transfer bank di portal penghuni. Cantumkan nomor tagihan
        <strong>{{ $invoice->invoice_number }}</strong> pada berita transfer.
        @if ($bankAccounts->isNotEmpty())
            <div class="bank">
                @foreach ($bankAccounts as $account)
                    <div><strong>{{ $account->bank_name }}</strong> {{ $account->account_number }} a.n. {{ $account->account_holder }}</div>
                @endforeach
            </div>
        @endif
        <div style="margin-top:5px;">Pembayaran sah setelah diverifikasi oleh pengelola. Simpan kuitansi pembayaran sebagai bukti yang sah.</div>
    </div>

    <div class="footer">
        {{ $siteName }}@if ($siteAddress) &middot; {{ $siteAddress }}@endif @if ($siteWhatsapp) &middot; WhatsApp {{ $siteWhatsapp }}@endif<br>
        Dokumen dicetak otomatis oleh sistem pada {{ $generatedAt }}.
    </div>
</body>
</html>
