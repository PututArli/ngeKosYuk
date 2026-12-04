<nav class="nk-navbar">
    <div class="container py-2">
        <div class="nk-navbar-row">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <a class="nk-brand flex-shrink-0" href="{{ route('pemilik.dashboard') }}">
                    <img src="{{ asset('images/logo/logo-ngekosyuk.jpeg') }}"
                         alt="Logo ngeKosYuk"
                         width="34"
                         height="34"
                         class="nk-brand-logo">
                    <span>ngeKosYuk</span>
                    <span class="nk-brand-role">Pemilik</span>
                </a>

                <ul class="nk-nav-list d-none d-md-flex">
                    <li>
                        <a class="nk-nav-link {{ request()->routeIs('pemilik.dashboard') ? 'active' : '' }}"
                           href="{{ route('pemilik.dashboard') }}">
                            Ringkasan
                        </a>
                    </li>
                    <li>
                        <a class="nk-nav-link {{ request()->routeIs('pemilik.kelola-kos.*') ? 'active' : '' }}"
                           href="{{ route('pemilik.kelola-kos.index') }}">
                            Kelola Kos
                        </a>
                    </li>
                    <li>
                        <a class="nk-nav-link {{ request()->routeIs('pemilik.kelola-kamar.*') ? 'active' : '' }}"
                           href="{{ route('pemilik.kelola-kamar.index') }}">
                            Kelola Kamar
                        </a>
                    </li>
                    <li>
                        <a class="nk-nav-link {{ request()->routeIs('pemilik.penyewaan.*') ? 'active' : '' }}"
                           href="{{ route('pemilik.penyewaan.index') }}">
                            Penyewaan
                        </a>
                    </li>
                    <li>
                        <a class="nk-nav-link {{ request()->routeIs('pemilik.pembayaran.*') ? 'active' : '' }}"
                           href="{{ route('pemilik.pembayaran.index') }}">
                            Pembayaran
                        </a>
                    </li>
                    <li>
                        <a class="nk-nav-link {{ request()->routeIs('pemilik.ulasan.*') ? 'active' : '' }}"
                           href="{{ route('pemilik.ulasan.index') }}">
                            Ulasan Kos
                        </a>
                    </li>
                </ul>
            </div>

            <div class="nk-navbar-actions">
                @include('partials.theme-toggle')
                @include('partials.user-profile-button')
                <form action="{{ url('/logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn-nk-secondary py-1 px-3 small">
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        {{-- Mobile Nav Strip --}}
        <ul class="nk-nav-list d-flex d-md-none w-100 mt-2 pt-2 border-top overflow-auto">
            <li>
                <a class="nk-nav-link {{ request()->routeIs('pemilik.dashboard') ? 'active' : '' }}"
                   href="{{ route('pemilik.dashboard') }}">Ringkasan</a>
            </li>
            <li>
                <a class="nk-nav-link {{ request()->routeIs('pemilik.kelola-kos.*') ? 'active' : '' }}"
                   href="{{ route('pemilik.kelola-kos.index') }}">Kelola Kos</a>
            </li>
            <li>
                <a class="nk-nav-link {{ request()->routeIs('pemilik.kelola-kamar.*') ? 'active' : '' }}"
                   href="{{ route('pemilik.kelola-kamar.index') }}">Kelola Kamar</a>
            </li>
            <li>
                <a class="nk-nav-link {{ request()->routeIs('pemilik.penyewaan.*') ? 'active' : '' }}"
                   href="{{ route('pemilik.penyewaan.index') }}">Penyewaan</a>
            </li>
            <li>
                <a class="nk-nav-link {{ request()->routeIs('pemilik.pembayaran.*') ? 'active' : '' }}"
                   href="{{ route('pemilik.pembayaran.index') }}">Pembayaran</a>
            </li>
            <li>
                <a class="nk-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}"
                   href="{{ route('profile.edit') }}">Profil Saya</a>
            </li>
        </ul>
    </div>
</nav>
