@extends('layouts.main')
@section('title', 'Periksa Pemesanan')
@section('content')
<div class="card mx-auto" style="max-width: 640px">
    <div class="card-body p-4">
        <h1>Data pemesanan berbeda</h1>
        <p>Kunci aksi ini sudah digunakan untuk data lain. Untuk menghindari pesanan ganda, periksa pesanan sebelumnya sebelum memulai pembelian baru.</p>
        <a href="{{ route('pesanan.cek') }}" class="btn btn-primary">Cek pesanan</a>
        <a href="{{ route('pesanan.create', $konser) }}" class="btn btn-outline-primary">Mulai pemesanan baru</a>
    </div>
</div>
@endsection
