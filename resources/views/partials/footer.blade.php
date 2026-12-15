
<footer class="public-footer">
    <div class="container">
        <div class="row align-items-center g-4">

            <div class="col-md-6">

                <div class="footer-brand">
                    TiketWar<span class="brand-accent">.</span>
                </div>

                <p class="mb-1">
                    Platform pemesanan tiket konser.
                </p>

                <small>
                    &copy; {{ date('Y') }} TiketWar.
                    All rights reserved.
                </small>

            </div>

            <div class="col-md-6">

                <div class="footer-links">

                    <a href="{{ route('konser.index') }}">
                        Jelajahi Konser
                    </a>

                    <a href="{{ route('tentang') }}">
                        Tentang
                    </a>

                    <a href="{{ route('kontak') }}">
                        Kontak
                    </a>

                </div>

            </div>

        </div>
    </div>
</footer>
