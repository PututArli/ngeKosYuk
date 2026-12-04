<nav class="nk-navbar">
    <div class="container py-2">
        <div class="nk-navbar-row">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <a class="nk-brand flex-shrink-0" href="{{ route('landing') }}">
                    <img src="{{ asset('images/logo/logo-ngekosyuk.jpeg') }}"
                         alt="Logo ngeKosYuk"
                         width="34"
                         height="34"
                         class="nk-brand-logo">
                    <span>ngeKosYuk</span>
                </a>

                <ul class="nk-nav-list d-none d-md-flex">
                    <li>
                        <a class="nk-nav-link {{ request()->routeIs('landing') ? 'active' : '' }}"
                           href="{{ route('landing') }}">
                            Beranda
                        </a>
                    </li>

                    <li>
                        <a class="nk-nav-link {{ request()->routeIs('kos.cari', 'kos.detail', 'penyewa.cari-kos', 'penyewa.detail-kos') ? 'active' : '' }}"
                           href="{{ route('kos.cari') }}">
                            Cari Kos
                        </a>
                    </li>

                    @auth
                        @if(Auth::user()->role === 'penyewa')
                            <li>
                                <a class="nk-nav-link"
                                   href="{{ url('/penyewa/riwayat-sewa') }}">
                                    Sewa Saya
                                </a>
                            </li>

                            <li>
                                <a class="nk-nav-link"
                                   href="{{ route('penyewa.pembayaran.index') }}">
                                    Pembayaran
                                </a>
                            </li>
                        @endif
                    @endauth
                </ul>
            </div>

            <div class="nk-navbar-actions">
                @include('partials.theme-toggle')
                @auth
                    @include('partials.user-profile-button')

                    <a href="{{ url(Auth::user()->dashboardPath()) }}"
                       class="btn-nk-secondary py-1 px-3 small text-decoration-none d-none d-lg-inline-flex">
                        Dashboard
                    </a>

                    <form action="{{ url('/logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn-nk-secondary py-1 px-3 small">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                       class="btn-nk-secondary py-1 px-3 small text-decoration-none">
                        Masuk
                    </a>

                    <a href="{{ url('/register') }}"
                       class="btn-nk-primary py-1 px-3 small text-decoration-none">
                        Daftar
                    </a>
                @endauth
            </div>
        </div>

        {{-- Mobile Nav --}}
        <ul class="nk-nav-list d-flex d-md-none w-100 mt-2 pt-2 border-top overflow-auto">
            <li>
                <a class="nk-nav-link {{ request()->routeIs('landing') ? 'active' : '' }}"
                   href="{{ route('landing') }}">Beranda</a>
            </li>
            <li>
                <a class="nk-nav-link {{ request()->routeIs('kos.cari', 'kos.detail') ? 'active' : '' }}"
                   href="{{ route('kos.cari') }}">Cari Kos</a>
            </li>
        </ul>
    </div>
</nav>