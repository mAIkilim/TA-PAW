
@extends('layouts.main')

@section('title', $konser->nama)

@section('content')

<a href="{{ route('konser.index') }}"
   class="btn btn-outline-secondary mb-4">
    <i class="bi bi-arrow-left me-1"></i>
    Kembali ke daftar konser
</a>

<div class="event-banner mb-4">

    <div class="event-banner-content">

        <div class="dashboard-eyebrow">
            TIKETWAR / LIVE EXPERIENCE
        </div>

        <h1>{{ $konser->nama }}</h1>

        <div class="d-flex flex-wrap gap-3">

            <span>
                <i class="bi bi-geo-alt me-1"></i>
                {{ $konser->kota }}
            </span>

            <span>
                <i class="bi bi-calendar-event me-1"></i>
                {{ date('d-m-Y', strtotime($konser->tanggal)) }}
            </span>

        </div>

    </div>

    <i class="bi bi-music-note-beamed event-banner-decoration"></i>

</div>

<div class="row g-4">

    <div class="col-lg-7">

        <div class="card mb-4">

            <div class="card-header">
                Informasi Acara
            </div>

            <div class="card-body">

                <div class="detail-info-row">

                    <span>Nama konser</span>

                    <strong>{{ $konser->nama }}</strong>

                </div>

                <div class="detail-info-row">

                    <span>Promotor</span>

                    <strong>{{ $konser->promotor->nama }}</strong>

                </div>

                <div class="detail-info-row">

                    <span>Lokasi</span>

                    <strong>{{ $konser->kota }}</strong>

                </div>

                <div class="detail-info-row">

                    <span>Tanggal</span>

                    <strong>
                        {{ date('d-m-Y', strtotime($konser->tanggal)) }}
                    </strong>

                </div>

                <div class="detail-info-row">

                    <span>Harga dasar</span>

                    <strong>
                        Rp{{ number_format($konser->harga, 0, ',', '.') }}
                    </strong>

                </div>

                <div class="detail-info-row">

                    <span>Total sisa tiket</span>

                    <strong>{{ $konser->sisa }} tiket</strong>

                </div>

            </div>

        </div>

        <div class="card mb-4">

            <div class="card-header">Tentang Konser</div>

            <div class="card-body">

                @if ($konser->deskripsi)

                    <p class="mb-0">
                        {!! nl2br(e($konser->deskripsi)) !!}
                    </p>

                @else

                    <p class="text-muted mb-0">
                        Belum ada deskripsi untuk konser ini.
                    </p>

                @endif

            </div>

        </div>

    </div>

    <div class="col-lg-5">

        <div class="card">

            <div class="card-header">
                <i class="bi bi-ticket-perforated text-primary me-2"></i>
                Pilihan Tiket
            </div>

            <div class="card-body">

                @forelse ($konser->ticketTypes as $tipe)

                    <div class="ticket-type-card mb-3">

                        <div>

                            <strong>{{ $tipe->nama }}</strong>

                            <div class="mt-2">

                                @if ($tipe->sisa > 0)
                                    <span class="badge bg-success">
                                        Sisa {{ $tipe->sisa }} tiket
                                    </span>
                                @else
                                    <span class="badge bg-danger">
                                        Habis
                                    </span>
                                @endif

                            </div>

                        </div>

                        <strong class="text-primary">
                            Rp{{ number_format($tipe->harga, 0, ',', '.') }}
                        </strong>

                    </div>

                @empty

                    <div class="alert alert-warning">
                        Konser ini belum memiliki jenis tiket.
                    </div>

                @endforelse

                @if ($konser->sisa > 0 && $konser->ticketTypes->isNotEmpty())

                    <a href="{{ route('pesanan.create', $konser) }}"
                       class="btn btn-primary w-100 mt-2">

                        Pesan Tiket Sekarang
                        <i class="bi bi-arrow-right ms-2"></i>

                    </a>

                @else

                    <button class="btn btn-secondary w-100" disabled>
                        Tiket Tidak Tersedia
                    </button>

                @endif

                @auth

                    <a href="{{ route('jenis-tiket.index', $konser) }}"
                       class="btn btn-outline-primary w-100 mt-2">
                        Kelola Jenis Tiket
                    </a>

                @endauth

            </div>

        </div>

    </div>

</div>

@endsection
