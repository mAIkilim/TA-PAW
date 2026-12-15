
@extends('layouts.main')

@section('title', 'Kontak')

@section('content')

<section class="hero mb-4">

    <div class="dashboard-eyebrow">
        GET IN TOUCH
    </div>

    <h1>Hubungi TiketWar.</h1>

    <p class="mb-0">
        Informasi kontak untuk keperluan proyek TiketWar.
    </p>

</section>

<div class="row g-4">

    <div class="col-md-6">

        <div class="card h-100">

            <div class="card-body">

                <div class="stat-icon">
                    <i class="bi bi-envelope"></i>
                </div>

                <h2 class="h5">Email</h2>

                <p class="text-muted small">
                    Alamat email contoh untuk demonstrasi.
                </p>

                <a href="mailto:tiketwar@example.com">
                    tiketwar@example.com
                </a>

            </div>

        </div>

    </div>

    <div class="col-md-6">

        <div class="card h-100">

            <div class="card-body">

                <div class="stat-icon">
                    <i class="bi bi-telephone"></i>
                </div>

                <h2 class="h5">Telepon</h2>

                <p class="text-muted small">
                    Nomor telepon contoh pada proyek.
                </p>

                <span class="fw-semibold">
                    +62 812-3456-7890
                </span>

            </div>

        </div>

    </div>

</div>

<div class="alert alert-info mt-4">

    <i class="bi bi-info-circle me-2"></i>

    TiketWar merupakan proyek akademik.
    Informasi kontak di atas digunakan sebagai data contoh.

</div>

@endsection
