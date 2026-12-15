
<div class="mb-4">

    <label for="nama" class="form-label">
        Nama Promotor
    </label>

    <input type="text"
           name="nama"
           id="nama"
           class="form-control @error('nama') is-invalid @enderror"
           value="{{ old('nama', $promotor->nama ?? '') }}"
           placeholder="Masukkan nama promotor">

    @error('nama')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror

</div>

<div class="mb-3">

    <label for="kontak" class="form-label">
        Informasi Kontak
    </label>

    <input type="text"
           name="kontak"
           id="kontak"
           class="form-control @error('kontak') is-invalid @enderror"
           value="{{ old('kontak', $promotor->kontak ?? '') }}"
           placeholder="Email atau nomor telepon">

    @error('kontak')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror

    <div class="form-text">
        Masukkan kontak penyelenggara yang dapat dihubungi.
    </div>

</div>
