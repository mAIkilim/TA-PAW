
@extends('layouts.main')

@section('title', 'Beranda')

@section('content')

@auth

    <div class="page-heading">

        <div>
            <div class="page-eyebrow">
                Admin Overview
            </div>

            <h1>Dashboard</h1>

            <p>
                Selamat datang kembali, {{ auth()->user()->name }}.
                Kelola aktivitas TiketWar dari sini.
            </p>
        </div>

        <a href="{{ route('konser.create') }}"
           class="btn btn-primary">

            <i class="bi bi-plus-lg me-1"></i>
            Tambah Konser

        </a>

    </div>

    <div class="dashboard-banner mb-4">

        <div class="dashboard-banner-content">

            <div class="dashboard-eyebrow">
                TIKETWAR MANAGEMENT SYSTEM
            </div>

            <h2>Kelola konser dengan lebih mudah.</h2>

            <p>
                Pantau ketersediaan tiket, kelola promotor,
                dan periksa pesanan dalam satu tempat.
            </p>

            <a href="{{ route('pesanan.index') }}"
               class="btn btn-light">

                Lihat Pesanan
                <i class="bi bi-arrow-right ms-2"></i>

            </a>

        </div>

        <div class="dashboard-banner-icon">
            <i class="bi bi-ticket-perforated"></i>
        </div>

    </div>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="stat-card">

                <div class="stat-icon">
                    <i class="bi bi-music-note-beamed"></i>
                </div>

                <div class="stat-label">Total Konser</div>

                <div class="stat-value">
                    {{ number_format($jumlahKonser, 0, ',', '.') }}
                </div>

                <a href="{{ route('konser.index') }}"
                   class="stat-link">
                    Kelola konser
                    <i class="bi bi-arrow-right"></i>
                </a>

            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">

                <div class="stat-icon">
                    <i class="bi bi-people"></i>
                </div>

                <div class="stat-label">Total Promotor</div>

                <div class="stat-value">
                    {{ number_format($jumlahPromotor, 0, ',', '.') }}
                </div>

                <a href="{{ route('promotor.index') }}"
                   class="stat-link">
                    Kelola promotor
                    <i class="bi bi-arrow-right"></i>
                </a>

            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">

                <div class="stat-icon">
                    <i class="bi bi-ticket-detailed"></i>
                </div>

                <div class="stat-label">Total Sisa Tiket</div>

                <div class="stat-value">
                    {{ number_format($totalSisa, 0, ',', '.') }}
                </div>

                <a href="{{ route('konser.index') }}"
                   class="stat-link">
                    Lihat ketersediaan
                    <i class="bi bi-arrow-right"></i>
                </a>

            </div>
        </div>

    </div>

    <div class="page-heading mt-5">

        <div>
            <h2 class="h5">Akses Cepat</h2>
            <p>Menu pengelolaan utama TiketWar.</p>
        </div>

    </div>

    <div class="row g-3">

        <div class="col-md-6 col-xl-3">
            <a href="{{ route('konser.index') }}"
               class="quick-action">

                <i class="bi bi-music-note-list"></i>

                <h3>Konser</h3>
                <p>Kelola acara dan kategori tiket.</p>

                <span>
                    Buka menu
                    <i class="bi bi-arrow-right"></i>
                </span>

            </a>
        </div>

        <div class="col-md-6 col-xl-3">
            <a href="{{ route('promotor.index') }}"
               class="quick-action">

                <i class="bi bi-people"></i>

                <h3>Promotor</h3>
                <p>Kelola informasi penyelenggara.</p>

                <span>
                    Buka menu
                    <i class="bi bi-arrow-right"></i>
                </span>

            </a>
        </div>

        <div class="col-md-6 col-xl-3">
            <a href="{{ route('pesanan.index') }}"
               class="quick-action">

                <i class="bi bi-receipt"></i>

                <h3>Pesanan</h3>
                <p>Periksa transaksi dan status pesanan.</p>

                <span>
                    Buka menu
                    <i class="bi bi-arrow-right"></i>
                </span>

            </a>
        </div>

        <div class="col-md-6 col-xl-3">
            <a href="{{ route('laporan.index') }}"
               class="quick-action">

                <i class="bi bi-bar-chart-line"></i>

                <h3>Laporan</h3>
                <p>Periksa laporan penjualan tiket.</p>

                <span>
                    Buka menu
                    <i class="bi bi-arrow-right"></i>
                </span>

            </a>
        </div>

    </div>

@else

    @include('partials.public-discovery')

@endauth

@endsection
