
@extends('layouts.main')

@section('title', 'Ganti Kata Sandi')

@section('content')

<div class="page-heading">

    <div>
        <div class="page-eyebrow">Account Security</div>
        <h1>Ganti Kata Sandi</h1>
        <p>Kelola keamanan akun administrator.</p>
    </div>

</div>

<div class="card editor-card security-card">

    <div class="card-header">

        <i class="bi bi-shield-lock text-primary me-2"></i>
        Keamanan Akun

    </div>

    <div class="card-body">

        <div class="security-intro mb-4">

            <div class="stat-icon">
                <i class="bi bi-shield-check"></i>
            </div>

            <h2 class="h5">Perbarui Kata Sandi</h2>

            <p class="text-muted small mb-0">
                Gunakan kata sandi yang kuat dan berbeda
                dari akun pribadi lainnya.
            </p>

        </div>

        <form action="{{ route('akun.password.update') }}"
              method="POST">

            @csrf
            @method('PUT')

            <div class="mb-3">

                <label for="current_password" class="form-label">
                    Kata Sandi Saat Ini
                </label>

                <input type="password"
                       name="current_password"
                       id="current_password"
                       class="form-control @error('current_password') is-invalid @enderror"
                       placeholder="Masukkan kata sandi saat ini"
                       autocomplete="current-password"
                       required>

                @error('current_password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            <div class="mb-3">

                <label for="password" class="form-label">
                    Kata Sandi Baru
                </label>

                <input type="password"
                       name="password"
                       id="password"
                       class="form-control @error('password') is-invalid @enderror"
                       placeholder="Masukkan kata sandi baru"
                       autocomplete="new-password"
                       required>

                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            <div class="mb-4">

                <label for="password_confirmation" class="form-label">
                    Konfirmasi Kata Sandi Baru
                </label>

                <input type="password"
                       name="password_confirmation"
                       id="password_confirmation"
                       class="form-control @error('password_confirmation') is-invalid @enderror"
                       placeholder="Ulangi kata sandi baru"
                       autocomplete="new-password"
                       required>

                @error('password_confirmation')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            <button type="submit" class="btn btn-primary w-100">

                <i class="bi bi-shield-check me-1"></i>
                Simpan Kata Sandi

            </button>

        </form>

    </div>

</div>

@endsection
