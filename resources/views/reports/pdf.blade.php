<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 28px 30px 34px 30px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; color: #1e293b; line-height: 1.45; margin: 0; }
        .header { border-bottom: 2px solid #059669; padding-bottom: 9px; margin-bottom: 12px; }
        .brand { font-size: 15px; font-weight: bold; color: #047857; }
        .brand small { font-weight: normal; font-size: 8.5px; color: #64748b; margin-left: 5px; }
        h1 { font-size: 13.5px; margin: 8px 0 2px; color: #0f172a; }
        .meta { font-size: 8.5px; color: #475569; }
        h2 { font-size: 10.5px; color: #065f46; margin: 14px 0 5px; border-left: 3px solid #059669; padding-left: 6px; }
        table { width: 100%; border-collapse: collapse; margin: 3px 0 9px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #ecfdf5; color: #064e3b; font-weight: bold; font-size: 8.5px; }
        td.num, th.num { text-align: right; white-space: nowrap; }
        tr.total td { font-weight: bold; background: #f8fafc; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
        .empty { color: #64748b; font-style: italic; padding: 4px 0 8px; }
        .footer { margin-top: 16px; padding-top: 7px; border-top: 1px solid #e2e8f0; font-size: 8px; color: #94a3b8; }
        .note { background: #f0fdfa; border: 1px solid #99f6e4; padding: 6px 8px; font-size: 8.5px; color: #115e59; margin: 6px 0 10px; }
    </style>
</head>
<body>
    @php
        $fmt = fn ($value): string => 'Rp '.number_format((float) $value, 0, ',', '.');
        $finance = $report['finance'] ?? null;
    @endphp

    <div class="header">
        <div class="brand">{{ site_setting('site_name', config('app.name', 'Herakos')) }} <small>Laporan Pengelolaan Kos &amp; Kontrakan</small></div>
        <h1>{{ $title }}</h1>
        <div class="meta">Periode {{ $period }} &nbsp;•&nbsp; Properti: {{ $scope }} &nbsp;•&nbsp; Dibuat {{ $generatedAt }}</div>
    </div>

    @if ($section === 'summary' && $finance)
        @php($s = $finance['summary'])
        @php($totalIncome = (float) $s['income'])
        <h2>Ringkasan Keuangan (Basis Kas)</h2>
        <table>
            <tbody>
                <tr><td>Pemasukan (kas)</td><td class="num"><strong>{{ $fmt($s['income']) }}</strong></td></tr>
                <tr><td>Pengeluaran</td><td class="num">{{ $fmt($s['expense']) }}</td></tr>
                <tr class="total"><td>Laba-Rugi Kas</td><td class="num">{{ $fmt($s['net']) }}</td></tr>
                <tr><td>DP Booking Diterima (dihitung sekali)</td><td class="num">{{ $fmt($s['dp_received']) }}</td></tr>
                <tr><td>Pendapatan Sewa (pemasukan − DP)</td><td class="num">{{ $fmt($s['rent_income']) }}</td></tr>
                <tr><td>Total Piutang Belum Lunas</td><td class="num">{{ $fmt($s['outstanding']) }}</td></tr>
                <tr><td>Piutang Terlambat</td><td class="num">{{ $fmt($s['overdue']) }}</td></tr>
                <tr><td>Pembayaran Menunggu Verifikasi</td><td class="num">{{ $s['pending_verification_count'] }} transaksi / {{ $fmt($s['pending_verification_amount']) }}</td></tr>
            </tbody>
        </table>

        <h2>Arus Kas Bulanan</h2>
        @if (count($finance['monthly_series']))
            <table>
                <thead><tr><th>Bulan</th><th class="num">Pemasukan</th><th class="num">Pengeluaran</th><th class="num">Laba-Rugi Kas</th></tr></thead>
                <tbody>
                    @foreach ($finance['monthly_series'] as $row)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td class="num">{{ $fmt($row['income']) }}</td>
                            <td class="num">{{ $fmt($row['expense']) }}</td>
                            <td class="num">{{ $fmt($row['net']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Belum ada data arus kas pada periode ini.</p>
        @endif

        <h2>Pemasukan per Metode Pembayaran</h2>
        @if (count($finance['income_by_method']))
            <table>
                <thead><tr><th>Metode</th><th class="num">Nominal</th><th class="num">Porsi</th></tr></thead>
                <tbody>
                    @foreach ($finance['income_by_method'] as $row)
                        @php($share = $totalIncome > 0 ? round(($row['amount'] / $totalIncome) * 100, 1) : 0)
                        <tr>
                            <td>{{ $row['method'] }}</td>
                            <td class="num">{{ $fmt($row['amount']) }}</td>
                            <td class="num">{{ number_format($share, 1, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Belum ada pemasukan terverifikasi pada periode ini.</p>
        @endif

        <h2>Pengeluaran per Kategori</h2>
        @if (count($finance['expenses_by_category']))
            <table>
                <thead><tr><th>Kategori</th><th class="num">Transaksi</th><th class="num">Nominal</th></tr></thead>
                <tbody>
                    @foreach ($finance['expenses_by_category'] as $row)
                        <tr>
                            <td>{{ $row['category'] }}</td>
                            <td class="num">{{ $row['count'] }}</td>
                            <td class="num">{{ $fmt($row['amount']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Belum ada pengeluaran pada periode ini.</p>
        @endif

        <h2>Umur Tunggakan</h2>
        <table>
            <thead><tr><th>Kelompok</th><th class="num">Nominal</th></tr></thead>
            <tbody>
                @foreach ($finance['aging'] as $bucket => $amount)
                    <tr><td>{{ $bucket }}</td><td class="num">{{ $fmt($amount) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @elseif ($section === 'income' && $finance)
        <div class="note">Pemasukan diakui saat pembayaran terverifikasi (basis kas). DP booking dihitung satu kali saat diterima.</div>
        @if (count($finance['income_records']))
            <table>
                <thead><tr><th>Tanggal</th><th>Properti</th><th>Unit</th><th>Penyewa</th><th>Jenis</th><th>Metode</th><th class="num">Nominal</th><th>Verifikator</th></tr></thead>
                <tbody>
                    @foreach ($finance['income_records'] as $row)
                        <tr>
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['property'] ?? '-' }}</td>
                            <td>{{ $row['unit'] ?? '-' }}</td>
                            <td>{{ $row['tenant'] ?? '-' }}</td>
                            <td>{{ $row['type'] }}</td>
                            <td>{{ $row['method'] }}</td>
                            <td class="num">{{ $fmt($row['amount']) }}</td>
                            <td>{{ $row['verifier'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                    <tr class="total"><td colspan="6">Total Pemasukan</td><td class="num">{{ $fmt($finance['summary']['income']) }}</td><td></td></tr>
                </tbody>
            </table>
        @else
            <p class="empty">Belum ada pemasukan terverifikasi pada periode ini.</p>
        @endif
    @elseif ($section === 'expense' && $finance)
        @if (count($finance['expense_records']))
            <table>
                <thead><tr><th>Tanggal</th><th>Properti</th><th>Kategori</th><th>Deskripsi</th><th class="num">Nominal</th><th>Dicatat Oleh</th></tr></thead>
                <tbody>
                    @foreach ($finance['expense_records'] as $row)
                        <tr>
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['property'] ?? '-' }}</td>
                            <td>{{ $row['category'] }}</td>
                            <td>{{ $row['description'] ?? '-' }}</td>
                            <td class="num">{{ $fmt($row['amount']) }}</td>
                            <td>{{ $row['recorder'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                    <tr class="total"><td colspan="4">Total Pengeluaran</td><td class="num">{{ $fmt($finance['summary']['expense']) }}</td><td></td></tr>
                    <tr class="total"><td colspan="4">Laba-Rugi Kas (Pemasukan − Pengeluaran)</td><td class="num">{{ $fmt($finance['summary']['net']) }}</td><td></td></tr>
                </tbody>
            </table>
        @else
            <p class="empty">Belum ada pengeluaran pada periode ini.</p>
        @endif
    @elseif ($section === 'receivables' && $finance)
        <h2>Ringkasan Umur Tunggakan</h2>
        <table>
            <thead><tr><th>Kelompok</th><th class="num">Nominal</th></tr></thead>
            <tbody>
                @foreach ($finance['aging'] as $bucket => $amount)
                    <tr><td>{{ $bucket }}</td><td class="num">{{ $fmt($amount) }}</td></tr>
                @endforeach
                <tr class="total"><td>Total Piutang</td><td class="num">{{ $fmt($finance['summary']['outstanding']) }}</td></tr>
            </tbody>
        </table>

        <h2>Daftar Piutang</h2>
        @if (count($finance['receivables']))
            <table>
                <thead><tr><th>No. Tagihan</th><th>Properti / Unit</th><th>Penghuni</th><th>Jatuh Tempo</th><th class="num">Nominal</th><th class="num">Dibayar</th><th class="num">Sisa</th><th>Status</th><th>Umur</th></tr></thead>
                <tbody>
                    @foreach ($finance['receivables'] as $row)
                        <tr>
                            <td>{{ $row['invoice_number'] }}</td>
                            <td>{{ $row['property'] ?? '-' }}<br>{{ $row['unit'] ?? '-' }}</td>
                            <td>{{ $row['tenant'] ?? '-' }}</td>
                            <td>{{ $row['due_date'] }}</td>
                            <td class="num">{{ $fmt($row['amount']) }}</td>
                            <td class="num">{{ $fmt($row['paid']) }}</td>
                            <td class="num">{{ $fmt($row['remaining']) }}</td>
                            <td>{{ $row['status_label'] }}</td>
                            <td>{{ $row['overdue'] ? $row['bucket'] : 'Belum jatuh tempo' }}</td>
                        </tr>
                    @endforeach
                    <tr class="total"><td colspan="6">Total Piutang</td><td class="num">{{ $fmt($finance['summary']['outstanding']) }}</td><td colspan="2"></td></tr>
                </tbody>
            </table>
        @else
            <p class="empty">Tidak ada piutang belum lunas.</p>
        @endif
    @else
        <h2>Hunian per Properti</h2>
        <table>
            <thead><tr><th>Properti</th><th>Kota</th><th class="num">Total Unit</th><th class="num">Aktif</th><th class="num">Terisi</th><th class="num">Tersedia</th><th class="num">Maintenance</th><th class="num">Nonaktif</th><th class="num">Hunian</th></tr></thead>
            <tbody>
                @foreach ($report['occupancy']['rows'] as $row)
                    <tr>
                        <td>{{ $row['property'] }}</td>
                        <td>{{ $row['city'] ?? '-' }}</td>
                        <td class="num">{{ $row['total_units'] }}</td>
                        <td class="num">{{ $row['active_units'] }}</td>
                        <td class="num">{{ $row['occupied'] }}</td>
                        <td class="num">{{ $row['available'] }}</td>
                        <td class="num">{{ $row['maintenance'] }}</td>
                        <td class="num">{{ $row['inactive'] }}</td>
                        <td class="num">{{ number_format((float) $row['occupancy_rate'], 1, ',', '.') }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h2>Ringkasan Booking</h2>
        <table>
            <tbody>
                <tr><td>Total Booking</td><td class="num">{{ $report['bookings']['total'] }}</td></tr>
                <tr><td>Konversi menjadi Kontrak</td><td class="num">{{ number_format((float) $report['bookings']['conversion_rate'], 1, ',', '.') }}%</td></tr>
                @foreach ($report['bookings']['counts'] as $row)
                    <tr><td>{{ $row['status'] }}</td><td class="num">{{ $row['count'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Dokumen dibuat otomatis oleh {{ site_setting('site_name', config('app.name', 'Herakos')) }} pada {{ $generatedAt }}.
        Semua nominal dalam Rupiah (IDR). Laporan keuangan disusun berbasis kas.
    </div>
</body>
</html>
