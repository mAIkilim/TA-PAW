
@extends('layouts.main')

@section('title', 'Ubah Konser')

@section('content')

<a href="{{ route('konser.index') }}"
   class="btn btn-outline-secondary mb-4">
    <i class="bi bi-arrow-left me-1"></i>
    Kembali ke daftar konser
</a>

<div class="page-heading">

    <div>
        <div class="page-eyebrow">Event Management</div>
        <h1>Ubah Konser</h1>
        <p>Perbarui informasi {{ $konser->nama }}.</p>
    </div>

    <a href="{{ route('jenis-tiket.index', $konser) }}"
       class="btn btn-outline-primary">
        <i class="bi bi-ticket-perforated me-1"></i>
        Kelola Jenis Tiket
    </a>

</div>

<div class="card editor-card">

    <div class="card-header">
        <i class="bi bi-pencil-square text-primary me-2"></i>
        Informasi Konser
    </div>

    <form action="{{ route('konser.update', ['id' => $konser->id]) }}"
          method="POST">

        @csrf
        @method('PUT')

        <div class="card-body">

            @include('partials.konser-fields')

        </div>

        <div class="card-footer d-flex flex-wrap gap-2">

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i>
                Simpan Perubahan
            </button>

            <a href="{{ route('konser.index') }}"
               class="btn btn-outline-secondary">
                Batal
            </a>

        </div>

    </form>

</div>

@endsection
