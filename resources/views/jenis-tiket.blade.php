
@extends('layouts.main')

@section('title', 'Jenis Tiket')

@section('content')

<a href="{{ route('konser.index') }}"
   class="btn btn-outline-secondary mb-4">

    <i class="bi bi-arrow-left me-1"></i>
    Kembali ke konser

</a>

<div class="page-heading">

    <div>
        <div class="page-eyebrow">Ticket Management</div>
        <h1>Kategori Tiket</h1>
        <p>Kelola harga dan stok tiket {{ $konser->nama }}.</p>
    </div>

    <span class="badge bg-primary">
        {{ $konser->ticketTypes->count() }} kategori
    </span>

</div>

@if ($errors->any())

    <div class="alert alert-danger" role="alert">

        <strong>Periksa kembali data yang dimasukkan.</strong>

        <ul class="mb-0 mt-2">

            @foreach ($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach

        </ul>

    </div>

@endif

<div class="row g-4">

    <div class="col-xl-7">

        @forelse ($konser->ticketTypes as $tipe)

            <div class="card mb-3">

                <div class="card-header">

                    <div class="d-flex align-items-center justify-content-between gap-2">

                        <div>
                            <i class="bi bi-ticket-perforated text-primary me-2"></i>
                            {{ $tipe->nama }}
                        </div>

                        @if ($tipe->sisa > 0)
                            <span class="badge bg-success">Tersedia</span>
                        @else
                            <span class="badge bg-danger">Habis</span>
                        @endif

                    </div>

                </div>

                <div class="card-body">

                    <form action="{{ route('jenis-tiket.update', $tipe) }}"
                          method="POST">

                        @csrf
                        @method('PUT')

                        <div class="row g-3">

                            <div class="col-md-12">

                                <label for="nama-{{ $tipe->id }}"
                                       class="form-label">
                                    Nama Kategori
                                </label>

                                <input type="text"
                                       name="nama"
                                       id="nama-{{ $tipe->id }}"
                                       class="form-control"
                                       value="{{ old('editing_ticket_type_id') == $tipe->id ? old('nama', $tipe->nama) : $tipe->nama }}"
                                       required
                                       maxlength="100">

                            </div>

                            <div class="col-md-6">

                                <label for="harga-{{ $tipe->id }}"
                                       class="form-label">
                                    Harga (Rp)
                                </label>

                                <input type="number"
                                       name="harga"
                                       id="harga-{{ $tipe->id }}"
                                       class="form-control"
                                       min="0"
                                       value="{{ old('editing_ticket_type_id') == $tipe->id ? old('harga', $tipe->harga) : $tipe->harga }}"
                                       required>

                            </div>

                            <div class="col-md-6">

                                <label for="sisa-{{ $tipe->id }}"
                                       class="form-label">
                                    Sisa Tiket
                                </label>

                                <input type="number"
                                       name="sisa"
                                       id="sisa-{{ $tipe->id }}"
                                       class="form-control"
                                       min="0"
                                       value="{{ old('editing_ticket_type_id') == $tipe->id ? old('sisa', $tipe->sisa) : $tipe->sisa }}"
                                       required>

                            </div>

                        </div>

                        <button type="submit"
                                class="btn btn-primary mt-3">
                            <i class="bi bi-check-lg me-1"></i>
                            Simpan Perubahan
                        </button>

                    </form>

                </div>

                <div class="card-footer">

                    <form action="{{ route('jenis-tiket.destroy', $tipe) }}"
                          method="POST"
                          onsubmit="return confirm('Hapus jenis tiket ini?')">

                        @csrf
                        @method('DELETE')

                        <button type="submit"
                                class="btn btn-sm btn-outline-danger">

                            <i class="bi bi-trash me-1"></i>
                            Hapus Kategori

                        </button>

                    </form>

                </div>

            </div>

        @empty

            <div class="card">

                <div class="table-empty">

                    <i class="bi bi-ticket-perforated"></i>

                    <h3>Belum ada kategori tiket</h3>

                    <p>
                        Tambahkan minimal satu jenis tiket
                        agar konser bisa dipesan.
                    </p>

                </div>

            </div>

        @endforelse

    </div>

    <div class="col-xl-5">

        <div class="card">

            <div class="card-header">

                <i class="bi bi-plus-circle text-primary me-2"></i>
                Tambah Kategori Tiket

            </div>

            <div class="card-body">

                <form action="{{ route('jenis-tiket.store', $konser) }}"
                      method="POST">

                    @csrf

                    <div class="mb-3">

                        <label for="nama" class="form-label">
                            Nama Kategori
                        </label>

                        <input type="text"
                               name="nama"
                               id="nama"
                               class="form-control @error('nama') is-invalid @enderror"
                               value="{{ old('editing_ticket_type_id') ? '' : old('nama') }}"
                               placeholder="Contoh: VIP"
                               required
                               maxlength="100">

                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                    </div>

                    <div class="mb-3">

                        <label for="harga" class="form-label">
                            Harga (Rp)
                        </label>

                        <input type="number"
                               name="harga"
                               id="harga"
                               class="form-control @error('harga') is-invalid @enderror"
                               min="0"
                               value="{{ old('editing_ticket_type_id') ? '' : old('harga') }}"
                               placeholder="250000"
                               required>

                        @error('harga')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                    </div>

                    <div class="mb-4">

                        <label for="sisa" class="form-label">
                            Jumlah Tiket
                        </label>

                        <input type="number"
                               name="sisa"
                               id="sisa"
                               class="form-control @error('sisa') is-invalid @enderror"
                               min="0"
                               value="{{ old('editing_ticket_type_id') ? '' : old('sisa') }}"
                               placeholder="100"
                               required>

                        @error('sisa')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                    </div>

                    <button type="submit" class="btn btn-primary w-100">

                        <i class="bi bi-plus-lg me-1"></i>
                        Tambah Kategori

                    </button>

                </form>

            </div>

        </div>

    </div>

</div>

@endsection
