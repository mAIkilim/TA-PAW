@extends('layouts.main')
@section('title', 'Cek Pesanan')
@section('content')
<section class="card mx-auto" style="max-width: 640px">
    <div class="card-body p-4">
        <div class="page-eyebrow">Order tracking</div>
        <h1>Cek Pesanan</h1>
        <p class="text-muted">Masukkan kode 12 karakter yang kamu terima setelah memesan tiket.</p>
        <form method="POST" action="{{ route('pesanan.cari') }}">
            @csrf
            <label class="form-label" for="kode">Kode pesanan</label>
            <input id="kode" name="kode" class="form-control" value="{{ $code }}" placeholder="A1B2C3D4E5F6" pattern="[A-Za-z0-9]{12}" minlength="12" maxlength="12" autocomplete="off" required>
            <button class="btn btn-primary w-100 mt-3" type="submit">Cek status pesanan</button>
        </form>
        @if ($error)<div class="alert alert-danger mt-3" role="alert">{{ $error }}</div>@endif
        @if ($order)<div class="mt-4">@include('partials.public-order-summary')</div>@endif
    </div>
</section>
@endsection
