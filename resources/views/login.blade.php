
@extends('layouts.main')

@section('title', 'Login Admin')

@section('content')

<div class="login-page">

    <div class="login-card">

        <div class="login-title">

            <div class="login-icon">
                <i class="bi bi-shield-lock"></i>
            </div>

            <div class="page-eyebrow">
                Admin Access
            </div>

            <h1>Selamat datang</h1>

            <p>
                Masuk untuk mengelola TiketWar.
            </p>

        </div>

        <form action="{{ route('login.proses') }}" method="POST">

            @csrf

            <div class="mb-3">

                <label for="email" class="form-label">
                    Email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="form-control @error('email') is-invalid @enderror"
                    placeholder="Masukkan email admin"
                    autocomplete="username"
                    required
                    autofocus
                >

                @error('email')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror

            </div>

            <div class="mb-4">

                <label for="password" class="form-label">
                    Kata sandi
                </label>

                <div class="input-group">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Masukkan kata sandi"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        id="togglePassword"
                        aria-label="Tampilkan kata sandi">

                        <i class="bi bi-eye" id="passwordIcon"></i>

                    </button>

                    @error('password')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>

            <button type="submit" class="btn btn-primary w-100">

                Masuk ke Admin Panel
                <i class="bi bi-arrow-right ms-2"></i>

            </button>

        </form>

        <div class="login-note">

            <i class="bi bi-lock me-1"></i>
            Khusus administrator TiketWar.

        </div>

        <div class="text-center mt-3">

            <a href="{{ route('home') }}" class="small">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali ke beranda
            </a>

        </div>

    </div>

</div>

@endsection

@push('scripts')
<script>
    document.getElementById('togglePassword')
        .addEventListener('click', function () {

            const password = document.getElementById('password');
            const icon = document.getElementById('passwordIcon');

            const visible = password.type === 'password';

            password.type = visible ? 'text' : 'password';

            icon.className = visible
                ? 'bi bi-eye-slash'
                : 'bi bi-eye';

            this.setAttribute(
                'aria-label',
                visible
                    ? 'Sembunyikan kata sandi'
                    : 'Tampilkan kata sandi'
            );

        });
</script>
@endpush
