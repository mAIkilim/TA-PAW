
@extends('layouts.main')

@section('title', 'Ubah Promotor')

@section('content')

<a href="{{ route('promotor.index') }}"
   class="btn btn-outline-secondary mb-4">
    <i class="bi bi-arrow-left me-1"></i>
    Kembali ke daftar promotor
</a>

<div class="page-heading">
    <div>
        <div class="page-eyebrow">Organizer Management</div>
        <h1>Ubah Promotor</h1>
        <p>Perbarui informasi {{ $promotor->nama }}.</p>
    </div>
</div>

<div class="card editor-card">

    <div class="card-header">
        <i class="bi bi-pencil-square text-primary me-2"></i>
        Informasi Promotor
    </div>

    <form action="{{ route('promotor.update', ['id' => $promotor->id]) }}"
          method="POST">

        @csrf
        @method('PUT')

        <div class="card-body">
            @include('partials.promotor-fields')
        </div>

        <div class="card-footer d-flex flex-wrap gap-2">

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i>
                Simpan Perubahan
            </button>

            <a href="{{ route('promotor.index') }}"
               class="btn btn-outline-secondary">
                Batal
            </a>

        </div>

    </form>

</div>

@endsection
