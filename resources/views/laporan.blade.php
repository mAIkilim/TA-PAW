
@extends('layouts.main')

@section('title', 'Laporan Penjualan')

@section('content')

<div class="page-heading">

    <div>
        <div class="page-eyebrow">Sales Report</div>
        <h1>Laporan Penjualan</h1>
        <p>Semua ringkasan, tabel, dan PDF mengikuti filter aktif. Pendapatan hanya dari pesanan lunas.</p>
    </div>

    <a href="{{ route('laporan.pdf', $filters) }}"
       class="btn btn-primary">

        <i class="bi bi-file-earmark-pdf me-1"></i>
        Unduh PDF

    </a>

</div>

<div class="row g-3 mb-4">

    <div class="col-sm-6 col-xl-3">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="bi bi-receipt"></i>
            </div>

            <div class="stat-label">Total Pesanan</div>

            <div class="stat-value">
                {{ number_format($totalPesanan, 0, ',', '.') }}
            </div>

        </div>

    </div>

    <div class="col-sm-6 col-xl-3">

        <div class="stat-card">

            <div class="stat-icon stat-icon-green">
                <i class="bi bi-cash-stack"></i>
            </div>

            <div class="stat-label">Pendapatan (Lunas)</div>

            <div class="stat-value revenue-value">
                Rp{{ number_format($pendapatan, 0, ',', '.') }}
            </div>

        </div>

    </div>

    <div class="col-sm-6 col-xl-3">

        <div class="stat-card">

            <div class="stat-icon stat-icon-yellow">
                <i class="bi bi-clock-history"></i>
            </div>

            <div class="stat-label">Menunggu Bayar</div>

            <div class="stat-value">
                {{ $perStatus->get('menunggu_bayar', 0) }}
            </div>

        </div>

    </div>

    <div class="col-sm-6 col-xl-3">

        <div class="stat-card">

            <div class="stat-icon stat-icon-red">
                <i class="bi bi-x-circle"></i>
            </div>

            <div class="stat-label">Dibatalkan</div>

            <div class="stat-value">
                {{ $perStatus->get('batal', 0) }}
            </div>

        </div>

    </div>

</div>

<div class="card mb-4">

    <div class="card-header">
        <i class="bi bi-funnel text-primary me-2"></i>
        Filter Laporan
    </div>

    <div class="card-body">

        <form action="{{ route('laporan.index') }}"
              method="GET"
              class="admin-filter-grid">

            <div class="col-md-4 col-xl-3">

                <label for="status" class="form-label">
                    Status
                </label>

                <select name="status"
                        id="status"
                        class="form-select">

                    <option value="">Semua status</option>

                    <option value="menunggu_bayar"
                        @selected(($filters['status'] ?? '') == 'menunggu_bayar')>
                        Menunggu bayar
                    </option>

                    <option value="lunas"
                        @selected(($filters['status'] ?? '') == 'lunas')>
                        Lunas
                    </option>

                    <option value="batal"
                        @selected(($filters['status'] ?? '') == 'batal')>
                        Batal
                    </option>

                </select>

            </div>

            <div class="col-md-4 col-xl-3">

                <label for="dari" class="form-label">
                    Dari Tanggal
                </label>

                <input type="date"
                       name="dari"
                       id="dari"
                       class="form-control"
                       value="{{ ($filters['dari'] ?? '') }}">

            </div>

            <div class="col-md-4 col-xl-3">

                <label for="sampai" class="form-label">
                    Sampai Tanggal
                </label>

                <input type="date"
                       name="sampai"
                       id="sampai"
                       class="form-control"
                       value="{{ ($filters['sampai'] ?? '') }}">

            </div>

            <div class="col-xl-3">

                <div class="filter-actions">

                    <button type="submit" class="btn btn-primary">
                        Terapkan
                    </button>

                    <a href="{{ route('laporan.index') }}"
                       class="btn btn-outline-secondary">
                        Reset
                    </a>

                </div>

            </div>

        </form>

    </div>

</div>

<div class="card">

    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">

        <div>
            <i class="bi bi-table text-primary me-2"></i>
            Rincian Penjualan
        </div>

        <span class="badge bg-primary">
            {{ count($daftarPesanan) }} transaksi
        </span>

    </div>

    <div class="table-responsive border-0 rounded-0" tabindex="0" role="region" aria-label="Tabel laporan penjualan. Geser horizontal untuk melihat seluruh kolom.">

        <table class="table table-hover align-middle reports-table">
        <caption class="visually-hidden">Tabel laporan penjualan. Geser horizontal untuk melihat seluruh kolom.</caption>

            <thead>

                <tr>
                    <th scope="col">No</th>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Pemesan</th>
                    <th scope="col">Konser</th>
                    <th scope="col">Jenis Tiket</th>
                    <th scope="col">Jumlah</th>
                    <th scope="col">Total</th>
                    <th scope="col">Status</th>
                </tr>

            </thead>

            <tbody>

                @forelse ($daftarPesanan as $pesanan)

                    <tr>

                        <td>{{ $loop->iteration }}</td>

                        <td class="text-nowrap">
                            {{ $pesanan->created_at->format('d-m-Y H:i') }}
                        </td>

                        <td>{{ $pesanan->nama_pemesan }}</td>

                        <td>{{ $pesanan->konser->nama }}</td>

                        <td>
                            {{ $pesanan->ticketType->nama ?? '-' }}
                        </td>

                        <td>{{ $pesanan->jumlah }}</td>

                        <td class="text-nowrap fw-semibold">
                            Rp{{ number_format($pesanan->total, 0, ',', '.') }}
                        </td>

                        <td>

                            @include('partials.badge-status', [
                                'status' => $pesanan->status
                            ])

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="8">

                            <div class="table-empty">

                                <i class="bi bi-bar-chart"></i>

                                <h3>Tidak ada transaksi</h3>

                                <p>
                                    Tidak ada pesanan yang cocok
                                    dengan filter saat ini.
                                </p>

                            </div>

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

@endsection
