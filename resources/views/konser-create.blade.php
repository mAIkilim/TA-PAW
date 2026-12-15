
@extends('layouts.main')

@section('title', 'Tambah Konser')

@section('content')

<a href="{{ route('konser.index') }}"
   class="btn btn-outline-secondary mb-4">
    <i class="bi bi-arrow-left me-1"></i>
    Kembali ke daftar konser
</a>

<div class="page-heading">
    <div>
        <div class="page-eyebrow">Event Management</div>
        <h1>Tambah Konser</h1>
        <p>Tambahkan acara baru ke dalam TiketWar.</p>
    </div>
</div>

<div class="card editor-card">

    <div class="card-header">
        <i class="bi bi-music-note-beamed text-primary me-2"></i>
        Informasi Konser
    </div>

    <form action="{{ route('konser.store') }}" method="POST">

        @csrf

        <div class="card-body">

            @include('partials.konser-fields')

            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle me-2"></i>
                Setelah konser disimpan, tambahkan kategori
                tiket melalui menu Jenis Tiket.
            </div>

        </div>

        <div class="card-footer d-flex flex-wrap gap-2">

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i>
                Simpan Konser
            </button>

            <a href="{{ route('konser.index') }}"
               class="btn btn-outline-secondary">
                Batal
            </a>

        </div>

    </form>

</div>

@endsection
