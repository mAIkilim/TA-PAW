<header class="cinema-header">
    <div class="topbar-inner">
        <div class="header-identity">
            <a href="{{ route('home') }}" class="brand"><span class="brand-icon"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></span><span>TiketWar<span class="brand-accent">.</span></span></a>
            <form action="{{ route('konser.index') }}" method="GET" class="header-city" id="publicCityForm" data-api-url="{{ route('api.konser.index') }}">
                <i class="bi bi-geo-alt" aria-hidden="true"></i>
                <select name="kota" aria-label="Pilih kota konser" id="publicCitySelect" onchange="this.form.requestSubmit()">
                    <option value="">Semua kota</option>
                    @if (request('kota'))
                        <option value="{{ request('kota') }}" selected>{{ request('kota') }}</option>
                    @endif
                </select>
            </form>
        </div>
        <nav class="topbar-nav" aria-label="Navigasi utama">
            <a href="{{ route('home') }}#pilihan"><i class="bi bi-music-note-beamed" aria-hidden="true"></i>Sorotan</a>
            <a href="{{ route('pesanan.cek') }}">Cek Pesanan</a>
            <a href="{{ route('login') }}" class="admin-login-link">Login Admin<i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </nav>
    </div>
    @unless (request()->routeIs('home'))
        <div class="header-second-row">
            <form action="{{ route('konser.index') }}" method="GET" class="discovery-search compact-search">
                <i class="bi bi-search" aria-hidden="true"></i><input type="search" name="q" aria-label="Cari konser atau kota" placeholder="Cari konser atau kota" value="{{ request('q') }}"><button type="submit" aria-label="Cari"><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>
            <nav class="header-shortcuts" aria-label="Jelajahi TiketWar"><a href="{{ route('konser.index') }}"><i class="bi bi-music-note-beamed" aria-hidden="true"></i>Konser</a><a href="{{ route('pesanan.cek') }}"><i class="bi bi-ticket-perforated" aria-hidden="true"></i>Pesanan</a><a href="{{ route('home') }}#cara-pesan"><i class="bi bi-question-circle" aria-hidden="true"></i>Cara pesan</a></nav>
        </div>
    @endunless
</header>
<nav class="public-bottom-nav" aria-label="Navigasi mobile">
    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}"><i class="bi bi-house" aria-hidden="true"></i>Beranda</a>
    <a href="{{ route('konser.index') }}" class="{{ request()->routeIs('konser.*') ? 'active' : '' }}"><i class="bi bi-music-note-beamed" aria-hidden="true"></i>Konser</a>
    <a href="{{ route('pesanan.cek') }}"><i class="bi bi-ticket-perforated" aria-hidden="true"></i>Pesanan</a>
    <a href="{{ route('login') }}"><i class="bi bi-person-lock" aria-hidden="true"></i>Admin</a>
</nav>
