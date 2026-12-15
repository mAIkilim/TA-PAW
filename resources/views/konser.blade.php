
@extends('layouts.main')

@section('title', 'Daftar Konser')

@section('content')

@auth

<div class="page-heading">

    <div>

        <div class="page-eyebrow">
            Event Management
        </div>

        <h1>
            @auth
                Kelola Konser
            @else
                Daftar Konser
            @endauth
        </h1>

        <p>
            @auth
                Kelola informasi konser dan ketersediaan tiket.
            @else
                Temukan konser yang ingin kamu saksikan.
            @endauth
        </p>

    </div>

    @auth
        <a href="{{ route('konser.create') }}"
           class="btn btn-primary">

            <i class="bi bi-plus-lg me-1"></i>
            Tambah Konser

        </a>
    @endauth

</div>

<div class="card mb-4">

    <div class="card-body">

        <form action="{{ route('konser.index') }}"
              method="GET"
              class="admin-filter-grid">

            <div class="col-md-5">

                <label for="filter-kota" class="form-label">
                    <i class="bi bi-geo-alt me-1"></i>
                    Filter Kota
                </label>

                <select name="kota"
                        id="filter-kota"
                        class="form-select">

                    <option value="">Semua kota</option>

                    @foreach ($daftarKota as $kota)

                        <option value="{{ $kota }}"
                            @selected(request('kota') == $kota)>

                            {{ $kota }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div class="col-md-auto filter-actions">

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-funnel me-1"></i>
                    Terapkan Filter
                </button>

                @if (request('kota'))
                    <a href="{{ route('konser.index') }}"
                       class="btn btn-outline-secondary">

                        Reset

                    </a>
                @endif

            </div>

        </form>

    </div>

</div>

<div class="card">

    <div class="card-header">

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">

            <div>
                <i class="bi bi-music-note-list text-primary me-2"></i>
                Daftar Konser
            </div>

            <span class="badge bg-primary">
                {{ count($daftarKonser) }} konser ditampilkan
            </span>

        </div>

    </div>

    <div class="table-responsive border-0 rounded-0" tabindex="0" role="region" aria-label="Tabel pengelolaan konser. Geser horizontal untuk melihat seluruh kolom.">

        <table class="table table-hover align-middle concerts-table">
        <caption class="visually-hidden">Tabel pengelolaan konser. Geser horizontal untuk melihat seluruh kolom.</caption>

            <thead>
                <tr>
                    <th scope="col">No</th>
                    <th scope="col">Konser</th>
                    <th scope="col">Promotor</th>
                    <th scope="col">Kota</th>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Harga</th>
                    <th scope="col">Sisa</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($daftarKonser as $konser)

                    <tr>

                        <td>{{ $loop->iteration }}</td>

                        <td>

                            <div class="concert-table-name">

                                <div class="concert-table-icon">
                                    <i class="bi bi-music-note-beamed"></i>
                                </div>

                                <strong class="{{ $konser->sisa == 0 ? 'sold-out' : '' }}">

                                    {{ $konser->nama }}

                                </strong>

                            </div>

                        </td>

                        <td>
                            {{ $konser->promotor->nama }}
                        </td>

                        <td class="text-nowrap">
                            {{ $konser->kota }}
                        </td>

                        <td class="text-nowrap">

                            {{ date('d-m-Y', strtotime($konser->tanggal)) }}

                        </td>

                        <td class="text-nowrap fw-semibold">

                            Rp{{ number_format($konser->harga, 0, ',', '.') }}

                        </td>

                        <td>{{ $konser->sisa }}</td>

                        <td>

                            @if ($konser->sisa > 10)

                                <span class="badge bg-success">
                                    Tersedia
                                </span>

                            @elseif ($konser->sisa > 0)

                                <span class="badge bg-warning text-dark">
                                    Hampir habis
                                </span>

                            @else

                                <span class="badge bg-danger">
                                    Sold Out
                                </span>

                            @endif

                        </td>

                        <td>

                            <div class="table-actions">

                                <a href="{{ route('konser.detail', ['id' => $konser->id]) }}"
                                   class="btn btn-sm btn-outline-primary">

                                    <i class="bi bi-eye me-1"></i>
                                    Detail

                                </a>

                                @auth

                                    <a href="{{ route('jenis-tiket.index', $konser) }}"
                                       class="btn btn-sm btn-outline-primary">

                                        <i class="bi bi-ticket me-1"></i>
                                        Jenis Tiket

                                    </a>

                                    <a href="{{ route('konser.edit', ['id' => $konser->id]) }}"
                                       class="btn btn-sm btn-warning">

                                        <i class="bi bi-pencil me-1"></i>
                                        Edit

                                    </a>

                                    <form action="{{ route('konser.destroy', ['id' => $konser->id]) }}"
                                          method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Hapus konser ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn btn-sm btn-danger">

                                            <i class="bi bi-trash me-1"></i>
                                            Hapus

                                        </button>

                                    </form>

                                @endauth

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="9">

                            <div class="table-empty">

                                <i class="bi bi-music-note-list"></i>

                                <h3>Belum ada konser</h3>

                                <p>
                                    Tidak ada konser yang tersedia
                                    untuk filter saat ini.
                                </p>

                            </div>

                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

@else
    @include('partials.public-discovery', ['catalogueOnly' => true])
@endauth

@endsection
