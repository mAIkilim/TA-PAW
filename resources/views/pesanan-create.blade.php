
@extends('layouts.main')

@section('title', 'Pesan Tiket')

@section('content')

<a href="{{ route('konser.detail', ['id' => $konser->id]) }}"
   class="btn btn-outline-secondary mb-4">

    <i class="bi bi-arrow-left me-1"></i>
    Kembali ke detail konser

</a>

<div class="page-heading">

    <div>
        <div class="page-eyebrow">Reservation</div>
        <h1>Pesan Tiket</h1>
        <p>Lengkapi informasi untuk memesan tiket konser.</p>
    </div>

</div>

<div class="row g-4">

    <div class="col-lg-5">

        <div class="event-banner mb-4">

            <div class="event-banner-content">

                <div class="dashboard-eyebrow">
                    TIKETWAR / LIVE
                </div>

                <h2>{{ $konser->nama }}</h2>

                <p class="mb-2">
                    <i class="bi bi-geo-alt me-1"></i>
                    {{ $konser->kota }}
                </p>

                <p class="mb-0">
                    <i class="bi bi-calendar-event me-1"></i>
                    {{ date('d-m-Y', strtotime($konser->tanggal)) }}
                </p>

            </div>

        </div>

        <div class="card">

            <div class="card-body">

                <h2 class="h5">Informasi Pemesanan</h2>

                <div class="detail-info-row">

                    <span>Maksimal pembelian</span>

                    <strong>
                        {{ config('tiketwar.batas_pembelian_per_pesanan') }}
                        tiket
                    </strong>

                </div>

                <p class="text-muted small mb-0 mt-3">
                    Harga satuan dan total pesanan akan
                    dihitung dan divalidasi oleh server.
                </p>

            </div>

        </div>

    </div>

    <div class="col-lg-7">

        <div class="card">

            <div class="card-header">
                <i class="bi bi-ticket-detailed text-primary me-2"></i>
                Informasi Pemesan
            </div>

            <div class="card-body">

                @if ($daftarTipe->isEmpty())

                    <div class="alert alert-warning mb-0">
                        Konser ini belum memiliki jenis tiket.
                    </div>

                @elseif (!$daftarTipe->contains(fn ($tipe) => $tipe->sisa > 0))

                    <div class="alert alert-warning mb-0">
                        Seluruh tiket konser ini telah habis.
                    </div>

                @else

                    <form action="{{ route('pesanan.store', $konser) }}"
                          method="POST"
                          id="bookingForm">

                        @csrf
                        <input type="hidden" name="action_key" value="{{ old('action_key', $actionKey) }}">
                        @error('action_key')
                            <div class="alert alert-danger" role="alert">{{ $message }}</div>
                        @enderror

                        <div class="mb-3">

                            <label for="ticket_type_id" class="form-label">
                                Jenis Tiket
                            </label>

                            <select name="ticket_type_id"
                                    id="ticket_type_id"
                                    class="form-select @error('ticket_type_id') is-invalid @enderror"
                                    required>

                                <option value="" disabled
                                    @selected(!old('ticket_type_id'))>
                                    Pilih kategori tiket
                                </option>

                                @foreach ($daftarTipe as $tipe)

                                    <option value="{{ $tipe->id }}"
                                            data-harga="{{ $tipe->harga }}"
                                            data-stok="{{ $tipe->sisa }}"
                                            @selected(old('ticket_type_id') == $tipe->id)
                                            @disabled($tipe->sisa < 1)>

                                        {{ $tipe->nama }} -
                                        Rp{{ number_format($tipe->harga, 0, ',', '.') }}
                                        (sisa {{ $tipe->sisa }})

                                    </option>

                                @endforeach

                            </select>

                            @error('ticket_type_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                        </div>

                        <div class="mb-3">

                            <label for="nama_pemesan" class="form-label">
                                Nama Lengkap
                            </label>

                            <input type="text"
                                   name="nama_pemesan"
                                   id="nama_pemesan"
                                   class="form-control @error('nama_pemesan') is-invalid @enderror"
                                   value="{{ old('nama_pemesan') }}"
                                   placeholder="Masukkan nama lengkap"
                                   autocomplete="name"
                                   required>

                            @error('nama_pemesan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                        </div>

                        <div class="mb-3">

                            <label for="email" class="form-label">
                                Email
                            </label>

                            <input type="email"
                                   name="email"
                                   id="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email') }}"
                                   placeholder="nama@email.com"
                                   autocomplete="email"
                                   required>

                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                        </div>

                        <div class="mb-4">

                            <label for="jumlah" class="form-label">
                                Jumlah Tiket
                            </label>

                            <input type="number"
                                   name="jumlah"
                                   id="jumlah"
                                   min="1"
                                   max="{{ config('tiketwar.batas_pembelian_per_pesanan') }}"
                                   class="form-control @error('jumlah') is-invalid @enderror"
                                   value="{{ old('jumlah', 1) }}"
                                   required>

                            @error('jumlah')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <div class="form-text">

                                Maksimal
                                {{ config('tiketwar.batas_pembelian_per_pesanan') }}
                                tiket per pesanan.

                            </div>

                        </div>

                        <div class="booking-summary-box mb-4">

                            <h3 class="h6 mb-3">
                                Ringkasan Pemesanan
                            </h3>

                            <div class="detail-info-row">
                                <span>Harga satuan</span>
                                <strong id="hargaSatuan">Rp0</strong>
                            </div>

                            <div class="detail-info-row">
                                <span>Jumlah tiket</span>
                                <strong id="jumlahRingkasan">1</strong>
                            </div>

                            <div class="booking-total">

                                <span>Estimasi total</span>

                                <strong id="estimasiTotal">
                                    Rp0
                                </strong>

                            </div>

                        </div>

                        <button type="submit"
                                id="bookingSubmit"
                                class="btn btn-primary w-100">

                            Pesan Sekarang
                            <i class="bi bi-arrow-right ms-2"></i>

                        </button>

                    </form>

                @endif

            </div>

        </div>

    </div>

</div>

@endsection

@push('scripts')

<script>
    const bookingForm = document.getElementById('bookingForm');

    if (bookingForm) {

        const jenis = document.getElementById('ticket_type_id');
        const jumlah = document.getElementById('jumlah');
        const tombol = document.getElementById('bookingSubmit');

        const batas = Number(jumlah.max);

        const formatRupiah = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        });

        function updateRingkasan() {

            const pilihan = jenis.options[jenis.selectedIndex];

            const harga = Number(pilihan?.dataset.harga || 0);

            const stok = Number(pilihan?.dataset.stok || 0);

            const maksimal = Math.min(batas, stok);

            jumlah.max = maksimal > 0 ? maksimal : batas;

            const qty = Math.max(0, Number(jumlah.value) || 0);

            document.getElementById('hargaSatuan').textContent =
                formatRupiah.format(harga);

            document.getElementById('jumlahRingkasan').textContent =
                qty;

            document.getElementById('estimasiTotal').textContent =
                formatRupiah.format(harga * qty);

        }

        jenis.addEventListener('change', updateRingkasan);

        jumlah.addEventListener('input', updateRingkasan);

        bookingForm.addEventListener('submit', function () {

            tombol.disabled = true;

            tombol.textContent = 'Memproses pesanan...';

        });

        updateRingkasan();

        window.addEventListener('pageshow', function () {

            tombol.disabled = false;

            tombol.innerHTML =
                'Pesan Sekarang <i class="bi bi-arrow-right ms-2"></i>';

        });

    }
</script>

@endpush
