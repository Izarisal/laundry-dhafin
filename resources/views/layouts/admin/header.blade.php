@php $u = auth()->user(); @endphp
<header class="lw-topbar">
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="lw-burger" data-lw-nav-toggle aria-label="Buka menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <h1 class="lw-topbar__title">@yield('title', 'Dashboard')</h1>
    </div>

    <div class="dropdown">
        <a class="d-flex align-items-center gap-2 text-decoration-none" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="lw-chip {{ $u->isAdmin() ? 'lw-chip--admin' : 'lw-chip--pelanggan' }} d-none d-sm-inline-flex">{{ $u->role }}</span>
            <span class="lw-avatar">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
        </a>
        <div class="dropdown-menu dropdown-menu-end mt-2">
            <div class="px-3 py-2">
                <div class="fw-bold">{{ $u->name }}</div>
                <div class="small text-muted">{{ $u->email }}</div>
            </div>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="{{ url('/home') }}">🏠 Lihat landing page</a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="dropdown-item fw-bold text-danger">Keluar</button>
            </form>
        </div>
    </div>
</header>
