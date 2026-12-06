@php
    $user  = auth()->user();
    $brand = config('app.name') === 'Laravel' ? 'Laundry Dhafin' : config('app.name');
    $icon = [
        'dash'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10"/>',
        'list'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'users' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M10 10a4 4 0 100-8 4 4 0 000 8zM21 20v-2a4 4 0 00-3-3.87M16 2.13a4 4 0 010 7.75"/>',
        'plus'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>',
        'home'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 10l9-7 9 7v10a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z"/>',
    ];
    $svg = fn ($k) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">' . $icon[$k] . '</svg>';
@endphp

<aside id="sidebarMenu" class="lw-sidebar" aria-label="Navigasi dashboard">
    <a href="{{ route('admin.dashboard') }}" class="lw-brand">
        <span class="lw-brand__mark">🫧</span>
        <span class="lw-brand__name">{{ $brand }}<small>LAUNDRY EXPRESS</small></span>
    </a>

    <div class="lw-nav-label">Menu</div>
    <ul class="lw-nav">
        <li><a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">{!! $svg('dash') !!} Dashboard</a></li>

        @if ($user->isAdmin())
            <li><a href="{{ route('pelanggan.index') }}" class="{{ request()->routeIs('pelanggan.*') ? 'is-active' : '' }}">{!! $svg('list') !!} Data Pesanan</a></li>
            <li><a href="{{ route('user.index') }}" class="{{ request()->routeIs('user.*') ? 'is-active' : '' }}">{!! $svg('users') !!} Data User / Staff</a></li>
        @else
            <li><a href="{{ route('pesanan.create') }}" class="{{ request()->routeIs('pesanan.create') ? 'is-active' : '' }}">{!! $svg('plus') !!} Buat Pesanan</a></li>
            <li><a href="{{ route('pesanan.index') }}" class="{{ request()->routeIs('pesanan.index') ? 'is-active' : '' }}">{!! $svg('list') !!} Pesanan Saya</a></li>
        @endif
    </ul>

    <div class="lw-nav-label">Lainnya</div>
    <ul class="lw-nav">
        <li><a href="{{ url('/home') }}">{!! $svg('home') !!} Landing Page</a></li>
    </ul>

    <div class="lw-sidebar__foot">
        <div class="lw-usercard">
            <span class="lw-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span><strong>{{ $user->name }}</strong><small>{{ $user->isAdmin() ? 'Administrator' : 'Pelanggan' }}</small></span>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="lw-logout w-100" style="border:2px solid var(--lw-ink);border-radius:999px;padding:.55rem;font-weight:700;">Keluar</button>
        </form>
    </div>
</aside>
