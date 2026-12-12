@php
    $user = auth()->user();
    $brand = config('app.name') === 'Laravel' ? 'Dhafin Laundry' : config('app.name');

    $icon = [
        'dash' =>
            '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'pesanan' =>
            '<path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/>',
        'users' =>
            '<path d="M17 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M10 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM21 20v-2a4 4 0 0 0-3-3.87M16 2.13a4 4 0 0 1 0 7.75"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'pesan' => '<path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'truk' =>
            '<path d="M1 3h13v13H1z"/><path d="M14 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="17.5" cy="18.5" r="2.5"/>',
        'home' => '<path d="M3 10l9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
    ];
    $svg = fn(
        $k,
    ) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' .
        $icon[$k] .
        '</svg>';

    // [label, nama route, pola route aktif, ikon]
    // Item yang route-nya belum ada otomatis tampil nonaktif ("Segera") dan menyala sendiri begitu route-nya dibuat.
    $menuAdmin = [
        ['Dashboard', 'admin.dashboard', 'admin.dashboard', 'dash'],
        ['Data Pesanan', 'pelanggan.index', 'pelanggan.*', 'pesanan'],
        ['Antar/Jemput', 'antar-jemput.index', 'antar-jemput.*', 'truk'],
        ['Data Pelanggan', 'akun-pelanggan.index', 'akun-pelanggan.*', 'users'],
        ['Data User', 'user.index', 'user.*', 'user'],
        ['Pertanyaan / Pesan', 'pertanyaan.index', 'pertanyaan.*', 'pesan'],
    ];
@endphp

<style>
    .lw-usercard {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .lw-usercard>span:last-child {
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 4px;
        min-height: 44px;
    }

    .lw-usercard strong {
        display: block;
        line-height: 1.2;
        margin: 0;
    }

    .lw-usercard small {
        display: block;
        line-height: 1.2;
        margin: 0;
    }

    .lw-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
</style>

<aside id="sidebarMenu" class="lw-sidebar" aria-label="Navigasi dashboard">
    <a href="{{ $user->homeUrl() }}" class="lw-brand">
        <span class="lw-brand__mark">
            <svg width="40" height="40" viewBox="0 0 40 40" aria-hidden="true">
                <rect width="40" height="40" rx="12" fill="#fff" />
                <path d="M20 8c5 6.5 8 10 8 14a8 8 0 0 1-16 0c0-4 3-7.5 8-14Z" fill="#1E3A8A" />
                <circle cx="26.5" cy="12" r="3.2" fill="#F59E0B" />
                <path d="M15.5 23a4.5 4.5 0 0 0 4 3.8" stroke="#fff" stroke-width="2" stroke-linecap="round"
                    fill="none" />
            </svg>
        </span>
        <span class="lw-brand__name">{{ $brand }}<small>LAUNDRY EXPRESS</small></span>
    </a>

    <div class="lw-nav-label">Menu</div>
    <ul class="lw-nav">
        @if ($user->isAdmin())
            @foreach ($menuAdmin as [$label, $rute, $pola, $ikon])
                <li>
                    @if (\Illuminate\Support\Facades\Route::has($rute))
                        <a href="{{ route($rute) }}" class="{{ request()->routeIs($pola) ? 'is-active' : '' }}"
                            @if (request()->routeIs($pola)) aria-current="page" @endif>{!! $svg($ikon) !!}
                            {{ $label }}</a>
                    @else
                        <span class="is-disabled" aria-disabled="true">{!! $svg($ikon) !!} {{ $label }} <em
                                class="lw-soon">Segera</em></span>
                    @endif
                </li>
            @endforeach
        @else
            {{-- Halaman pesanan pelanggan memakai layout yang sama; menu admin tidak pernah tampil di sini. --}}
            <li><a href="{{ route('portal.dashboard') }}">{!! $svg('dash') !!} Dashboard</a></li>
            <li><a href="{{ route('pesanan.create') }}"
                    class="{{ request()->routeIs('pesanan.create') ? 'is-active' : '' }}">{!! $svg('plus') !!} Buat
                    Pesanan</a></li>
            <li><a href="{{ route('pesanan.index') }}"
                    class="{{ request()->routeIs('pesanan.index') ? 'is-active' : '' }}">{!! $svg('list') !!}
                    Pesanan Saya</a></li>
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
            <button type="submit" class="lw-logout">Keluar</button>
        </form>
    </div>
</aside>
