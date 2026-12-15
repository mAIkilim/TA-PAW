<aside class="admin-sidebar" id="adminSidebar">

    <a href="{{ route('home') }}" class="sidebar-brand">
        <span class="sidebar-brand-icon">
            <i class="bi bi-ticket-perforated"></i>
        </span>

        <span>
            TiketWar<span class="brand-accent">.</span>
        </span>
    </a>

    <div class="sidebar-label">Overview</div>

    <nav class="sidebar-nav" aria-label="Overview">

        <a href="{{ route('home') }}"
            class="sidebar-link {{ request()->routeIs('home') ? 'active' : '' }}">
            <i class="bi bi-grid"></i>
            <span>Dashboard</span>
        </a>

    </nav>

    <div class="sidebar-label">Management</div>

    <nav class="sidebar-nav" aria-label="Management">

        <a href="{{ route('konser.index') }}"
            class="sidebar-link {{ request()->routeIs('konser.*', 'jenis-tiket.*') ? 'active' : '' }}">
            <i class="bi bi-music-note-beamed"></i>
            <span>Kelola Konser</span>
        </a>

        <a href="{{ route('promotor.index') }}"
            class="sidebar-link {{ request()->routeIs('promotor.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i>
            <span>Kelola Promotor</span>
        </a>

        <a href="{{ route('pesanan.index') }}"
            class="sidebar-link {{ request()->routeIs('pesanan.*') ? 'active' : '' }}">
            <i class="bi bi-ticket-detailed"></i>
            <span>Kelola Pesanan</span>
        </a>

        <a href="{{ route('laporan.index') }}"
            class="sidebar-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}">
            <i class="bi bi-bar-chart-line"></i>
            <span>Laporan Penjualan</span>
        </a>

    </nav>

    <nav class="sidebar-nav" aria-label="Activity history">
        <a href="{{ route('activity-logs.index') }}" class="sidebar-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}">
            <i class="bi bi-clock-history"></i><span>Log Aktivitas</span>
        </a>
    </nav>

    <div class="sidebar-label">Settings</div>

    <nav class="sidebar-nav" aria-label="Settings">

        <a href="{{ route('akun.password') }}"
            class="sidebar-link {{ request()->routeIs('akun.password*') ? 'active' : '' }}">
            <i class="bi bi-shield-lock"></i>
            <span>Ganti Kata Sandi</span>
        </a>

    </nav>

    <div class="sidebar-bottom">

        <a href="{{ config('tiketwar.customer_url') }}"
            class="sidebar-link">
            <i class="bi bi-globe"></i>
            <span>Lihat Website Pelanggan</span>
        </a>

        <div class="sidebar-label">Information</div>

        <nav class="sidebar-nav" aria-label="Information">

            <a href="{{ route('tentang') }}"
                class="sidebar-link {{ request()->routeIs('tentang') ? 'active' : '' }}">
                <i class="bi bi-info-circle"></i>
                <span>Tentang</span>
            </a>

            <a href="{{ route('kontak') }}"
                class="sidebar-link {{ request()->routeIs('kontak') ? 'active' : '' }}">
                <i class="bi bi-envelope"></i>
                <span>Kontak</span>
            </a>

        </nav>

        <hr>

        <form action="{{ route('logout') }}" method="POST">
            @csrf

            <button type="submit" class="sidebar-logout">
                <i class="bi bi-box-arrow-left"></i>
                <span>Keluar</span>
            </button>
        </form>

        <div class="sidebar-version">
            TiketWar Management System
        </div>

    </div>

</aside>