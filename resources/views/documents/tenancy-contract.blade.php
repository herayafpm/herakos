<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Perjanjian Sewa {{ $tenancy->tenant?->name }}</title>
    <style>
        @page { margin: 36px 40px 40px 40px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; color: #1e293b; line-height: 1.55; margin: 0; }
        .top { border-bottom: 2px solid #059669; padding-bottom: 10px; margin-bottom: 14px; text-align: center; }
        .brand { font-size: 11px; font-weight: bold; color: #047857; letter-spacing: 1px; text-transform: uppercase; }
        .title { font-size: 15px; font-weight: bold; color: #0f172a; margin-top: 6px; letter-spacing: 0.4px; }
        .subtitle { font-size: 8.5px; color: #64748b; margin-top: 2px; }
        .doc-no { text-align: right; font-size: 8.5px; color: #475569; margin-bottom: 8px; }
        p { margin: 0 0 7px; text-align: justify; }
        .party-table { width: 100%; border-collapse: collapse; margin: 6px 0 10px; }
        .party-table td { vertical-align: top; padding: 3px 0; font-size: 9px; }
        .party-table td.no { width: 22px; font-weight: bold; }
        .party-table td.label { width: 90px; color: #64748b; }
        .party-table td.value { font-weight: bold; color: #0f172a; }
        .section { margin-top: 12px; }
        .section-title { background: #ecfdf5; color: #065f46; font-weight: bold; padding: 5px 8px; border-left: 3px solid #059669; font-size: 9.5px; margin-bottom: 6px; }
        .detail-table { width: 100%; border-collapse: collapse; margin: 2px 0 6px; }
        .detail-table td { padding: 4px 6px; border-bottom: 1px solid #e2e8f0; font-size: 9px; vertical-align: top; }
        .detail-table td.label { width: 34%; color: #64748b; }
        .detail-table td.value { font-weight: bold; color: #0f172a; }
        ol.clauses { margin: 0 0 6px 16px; padding: 0; }
        ol.clauses li { margin-bottom: 4px; padding-left: 2px; text-align: justify; }
        .note { border: 1px solid #e2e8f0; background: #f8fafc; border-radius: 6px; padding: 8px 10px; font-size: 8.6px; color: #475569; margin-top: 10px; }
        .signature { width: 100%; margin-top: 28px; border-collapse: collapse; }
        .signature td { width: 50%; vertical-align: top; text-align: center; font-size: 9px; color: #475569; padding: 0 16px; }
        .signature .role { font-weight: bold; color: #0f172a; margin-bottom: 4px; }
        .signature .space { height: 58px; }
        .signature .name { font-weight: bold; color: #0f172a; border-top: 1px solid #94a3b8; display: inline-block; padding: 4px 22px 0; }
        .footer { margin-top: 22px; padding-top: 8px; border-top: 1px solid #e2e8f0; font-size: 8px; color: #94a3b8; text-align: center; }
        .clear { clear: both; }
    </style>
</head>
<body>
    @php
        $property = $tenancy->property;
        $unit = $tenancy->unit;
        $tenant = $tenancy->tenant;
        $isYearly = $tenancy->billing_cycle === 'yearly';
    @endphp

    <div class="top">
        <div class="brand">{{ $siteName }}</div>
        <div class="title">SURAT PERJANJIAN SEWA MENYEWA</div>
        <div class="subtitle">{{ $property?->name ?? '-' }} &middot; {{ $unit?->name ?? '-' }}</div>
    </div>

    <div class="doc-no">No. Kontrak: <strong>KTR-{{ str_pad((string) $tenancy->id, 5, '0', STR_PAD_LEFT) }}</strong> &middot; Status: {{ $tenancy->statusLabel() }}</div>

    <p>Pada hari ini, <strong>{{ $today }}</strong>, yang bertanda tangan di bawah ini:</p>

    <table class="party-table">
        <tr>
            <td class="no">1.</td>
            <td class="label">Nama</td>
            <td class="value">{{ $managerName }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="label">Jabatan</td>
            <td>Pengelola {{ $siteName }}@if ($siteAddress) , beralamat di {{ $siteAddress }}@endif</td>
        </tr>
        <tr>
            <td></td>
            <td colspan="2">Selanjutnya disebut sebagai <strong>PIHAK PERTAMA</strong> (Pengelola).</td>
        </tr>
        <tr>
            <td class="no">2.</td>
            <td class="label">Nama</td>
            <td class="value">{{ $tenant?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="label">No. Identitas</td>
            <td>{{ $tenant?->id_number ?: '-' }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="label">Telepon / Email</td>
            <td>{{ $tenant?->phone ?: '-' }}{{ $tenant?->email ? ' / '.$tenant->email : '' }}</td>
        </tr>
        <tr>
            <td></td>
            <td class="label">Alamat</td>
            <td>{{ $tenant?->address ?: '-' }}</td>
        </tr>
        <tr>
            <td></td>
            <td colspan="2">Selanjutnya disebut sebagai <strong>PIHAK KEDUA</strong> (Penyewa).</td>
        </tr>
    </table>

    <p>Kedua belah pihak sepakat untuk mengikatkan diri dalam perjanjian sewa menyewa dengan syarat dan ketentuan sebagai berikut:</p>

    <div class="section">
        <div class="section-title">PASAL 1 &mdash; OBJEK SEWA</div>
        <table class="detail-table">
            <tr>
                <td class="label">Properti</td>
                <td class="value">{{ $property?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Alamat properti</td>
                <td class="value">{{ $property?->address ?? '-' }}{{ $property?->city ? ', '.$property->city : '' }}{{ $property?->province ? ', '.$property->province : '' }}</td>
            </tr>
            <tr>
                <td class="label">Unit yang disewa</td>
                <td class="value">{{ $unit?->name ?? '-' }} ({{ $unit?->rentalTypeLabel() ?? '-' }})</td>
            </tr>
            <tr>
                <td class="label">Luas / kapasitas</td>
                <td class="value">{{ $unit?->size_sqm ? $unit->size_sqm.' m&sup2;' : '-' }} &middot; {{ $unit?->capacity ?? '-' }} orang</td>
            </tr>
        </table>
        <p>Pihak Pertama menyerahkan objek sewa kepada Pihak Kedua, dan Pihak Kedua menyatakan telah memeriksa serta menerima objek sewa dalam keadaan baik.</p>
    </div>

    <div class="section">
        <div class="section-title">PASAL 2 &mdash; JANGKA WAKTU</div>
        <table class="detail-table">
            <tr>
                <td class="label">Tanggal mulai</td>
                <td class="value">{{ $tenancy->start_date->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td class="label">Tanggal berakhir</td>
                <td class="value">{{ $tenancy->end_date ? $tenancy->end_date->format('d/m/Y') : 'Tidak ditentukan (berlanjut sampai kontrak diakhiri)' }}</td>
            </tr>
        </table>
        <p>Jangka waktu sewa berlaku sejak tanggal mulai sampai dengan tanggal berakhir. Perpanjangan sewa dapat diajukan melalui portal penghuni atau kesepakatan tertulis para pihak.</p>
    </div>

    <div class="section">
        <div class="section-title">PASAL 3 &mdash; HARGA SEWA DAN TATA CARA PEMBAYARAN</div>
        <table class="detail-table">
            <tr>
                <td class="label">Biaya sewa</td>
                <td class="value">{{ rupiah($tenancy->rent_amount) }} per {{ $isYearly ? 'tahun' : 'bulan' }} ({{ $tenancy->cycleLabel() }})</td>
            </tr>
            <tr>
                <td class="label">Jatuh tempo</td>
                <td class="value">Tanggal {{ $tenancy->due_day }} setiap periode tagihan</td>
            </tr>
            <tr>
                <td class="label">Denda keterlambatan</td>
                <td class="value">{{ $lateFeeLabel }}</td>
            </tr>
            <tr>
                <td class="label">Deposit</td>
                <td class="value">{{ rupiah($tenancy->deposit_amount) }}</td>
            </tr>
        </table>
        <ol class="clauses">
            <li>Pihak Kedua wajib membayar biaya sewa selambat-lambatnya pada tanggal jatuh tempo sebagaimana tercantum pada tagihan.</li>
            <li>Pembayaran dilakukan melalui QRIS atau transfer bank resmi yang tercantum di portal penghuni. Pembayaran dianggap sah setelah diverifikasi oleh Pihak Pertama.</li>
            <li>Keterlambatan pembayaran dapat dikenai denda sesuai ketentuan properti yang berlaku dan ditambahkan ke tagihan berikutnya.</li>
            <li>Tagihan yang telah dibayar dapat diunduh kuitansinya sebagai bukti pembayaran yang sah.</li>
        </ol>
    </div>

    <div class="section">
        <div class="section-title">PASAL 4 &mdash; DEPOSIT</div>
        <ol class="clauses">
            <li>Deposit sebesar {{ rupiah($tenancy->deposit_amount) }} dibayarkan Pihak Kedua sebagai jaminan pelaksanaan kewajiban selama masa sewa.</li>
            <li>Deposit dikembalikan setelah kontrak berakhir (check-out) dikurangi potongan yang wajar untuk tunggakan, kerusakan di luar pemakaian normal, atau biaya pembersihan, dengan pemberitahuan tertulis kepada Pihak Kedua.</li>
            @if ($tenancy->deposit_settled_at)
                <li>Deposit telah diselesaikan pada {{ $tenancy->deposit_settled_at->format('d/m/Y') }}: potongan {{ rupiah($tenancy->deposit_deduction_amount) }}, dana dikembalikan {{ rupiah($tenancy->deposit_refund_amount) }}@if ($tenancy->deposit_note) ({{ $tenancy->deposit_note }})@endif.</li>
            @endif
        </ol>
    </div>

    <div class="section">
        <div class="section-title">PASAL 5 &mdash; HAK DAN KEWAJIBAN PARA PIHAK</div>
        <ol class="clauses">
            <li>Pihak Kedua wajib menggunakan objek sewa sesuai peruntukannya, menjaga kebersihan, ketertiban, dan keamanan lingkungan.</li>
            <li>Pihak Kedua dilarang memindah tangankan objek sewa kepada pihak lain tanpa persetujuan tertulis Pihak Pertama.</li>
            <li>Kerusakan fasilitas akibat kelalaian atau penggunaan yang tidak semestinya menjadi tanggung jawab Pihak Kedua.</li>
            <li>Pihak Kedua dapat melaporkan kerusakan fasilitas melalui portal penghuni untuk ditindaklanjuti oleh Pihak Pertama.</li>
            <li>Pihak Pertama berhak melakukan pemeriksaan objek sewa dengan pemberitahuan terlebih dahulu kepada Pihak Kedua.</li>
        </ol>
    </div>

    <div class="section">
        <div class="section-title">PASAL 6 &mdash; PENGAKHIRAN DAN PENYELESAIAN</div>
        <ol class="clauses">
            <li>Kontrak ini berakhir sesuai jangka waktu, atau dapat diakhiri lebih awal atas kesepakatan para pihak atau karena pelanggaran ketentuan dalam perjanjian ini.</li>
            <li>Pihak Kedua wajib mengosongkan objek sewa pada saat berakhirnya kontrak dan menyerahkan kembali kunci serta fasilitas dalam keadaan baik.</li>
            <li>Hal-hal yang belum diatur atau perselisihan yang timbul diselesaikan secara musyawarah mufakat dengan itikad baik.</li>
        </ol>
        <div class="note">
            Dokumen ini dibuat dan dicetak secara elektronik oleh sistem {{ $siteName }} pada {{ $generatedAt }} berdasarkan data kontrak #{{ $tenancy->id }}.
            Dokumen ini sah tanpa tanda tangan basah; para pihak dapat membubuhkan tanda tangan elektronik atau tanda tangan basah pada salinan cetak.
            @if ($tenancy->booking?->booking_code)
                Kode booking terkait: {{ $tenancy->booking->booking_code }}.
            @endif
        </div>
    </div>

    <table class="signature">
        <tr>
            <td>
                <div class="role">PIHAK PERTAMA (Pengelola)</div>
                <div>{{ $siteName }}</div>
                <div class="space"></div>
                <div class="name">{{ $managerName }}</div>
            </td>
            <td>
                <div class="role">PIHAK KEDUA (Penyewa)</div>
                <div>&nbsp;</div>
                <div class="space"></div>
                <div class="name">{{ $tenant?->name ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        {{ $siteName }}@if ($siteAddress) &middot; {{ $siteAddress }}@endif<br>
        Surat Perjanjian Sewa Menyewa &middot; KTR-{{ str_pad((string) $tenancy->id, 5, '0', STR_PAD_LEFT) }}
    </div>
</body>
</html>
