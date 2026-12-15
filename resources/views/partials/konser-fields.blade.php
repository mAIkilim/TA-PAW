
<div class="form-section-title">
    Informasi utama
</div>

<div class="row g-3 mb-4">

    <div class="col-md-6">

        <label for="nama" class="form-label">
            Nama Konser
        </label>

        <input type="text"
               name="nama"
               id="nama"
               class="form-control @error('nama') is-invalid @enderror"
               value="{{ old('nama', $konser->nama ?? '') }}"
               placeholder="Masukkan nama konser">

        @error('nama')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror

    </div>

    <div class="col-md-6">

        <label for="promotor_id" class="form-label">
            Promotor
        </label>

        <select name="promotor_id"
                id="promotor_id"
                class="form-select @error('promotor_id') is-invalid @enderror">

            <option value="">Pilih promotor</option>

            @foreach ($daftarPromotor as $promotor)
                <option value="{{ $promotor->id }}"
                    @selected(old('promotor_id', $konser->promotor_id ?? '') == $promotor->id)>
                    {{ $promotor->nama }}
                </option>
            @endforeach

        </select>

        @error('promotor_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror

    </div>

    <div class="col-md-6">

        <label for="kota" class="form-label">
            Kota
        </label>

        <input type="text"
               name="kota"
               id="kota"
               class="form-control @error('kota') is-invalid @enderror"
               value="{{ old('kota', $konser->kota ?? '') }}"
               placeholder="Contoh: Yogyakarta">

        @error('kota')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror

    </div>

    <div class="col-md-6">

        <label for="tanggal" class="form-label">
            Tanggal Konser
        </label>

        <input type="date"
               name="tanggal"
               id="tanggal"
               class="form-control @error('tanggal') is-invalid @enderror"
               value="{{ old('tanggal', $konser->tanggal ?? '') }}">

        @error('tanggal')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror

    </div>

</div>

<hr class="section-divider">

<div class="form-section-title">
    Harga dan ketersediaan
</div>

<div class="row g-3 mb-4">

    <div class="col-md-6">

        <label for="harga" class="form-label">
            Harga Dasar
        </label>

        <div class="input-group">

            <span class="input-group-text">Rp</span>

            <input type="number"
                   min="0"
                   name="harga"
                   id="harga"
                   class="form-control @error('harga') is-invalid @enderror"
                   value="{{ old('harga', $konser->harga ?? '') }}"
                   placeholder="250000">

            @error('harga')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

        </div>

    </div>

    <div class="col-md-6">

        <label class="form-label">
            Ketersediaan Tiket
        </label>

        <div class="field-note">
            <i class="bi bi-ticket-perforated me-2"></i>
            Stok diatur melalui menu Jenis Tiket.
        </div>

    </div>

</div>

<hr class="section-divider">

<div class="form-section-title">
    Informasi tambahan
</div>

<div class="mb-3">

    <label for="deskripsi" class="form-label">
        Deskripsi Konser
        <span class="text-muted fw-normal">(opsional)</span>
    </label>

    <textarea name="deskripsi"
              id="deskripsi"
              rows="5"
              placeholder="Tuliskan informasi mengenai konser..."
              class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $konser->deskripsi ?? '') }}</textarea>

    @error('deskripsi')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror

</div>
