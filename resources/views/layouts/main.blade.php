
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') - TiketWar</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    @guest
        <link rel="stylesheet" href="{{ asset('css/discovery.css') }}">
        <script src="{{ asset('js/discovery.js') }}" defer></script>
    @endguest
</head>

<body>
<a class="skip-link" href="#main-content">Lewati ke konten</a>

@auth
    <div class="admin-shell">

        @include('partials.sidebar')

        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <div class="admin-main">

            <header class="admin-topbar">
                <div class="d-flex align-items-center gap-3">

                    <button type="button"
                            class="admin-menu-toggle"
                            id="sidebarToggle"
                            aria-label="Buka menu navigasi"
                            aria-controls="adminSidebar"
                            aria-expanded="false">
                        <i class="bi bi-list"></i>
                    </button>

                    <div class="admin-topbar-title">
                        Admin Panel
                        <i class="bi bi-chevron-right mx-2"></i>
                        @yield('title', 'Beranda')
                    </div>
                </div>

                <div class="admin-profile">
                    <div class="admin-avatar">
                        <i class="bi bi-person"></i>
                    </div>

                    <div>
                        <div class="admin-profile-name">
                            {{ auth()->user()->name }}
                        </div>

                        <div class="admin-profile-role">
                            Administrator
                        </div>
                    </div>
                </div>
            </header>

            <main id="main-content" class="admin-content">

                @if (session('success'))
                    <div class="alert alert-success" role="status">
                        <i class="bi bi-check-circle me-2"></i>
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('status'))
                    <div class="alert alert-info" role="status">
                        <i class="bi bi-info-circle me-2"></i>
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-circle me-2"></i>
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')

            </main>

            <footer class="admin-footer">
                &copy; {{ date('Y') }} TiketWar.
                Admin Management System.
            </footer>

        </div>
    </div>
@else

    <div class="public-shell">
        @include('partials.navbar')

        <main id="main-content" class="container flex-grow-1 {{ request()->routeIs('home', 'konser.index') ? 'discovery-container' : 'py-4' }}">

            @if (session('success'))
                <div class="alert alert-success" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('status'))
                <div class="alert alert-info" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')

        </main>

        @include('partials.footer')
    </div>

@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const sidebar = document.getElementById('adminSidebar');
        const toggle = document.getElementById('sidebarToggle');
        const overlay = document.getElementById('sidebarOverlay');

        if (sidebar && toggle && overlay) {

            function setSidebar(open) {
                sidebar.classList.toggle('is-open', open);
                overlay.classList.toggle('is-open', open);

                toggle.setAttribute(
                    'aria-expanded',
                    String(open)
                );

                document.body.classList.toggle(
                    'sidebar-open',
                    open
                );
            }

            toggle.addEventListener('click', function () {
                setSidebar(
                    !sidebar.classList.contains('is-open')
                );
            });

            overlay.addEventListener('click', function () {
                setSidebar(false);
                toggle.focus();
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' &&
                    sidebar.classList.contains('is-open')) {
                    setSidebar(false);
                    toggle.focus();
                }
            });

            window.addEventListener('resize', function () {
                if (window.innerWidth >= 992) {
                    setSidebar(false);
                }
            });
        }

        document.querySelectorAll('table.table').forEach(function (table) {
            if (!table.closest('.table-responsive')) {
                const wrapper = document.createElement('div');
                wrapper.className = 'table-responsive';

                table.parentNode.insertBefore(wrapper, table);
                wrapper.appendChild(table);
            }
        });
    });
</script>

@stack('scripts')

</body>
</html>
