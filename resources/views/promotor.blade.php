
@extends('layouts.main')

@section('title', 'Daftar Promotor')

@section('content')

<div class="page-heading">

    <div>
        <div class="page-eyebrow">Organizer Management</div>
        <h1>Kelola Promotor</h1>
        <p>Kelola informasi penyelenggara konser TiketWar.</p>
    </div>

    @auth
        <a href="{{ route('promotor.create') }}"
           class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Promotor
        </a>
    @endauth

</div>

<div class="card">

    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">

        <div>
            <i class="bi bi-people text-primary me-2"></i>
            Daftar Promotor
        </div>

        <span class="badge bg-primary">
            {{ count($daftarPromotor) }} promotor
        </span>

    </div>

    <div class="table-responsive border-0 rounded-0" tabindex="0" role="region" aria-label="Tabel pengelolaan promotor. Geser horizontal untuk melihat seluruh kolom.">

        <table class="table table-hover align-middle promoters-table">
        <caption class="visually-hidden">Tabel pengelolaan promotor. Geser horizontal untuk melihat seluruh kolom.</caption>

            <thead>
                <tr>
                    <th scope="col">No</th>
                    <th scope="col">Nama Promotor</th>
                    <th scope="col">Kontak</th>
                    <th scope="col">Jumlah Konser</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($daftarPromotor as $promotor)

                    <tr>

                        <td>{{ $loop->iteration }}</td>

                        <td>
                            <div class="concert-table-name">

                                <div class="concert-table-icon">
                                    <i class="bi bi-people"></i>
                                </div>

                                <strong>{{ $promotor->nama }}</strong>

                            </div>
                        </td>

                        <td>{{ $promotor->kontak }}</td>

                        <td>
                            <span class="badge bg-primary">
                                {{ $promotor->konsers_count }} konser
                            </span>
                        </td>

                        <td>

                            @auth

                                <div class="table-actions">

                                    <a href="{{ route('promotor.edit', ['id' => $promotor->id]) }}"
                                       class="btn btn-sm btn-warning">

                                        <i class="bi bi-pencil me-1"></i>
                                        Edit

                                    </a>

                                    <form action="{{ route('promotor.destroy', ['id' => $promotor->id]) }}"
                                          method="POST"
                                          onsubmit="return confirm('Hapus promotor ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash me-1"></i>
                                            Hapus
                                        </button>

                                    </form>

                                </div>

                            @endauth

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5">
                            <div class="table-empty">
                                <i class="bi bi-people"></i>
                                <h3>Belum ada promotor</h3>
                                <p>Tambahkan promotor untuk memulai.</p>
                            </div>
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

@endsection
