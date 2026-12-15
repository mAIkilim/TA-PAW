
@extends('layouts.main')

@section('title', 'Tentang')

@section('content')

<section class="hero mb-4">

    <div class="dashboard-eyebrow">
        ABOUT TIKETWAR
    </div>

    <h1>Tentang TiketWar.</h1>

    <p class="mb-0">
        Musik tanpa batas. Momen tak terlupakan.
    </p>

</section>

<div class="card mb-4">

    <div class="card-body">

        <div class="page-eyebrow">
            Our Platform
        </div>

        <h2 class="h4">Apa itu TiketWar?</h2>

        <p>
            TiketWar adalah aplikasi pemesanan tiket konser
            yang dikembangkan sebagai proyek Praktikum
            Pemrograman Aplikasi Web.
        </p>

        <p class="mb-0">
            Aplikasi ini menyediakan fasilitas pencarian konser,
            pemesanan tiket, pengecekan status pesanan,
            serta pengelolaan konser dan transaksi oleh admin.
        </p>

    </div>

</div>

<div class="row g-3 mb-4">

    <div class="col-md-4">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="bi bi-music-note-beamed"></i>
            </div>

            <h3 class="h5">Jelajahi Konser</h3>

            <p class="text-muted small mb-0">
                Temukan informasi konser dari berbagai promotor.
            </p>

        </div>

    </div>

    <div class="col-md-4">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="bi bi-ticket-perforated"></i>
            </div>

            <h3 class="h5">Pemesanan Tiket</h3>

            <p class="text-muted small mb-0">
                Pilih kategori tiket sesuai kebutuhanmu.
            </p>

        </div>

    </div>

    <div class="col-md-4">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="bi bi-search"></i>
            </div>

            <h3 class="h5">Cek Pesanan</h3>

            <p class="text-muted small mb-0">
                Pantau status transaksi menggunakan kode pesanan
                melalui aplikasi React.
            </p>

        </div>

    </div>

</div>

<div class="card">

    <div class="card-body">

        <h2 class="h5">Teknologi Aplikasi</h2>

        <p class="text-muted small">
            TiketWar dibangun dengan teknologi berikut.
        </p>

        <div class="d-flex flex-wrap gap-2">

            <span class="badge bg-primary">Laravel</span>
            <span class="badge bg-primary">React</span>
            <span class="badge bg-primary">MySQL</span>
            <span class="badge bg-primary">Bootstrap</span>
            <span class="badge bg-primary">REST API</span>

        </div>

    </div>

</div>

@endsection
