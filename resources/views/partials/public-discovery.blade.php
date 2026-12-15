<div data-discovery data-api-url="{{ route('api.konser.index') }}" data-detail-base="{{ url('/konser') }}">
    @unless ($catalogueOnly ?? false)
        <section class="discovery-hero" aria-labelledby="discovery-title">
            <div class="venue-backdrop" aria-hidden="true"></div>
            <p class="discovery-eyebrow">SATU TIKET, RIBUAN CERITA</p>
            <h1 id="discovery-title">Rasakan musiknya.<br class="mobile-break"> <span>Hidupkan momennya.</span></h1>
            <form class="discovery-search" data-discovery-search action="{{ route('konser.index') }}" method="GET">
                <i class="bi bi-search" aria-hidden="true"></i><input type="search" name="q" aria-label="Cari konser atau kota" placeholder="Cari konser atau kota favoritmu" value="{{ request('q') }}"><button type="submit" aria-label="Cari konser"><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>
            <nav class="discovery-shortcuts" aria-label="Pintasan pelanggan">
                <a href="#daftar-konser"><span><i class="bi bi-music-note-beamed" aria-hidden="true"></i></span>Konser</a>
                <a href="#pilihan"><span><i class="bi bi-calendar-event" aria-hidden="true"></i></span>Sorotan</a>
                <a href="{{ route('pesanan.cek') }}"><span><i class="bi bi-ticket-perforated" aria-hidden="true"></i></span>Pesanan</a>
                <a href="#cara-pesan"><span><i class="bi bi-question-circle" aria-hidden="true"></i></span>Cara pesan</a>
            </nav>
        </section>
        <section id="pilihan" class="promotion-grid" aria-label="Sorotan TiketWar">
            <a class="promotion-card promotion-live" href="#daftar-konser"><span class="promotion-kicker">THE LIVE EXPERIENCE</span><strong>Dekat dengan musik.<br>Lebih dekat dengan idolamu.</strong><span class="promotion-link">Temukan konser<i class="bi bi-arrow-right" aria-hidden="true"></i></span><span class="promo-orbit" aria-hidden="true"></span></a>
            <a class="promotion-card promotion-ticket" href="#daftar-konser"><span class="promotion-kicker">YOUR SEAT IS WAITING</span><strong>Pilih kategorinya.<br>Amankan tiketmu.</strong><span class="promotion-link">Pilih tiket<i class="bi bi-arrow-right" aria-hidden="true"></i></span><span class="promo-ticket-art" aria-hidden="true"><i class="bi bi-ticket-perforated"></i><small>ADMIT ONE</small></span></a>
            <a class="promotion-card promotion-order" href="{{ route('pesanan.cek') }}"><span class="promotion-kicker">READY FOR THE SHOW?</span><strong>Sudah pesan?<br>Cek status tiketmu di sini.</strong><span class="promotion-link">Cek pesanan<i class="bi bi-arrow-right" aria-hidden="true"></i></span><span class="promo-waves" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span></a>
        </section>
    @endunless
    <section id="daftar-konser" class="concert-catalogue {{ ($catalogueOnly ?? false) ? 'standalone-catalogue' : '' }}" aria-labelledby="catalogue-title">
        <div class="catalogue-heading"><div><p class="discovery-eyebrow">TEMUKAN PANGGUNGMU</p><h2 id="catalogue-title">{{ ($catalogueOnly ?? false) ? 'Jelajahi konser' : 'Konser pilihan untukmu' }}</h2></div><button type="button" class="pill-link" data-reset-filters>Lihat semua<i class="bi bi-arrow-right" aria-hidden="true"></i></button></div>
        <div class="catalogue-toolbar">
            <div class="catalogue-tabs" role="group" aria-label="Filter ketersediaan"><button type="button" data-stock="semua" aria-pressed="true" class="active">Semua konser</button><button type="button" data-stock="tersedia" aria-pressed="false">Tiket tersedia</button><button type="button" data-stock="habis" aria-pressed="false">Tiket habis</button></div>
            <div class="catalogue-controls">
                <label class="catalogue-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-catalogue-query aria-label="Cari di daftar konser" placeholder="Cari konser" value="{{ request('q') }}"></label>
                <select data-sort aria-label="Urutkan konser"><option value="tanggal">Tanggal terdekat</option><option value="nama">Nama: A–Z</option><option value="harga">Harga terendah</option></select>
                <div class="view-switch" role="group" aria-label="Tampilan konser"><button type="button" data-view="grid" aria-pressed="true" aria-label="Tampilan grid"><i class="bi bi-grid" aria-hidden="true"></i></button><button type="button" data-view="list" aria-pressed="false" aria-label="Tampilan daftar"><i class="bi bi-list-ul" aria-hidden="true"></i></button></div>
            </div>
        </div>
        <p class="catalogue-count" data-results-count role="status">Memuat konser...</p>
        <div class="poster-grid skeleton-grid" data-loading aria-hidden="true"><div class="discovery-skeleton"></div><div class="discovery-skeleton"></div><div class="discovery-skeleton"></div><div class="discovery-skeleton"></div></div>
        <div class="poster-grid" data-results hidden></div>
        <div class="empty-state" data-empty hidden><i class="bi bi-music-note-list" aria-hidden="true"></i><h3>Konser tidak ditemukan</h3><p>Coba kota, kata kunci, atau pilihan tiket lainnya.</p><button type="button" class="btn btn-primary" data-reset-filters>Reset filter</button></div>
        <div class="alert alert-danger" data-error hidden role="alert"><h3>Konser belum dapat dimuat</h3><p data-error-message></p><button type="button" class="btn btn-primary" data-retry>Coba lagi</button></div>
        <noscript><div class="alert alert-info">Aktifkan JavaScript untuk mencari dan melihat katalog konser.</div></noscript>
    </section>
    @unless ($catalogueOnly ?? false)
        <section class="booking-feature" aria-labelledby="feature-title"><div><p class="discovery-eyebrow">DARI LAYAR KE DEPAN PANGGUNG</p><h2 id="feature-title">Momen terbaik<br>dimulai dari satu tiket.</h2><p>Temukan konser, pilih kategori yang pas, dan bersiap menikmati pertunjukan favoritmu.</p><a class="tombol" href="#daftar-konser">Jelajahi konser<i class="bi bi-arrow-right" aria-hidden="true"></i></a></div><div class="feature-ticket" aria-hidden="true"><i class="bi bi-ticket-perforated"></i><span>TIKETWAR / LIVE</span><strong>SEE YOU<br>AT THE SHOW.</strong><span class="ticket-perforation"></span></div></section>
        <section id="cara-pesan" class="how-to-book" aria-labelledby="how-title"><h2 id="how-title">Siap untuk konser berikutnya?</h2><div class="how-grid">
            <article><span class="how-number">01</span><i class="bi bi-music-note-beamed" aria-hidden="true"></i><h3>Temukan konsermu</h3><p>Cari konser berdasarkan nama atau kota favoritmu.</p></article>
            <article><span class="how-number">02</span><i class="bi bi-ticket-perforated" aria-hidden="true"></i><h3>Pilih kategori tiket</h3><p>Lihat harga dan ketersediaan, lalu isi data pemesan.</p></article>
            <article><span class="how-number">03</span><i class="bi bi-calendar-check" aria-hidden="true"></i><h3>Simpan kode pesanan</h3><p>Gunakan kode pesanan untuk memantau status pembayaran.</p></article>
        </div></section>
    @endunless
    <template data-poster-template>
        <article class="event-card"><a class="event-poster"><span class="poster-ribbon"></span><span class="poster-photo-note">Foto ilustrasi</span><span class="poster-number"></span><div class="poster-heading"><span>TIKETWAR PRESENTS</span><strong></strong><small></small></div><div class="poster-stage" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><span class="poster-bottom"><span data-poster-date></span><span>LIVE / ON STAGE</span></span><span class="poster-action">Lihat detail konser<i class="bi bi-arrow-right" aria-hidden="true"></i></span></a><div class="event-card-info"><h3><a></a></h3><p><i class="bi bi-geo-alt" aria-hidden="true"></i><span data-city></span><span>&middot;</span><span data-date></span></p><div class="event-card-price"><span>Mulai dari<strong></strong></span><a><i class="bi bi-arrow-right" aria-hidden="true"></i></a></div></div></article>
    </template>
</div>
