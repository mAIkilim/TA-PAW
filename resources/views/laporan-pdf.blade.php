
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <title>Laporan Penjualan TiketWar</title>

    <style>

        @page {
            margin: 30px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #19182b;
        }

        .header {
            background: #14132c;
            color: #ffffff;
            padding: 20px;
            margin-bottom: 20px;
        }

        .brand {
            font-size: 23px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        h1 {
            font-size: 17px;
            margin: 0 0 8px;
        }

        p {
            margin: 4px 0;
        }

        .subtitle {
            color: #d2cfe4;
            font-size: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        th,
        td {
            padding: 8px 6px;
            border: 1px solid #ddddea;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #6245d7;
            color: #ffffff;
            font-size: 9px;
        }

        tbody tr:nth-child(even) {
            background: #f5f5fa;
        }

        .kanan {
            text-align: right;
        }

        .summary {
            margin-top: 20px;
            padding: 15px;
            background: #f0ebff;
            border: 1px solid #ddd5ff;
            page-break-inside: avoid;
        }

        .summary-value {
            font-size: 18px;
            color: #4d32bc;
            font-weight: bold;
        }

        .footer {
            border-top: 1px solid #ddddea;
            color: #747487;
            font-size: 9px;
            margin-top: 25px;
            padding-top: 12px;
        }

    </style>

</head>

<body>
    <p>Ringkasan dan pendapatan mengikuti filter: status {{ $filters['status'] ?? 'semua' }},
    dari {{ $filters['dari'] ?? 'awal' }} sampai {{ $filters['sampai'] ?? 'akhir' }}.</p>

    <div class="header">

        <div class="brand">TiketWar.</div>

        <h1>Laporan Penjualan Tiket</h1>

        <p class="subtitle">
            Dicetak pada {{ now()->format('d-m-Y H:i') }}
        </p>

    </div>

    <table>

        <thead>

            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Pemesan</th>
                <th>Konser</th>
                <th>Jenis Tiket</th>
                <th class="kanan">Jumlah</th>
                <th class="kanan">Total</th>
                <th>Status</th>
            </tr>

        </thead>

        <tbody>

            @forelse ($daftarPesanan as $pesanan)

                <tr>

                    <td>{{ $loop->iteration }}</td>

                    <td>
                        {{ $pesanan->created_at->format('d-m-Y') }}
                    </td>

                    <td>{{ $pesanan->nama_pemesan }}</td>

                    <td>{{ $pesanan->konser->nama }}</td>

                    <td>
                        {{ $pesanan->ticketType->nama ?? '-' }}
                    </td>

                    <td class="kanan">
                        {{ $pesanan->jumlah }}
                    </td>

                    <td class="kanan">
                        Rp{{ number_format($pesanan->total, 0, ',', '.') }}
                    </td>

                    <td>
                        {{ str_replace('_', ' ', $pesanan->status) }}
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="8">
                        Tidak ada pesanan.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <div class="summary">

        <p>Pendapatan pesanan lunas pada daftar ini</p>

        <div class="summary-value">
            Rp{{ number_format($pendapatan, 0, ',', '.') }}
        </div>

    </div>

    <div class="footer">

        TiketWar - Sistem Pemesanan Tiket Konser

        <br>

        Dokumen dihasilkan secara otomatis oleh aplikasi.

    </div>

</body>

</html>
