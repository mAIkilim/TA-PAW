
@extends('layouts.main')

@section('title', 'Daftar Pesanan')

@section('content')

<div class="page-heading">

    <div>
        <div class="page-eyebrow">Transaction Management</div>
        <h1>Kelola Pesanan</h1>
        <p>Pantau transaksi, pembayaran, dan pembatalan tiket.</p>
    </div>

    <a href="{{ route('laporan.index') }}"
       class="btn btn-outline-primary">

        <i class="bi bi-bar-chart-line me-1"></i>
        Laporan Penjualan

    </a>

</div>

<div class="card">

    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">

        <div>
            <i class="bi bi-receipt text-primary me-2"></i>
            Daftar Transaksi
        </div>

        <span class="badge bg-primary">
            {{ count($daftarPesanan) }} pesanan
        </span>

    </div>

    <p class="table-scroll-hint">Geser tabel untuk detail lengkap. Tombol Bayar dan Batal tetap di sisi kanan.</p>
    <div class="table-responsive border-0 rounded-0" tabindex="0" role="region" aria-label="Tabel pesanan. Geser horizontal untuk melihat seluruh kolom; aksi pembayaran dan pembatalan tetap tersedia.">

        <table class="table table-hover align-middle orders-table">
        <caption class="visually-hidden">Tabel pesanan. Geser horizontal untuk melihat seluruh kolom; aksi pembayaran dan pembatalan tetap tersedia.</caption>
        <colgroup><col><col><col><col><col><col><col><col><col><col></colgroup>

            <thead>

                <tr>
                    <th scope="col">No</th>
                    <th scope="col">Kode Pesanan</th>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Pemesan</th>
                    <th scope="col">Konser</th>
                    <th scope="col">Jenis Tiket</th>
                    <th scope="col">Jumlah</th>
                    <th scope="col">Total</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="order-actions-cell">Aksi</th>
                </tr>

            </thead>

            <tbody>

                @forelse ($daftarPesanan as $pesanan)

                    <tr>

                        <td>{{ $loop->iteration }}</td>

                        <td>
                            <span class="order-reference">
                                {{ $pesanan->kode_pesanan }}
                            </span>
                        </td>

                        <td class="text-nowrap">
                            <time datetime="{{ $pesanan->created_at->toIso8601String() }}">{{ $pesanan->created_at->format('d-m-Y') }}<span class="d-block text-muted">{{ $pesanan->created_at->format('H:i') }}</span></time>
                        </td>

                        <td>

                            <strong>{{ $pesanan->nama_pemesan }}</strong>

                            <div class="text-muted small">
                                {{ $pesanan->email }}
                            </div>

                        </td>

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

                        <td class="order-actions-cell">

                            @if ($pesanan->status === 'menunggu_bayar')

                                <div class="table-actions">

                                    <form action="{{ route('pesanan.bayar', $pesanan) }}"
                                          method="POST"
                                          onsubmit="return confirm('Konfirmasi pembayaran pesanan ini?')">

                                        @csrf
                                        @method('PATCH')

                                        <button type="submit"
                                                class="btn btn-sm btn-success">

                                            <i class="bi bi-check-circle me-1"></i>
                                            Bayar

                                        </button>

                                    </form>

                                    <form action="{{ route('pesanan.batal', $pesanan) }}"
                                          method="POST"
                                          onsubmit="return confirm('Batalkan pesanan ini?')">

                                        @csrf
                                        @method('PATCH')

                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger">

                                            <i class="bi bi-x-circle me-1"></i>
                                            Batal

                                        </button>

                                    </form>

                                </div>

                            @else

                                <span class="text-muted small">
                                    Tidak ada aksi
                                </span>

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="10">

                            <div class="table-empty">

                                <i class="bi bi-receipt"></i>

                                <h3>Belum ada pesanan</h3>

                                <p>
                                    Pesanan pelanggan akan muncul di sini.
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
