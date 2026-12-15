@extends('layouts.main')
@section('title', 'Konfirmasi Pesanan')
@section('content')
<section class="card mx-auto" style="max-width: 640px">
    <div class="card-body p-4">
        @if ($order)
            <div class="page-eyebrow">Pemesanan berhasil</div>
            <h1>Tiketmu sudah dipesan.</h1>
            <p class="text-muted">Simpan kode berikut untuk mengecek status pesanan. Kamu tidak perlu login.</p>
            @include('partials.public-order-summary')
            <a href="{{ route('pesanan.cek') }}" class="btn btn-primary mt-3">Cek status pesanan</a>
            <a href="{{ route('konser.index') }}" class="btn btn-outline-primary mt-3">Jelajahi konser</a>
        @else
            <h1>Konfirmasi tidak tersedia</h1>
            <p>Gunakan kode yang sudah kamu simpan untuk memeriksa pesanan.</p>
            <a href="{{ route('pesanan.cek') }}" class="btn btn-primary">Cek pesanan</a>
        @endif
    </div>
</section>
@endsection
