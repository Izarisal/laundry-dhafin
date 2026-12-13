@php
    use App\Models\Pelanggan;

    $brand = 'Dhafin Laundry';

    /* ====== DATA KONTEN (edit sesuai bisnis Anda) ====== */
    $alamat    = 'Jl. Perkasa No.13 A, Kelurahan Bambu Kuning, Kec. Tenayan Raya, Kota Pekanbaru, Riau 28281';
    $waNumber  = '6281234567890';      // GANTI: format internasional tanpa +
    $waDisplay = '0812-3456-7890';     // GANTI: nomor yang tampil di halaman
    $jam       = 'Setiap hari, 07.00 - 20.00 WIB';
    $waText    = rawurlencode("Halo {$brand}, saya mau tanya soal layanan laundry.");
    $gmaps = 'https://www.google.com/maps/search/?api=1&query=0.5354278,101.4744856';
    $map = ['lat' => 0.5354278, 'lng' => 101.4744856, 'km' => 1.5, 'kmLabel' => '1,5', 'nama' => $brand, 'alamat' => $alamat, 'gmaps' => $gmaps];

    $menu = [['#layanan', 'Layanan'], ['#harga', 'Harga'], ['#cara-pesan', 'Cara Pesan'], ['#contact', 'Contact Us']];

    /* Ikon garis (24x24) */
    $P = [
        'shirt'   => '<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>',
        'tag'     => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1"/>',
        'zap'     => '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
        'shoe'    => '<path d="M3 16V9l5 2 2-3 3 3 5 1.5c2 .5 3 1.5 3 3.5v1H3z"/><path d="M3 19.5h18"/>',
        'bag'     => '<path d="M8 7V6a4 4 0 0 1 8 0v1"/><rect x="4" y="7" width="16" height="14" rx="2"/><path d="M9 14h6"/>',
        'rug'     => '<path d="M4 6h16v12H4z"/><path d="M8 10h8v4H8z"/><path d="M2 9h2M2 12h2M2 15h2M20 9h2M20 12h2M20 15h2"/>',
        'bed'     => '<path d="M3 18V7M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11.5" r="1.2"/>',
        'curtain' => '<path d="M4 3h16"/><path d="M6 3c0 6-1 12-2 18h6C9 15 8 9 8 3M18 3c0 6 1 12 2 18h-6c1-6 2-12 2-18"/>',
        'truck'   => '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
        'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'wallet'  => '<path d="M3 7h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM3 7l2-3h12"/><path d="M16 14h2"/>',
        'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20v-1a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v1M17 5a3 3 0 0 1 0 6M21 20v-1a4 4 0 0 0-3-3.9"/>',
        'washer'  => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M4 8h16"/><circle cx="12" cy="14.5" r="4.5"/><path d="M7.5 5.5h.01M10 5.5h.01"/>',
        'pin'     => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'route'   => '<circle cx="6" cy="19" r="2"/><circle cx="18" cy="5" r="2"/><path d="M8 19h7a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h7"/>',
    ];
    $ic = fn ($n, $c = 'h-6 w-6') => '<svg class="' . $c . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $P[$n] . '</svg>';

    $jenisInfo = [
        'laundry kiloan'  => ['label' => 'Kiloan',  'icon' => 'shirt', 'desc' => 'Pakaian harian dicuci per kilo. Estimasi selesai 2 hari.'],
        'laundry satuan'  => ['label' => 'Satuan',  'icon' => 'tag',   'desc' => 'Item spesial seperti bed cover & gorden. Estimasi 3 hari.'],
        'laundry express' => ['label' => 'Express', 'icon' => 'zap',   'desc' => 'Pengerjaan prioritas. Cuci Aja selesai 6 jam, Cuci Gosok 24 jam (1 hari).'],
    ];

    $layanan = [
        ['Kiloan', 'shirt', 'laundry kiloan', ''],
        ['Satuan', 'tag', 'laundry satuan', ''],
        ['Express', 'zap', 'laundry express', ''],
        ['Bed Cover', 'bed', 'laundry satuan', 'Cuci bed cover'],
        ['Gorden', 'curtain', 'laundry satuan', 'Cuci gorden'],
    ];

    $keunggulan = [
        ['washer', '1 mesin untuk 1 customer', 'Cucianmu tidak dicampur dengan milik orang lain.'],
        ['users',  'Ditangani tim berpengalaman', 'Tiap jenis bahan punya perlakuan berbeda, dan timnya paham caranya.'],
        ['zap',    'Express mulai 6 jam', 'Cuci Aja selesai 6 jam, Cuci Gosok 24 jam. Untuk cucian yang dikejar waktu, tanpa mengorbankan kualitas.'],
        ['truck',  'Antar-jemput radius ' . $map['kmLabel'] . ' km', 'Kurir menjemput dan mengantar ke alamatmu di area Tenayan Raya dan sekitarnya.'],
        ['wallet', 'Bayar lewat QRIS, e-wallet, atau transfer', 'Praktis, aman, dan harganya jelas sejak awal.'],
    ];

    $langkah = [
        ['Isi reservasi', 'Isi formulir online atau chat WhatsApp kami.'],
        ['Kurir menjemput', 'Cucian dijemput ke alamatmu dalam 30 menit.'],
        ['Dicuci teliti', '1 mesin untuk 1 customer, tidak dicampur.'],
        ['Diantar ke rumah', 'Bersih, wangi, dan rapi sampai depan pintu.'],
    ];

    $isAdmin = auth()->check() && auth()->user()->isAdmin();
    $portal  = $isAdmin ? ['Dashboard Admin', route('admin.dashboard')] : ['Portal Pelanggan', route('portal.dashboard')];

    /* ====== STATE FORM (old input hanya dipakai bila form reservasi yang gagal validasi) ====== */
    $oldInput = (array) session()->getOldInput();
    $resOld   = array_key_exists('jenis_laundry', $oldInput);
    $qOld     = array_key_exists('pertanyaan', $oldInput);
    $v = fn ($k, $d = '') => $resOld ? old($k, $d) : $d;

    $startStep = 1;
    if ($resOld && $errors->hasAny(['nama', 'nomor_hp', 'alamat', 'deskripsi_layanan'])) { $startStep = 2; }
    if ($resOld && $errors->hasAny(['jenis_laundry', 'jenis_pengerjaan', 'total_kilo'])) { $startStep = 1; }

    $defaultNama = auth()->check() && ! $isAdmin ? auth()->user()->name : '';
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $brand }} - Laundry Antar-Jemput di Tenayan Raya, Pekanbaru</title>
    <meta name="description" content="{{ $brand }}: laundry kiloan, satuan & express dengan antar-jemput radius {{ $map['kmLabel'] }} km di Tenayan Raya, Pekanbaru. Reservasi online, pantau status cucian.">
    @include('partials.landing-head')
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
</head>

<body class="antialiased">

    {{-- ================= NAVBAR ================= --}}
    <header class="sticky top-0 z-40 border-b border-navy/10 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5" aria-label="{{ $brand }}">
                <svg width="38" height="38" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="12" fill="#1E3A8A"/><path d="M20 8c5 6.5 8 10 8 14a8 8 0 0 1-16 0c0-4 3-7.5 8-14Z" fill="#fff"/><circle cx="26.5" cy="12" r="3.2" fill="#F59E0B"/><path d="M15.5 23a4.5 4.5 0 0 0 4 3.8" stroke="#2563EB" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
                <span class="font-display text-lg font-bold text-navy">{{ $brand }}</span>
            </a>

            <nav class="hidden items-center gap-1 text-sm font-semibold text-ink/80 md:flex" aria-label="Navigasi utama">
                @foreach ($menu as [$href, $label])
                    <a href="{{ $href }}" class="rounded-full px-4 py-2 transition hover:bg-mist hover:text-navy">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="hidden items-center gap-2 md:flex">
                @auth
                    <a href="{{ $portal[1] }}" class="btn btn-navy">{{ $portal[0] }}</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-line">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-navy">Daftar</a>
                @endauth
            </div>

            <button id="navToggle" type="button" class="grid h-10 w-10 place-items-center rounded-full bg-mist text-navy md:hidden"
                aria-label="Buka menu" aria-expanded="false" aria-controls="mobileNav">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>

        <div id="mobileNav" class="hidden border-t border-navy/10 bg-white px-4 pb-4 md:hidden">
            <div class="flex flex-col py-2 text-sm font-semibold">
                @foreach ($menu as [$href, $label])
                    <a href="{{ $href }}" class="rounded-xl px-3 py-2.5 hover:bg-ice">{{ $label }}</a>
                @endforeach
            </div>
            <div class="flex gap-2">
                @auth
                    <a href="{{ $portal[1] }}" class="btn btn-navy flex-1">{{ $portal[0] }}</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-line flex-1">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-navy flex-1">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    @if (session('success') || session('error'))
        <div class="mx-auto mt-4 max-w-6xl px-4">
            <div class="rounded-2xl px-4 py-3 text-sm font-semibold shadow-soft {{ session('error') ? 'bg-red-50 text-red-800' : 'bg-sun-soft text-ink' }}" role="status">
                {{ session('success') ?? session('error') }}
            </div>
        </div>
    @endif

    {{-- ================= HERO ================= --}}
    <section class="relative overflow-hidden bg-navy text-white">
        <span class="absolute -right-28 -top-28 h-96 w-96 rounded-full bg-royal/40" aria-hidden="true"></span>
        <span class="absolute -bottom-10 -left-20 h-56 w-56 rounded-full bg-royal/25" aria-hidden="true"></span>

        <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 pb-28 pt-14 md:grid-cols-[1.05fr_.95fr] md:pb-32 md:pt-20">
            <div>
                <h1 class="font-display text-4xl font-extrabold leading-[1.1] sm:text-5xl lg:text-[3.4rem]">Cucian beres, tanpa perlu keluar rumah.</h1>
                <p class="mt-5 max-w-lg text-base text-white/85 sm:text-lg">{{ $brand }} menjemput cucianmu di sekitar Tenayan Raya, mencucinya dengan teliti, lalu mengantarnya kembali bersih, wangi, dan rapi.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="#reservasi" class="btn btn-sun">Reservasi laundry</a>
                    <a href="#contact" class="btn btn-glass">Cek area antar-jemput</a>
                </div>
                <p class="mt-6 flex items-center gap-2 text-sm text-white/70">{!! $ic('pin', 'h-4 w-4 shrink-0') !!} Jl. Perkasa, Bambu Kuning, Tenayan Raya, Pekanbaru</p>
            </div>

            <div class="relative mx-auto w-full max-w-sm">
                <span class="absolute -left-3 top-8 z-10 rounded-2xl bg-white px-4 py-2.5 text-xs font-bold text-navy shadow-lift">1 mesin, 1 customer<span class="block font-medium text-ink/60">Tidak dicampur</span></span>
                <span class="absolute -right-3 bottom-12 z-10 flex items-center gap-2 rounded-2xl bg-sun px-4 py-2.5 text-xs font-bold text-ink shadow-lift">{!! $ic('route', 'h-4 w-4') !!} Antar-jemput {{ $map['kmLabel'] }} km</span>

                <svg viewBox="0 0 400 420" class="w-full drop-shadow-2xl" role="img" aria-label="Ilustrasi mesin cuci front-load">
                    <defs><clipPath id="drum"><circle cx="200" cy="246" r="80"/></clipPath></defs>
                    <ellipse cx="200" cy="402" rx="140" ry="11" fill="#0F1B3D" opacity=".25"/>
                    <rect x="50" y="30" width="300" height="360" rx="38" fill="#fff"/>
                    <path d="M50 112h300" stroke="#DBEAFE" stroke-width="4"/>
                    <circle cx="100" cy="72" r="15" fill="#F59E0B"/>
                    <circle cx="146" cy="72" r="8" fill="#DBEAFE"/>
                    <rect x="214" y="57" width="104" height="30" rx="15" fill="#F0F7FF"/>
                    <circle cx="232" cy="72" r="6" fill="#2563EB"/>
                    <circle cx="200" cy="246" r="108" fill="#DBEAFE"/>
                    <circle cx="200" cy="246" r="92" fill="#1E3A8A"/>
                    <g clip-path="url(#drum)">
                        <rect x="120" y="166" width="160" height="160" fill="#BFDBFE"/>
                        <g class="dl-wave"><path d="M40 250q40-22 80 0t80 0 80 0 80 0 80 0V340H40z" fill="#2563EB"/></g>
                        <g fill="#fff" opacity=".85"><circle cx="170" cy="286" r="9"/><circle cx="226" cy="272" r="6"/><circle cx="204" cy="300" r="5"/><circle cx="244" cy="296" r="4"/></g>
                    </g>
                    <path d="M150 204a64 64 0 0 1 38-24" stroke="#fff" stroke-width="7" stroke-linecap="round" fill="none" opacity=".9"/>
                    <rect x="90" y="378" width="38" height="16" rx="6" fill="#1E3A8A"/><rect x="272" y="378" width="38" height="16" rx="6" fill="#1E3A8A"/>
                    <g fill="none" stroke="#fff" stroke-width="3" opacity=".7"><circle cx="352" cy="46" r="15"/><circle cx="378" cy="82" r="9"/><circle cx="332" cy="14" r="7"/></g>
                </svg>
            </div>
        </div>
    </section>

    {{-- Fakta singkat --}}
    <div class="relative z-10 mx-auto -mt-14 max-w-5xl px-4">
        <dl class="grid gap-px overflow-hidden rounded-3xl bg-navy/10 shadow-lift sm:grid-cols-3">
            @foreach ([['truck', 'Pickup 30 menit', 'setelah pesanan masuk'], ['zap', 'Express 6 jam', 'Cuci Gosok 24 jam'], ['route', 'Radius ' . $map['kmLabel'] . ' km', 'area antar-jemput, cek di peta']] as [$i, $t, $s])
                <div class="flex items-center gap-4 bg-white p-5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-mist text-royal">{!! $ic($i) !!}</span>
                    <div><dt class="font-display font-bold text-navy">{{ $t }}</dt><dd class="text-sm text-ink/65">{{ $s }}</dd></div>
                </div>
            @endforeach
        </dl>
    </div>

    {{-- ================= KEUNGGULAN ================= --}}
    <section class="mx-auto max-w-6xl px-4 py-20 md:py-28">
        <div class="grid gap-10 md:grid-cols-[1fr_1.5fr]">
            <div class="md:sticky md:top-28 md:self-start">
                <h2 class="font-display text-3xl font-extrabold leading-tight text-navy md:text-4xl">Kenapa pelanggan memilih {{ $brand }}?</h2>
                <p class="mt-4 max-w-sm text-ink/70">Lima hal yang membuat cucianmu lebih tenang diurus.</p>
                <a href="#reservasi" class="btn btn-navy mt-6">Coba sekarang</a>
            </div>
            <ul class="divide-y divide-navy/10 rounded-3xl bg-white p-2 shadow-soft">
                @foreach ($keunggulan as [$i, $judul, $isi])
                    <li class="flex gap-4 p-5">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-mist text-royal">{!! $ic($i) !!}</span>
                        <div><h3 class="font-display text-lg font-bold text-navy">{{ $judul }}</h3><p class="mt-1 text-sm text-ink/70">{{ $isi }}</p></div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- ================= LAYANAN ================= --}}
    <section id="layanan" class="bg-white py-20 md:py-28">
        <div class="mx-auto max-w-6xl px-4">
            <div class="text-center">
                <h2 class="font-display text-3xl font-extrabold text-navy md:text-4xl">Layanan {{ $brand }}</h2>
                <p class="mx-auto mt-3 max-w-xl text-ink/70">Dari baju harian sampai bed cover dan gorden. Pilih salah satu untuk langsung mengisi reservasi.</p>
            </div>
            {{-- flex + justify-center: jumlah card ganjil tetap simetris dan tidak menyisakan sel kosong --}}
            <div class="mt-12 flex flex-wrap justify-center gap-4">
                @foreach ($layanan as [$nama, $ikon, $jenis, $catatan])
                    <button type="button" data-jenis="{{ $jenis }}" data-note="{{ $catatan }}"
                        class="svc group flex w-[calc(50%-0.5rem)] flex-col items-center gap-4 rounded-3xl bg-ice p-6 text-center transition sm:w-[calc(20%-0.8rem)] hover:-translate-y-1 hover:bg-mist hover:shadow-soft">
                        <span class="grid h-16 w-16 place-items-center rounded-full bg-white text-royal shadow-soft transition group-hover:bg-royal group-hover:text-white">{!! $ic($ikon, 'h-7 w-7') !!}</span>
                        <span class="font-display text-sm font-bold text-navy">{{ $nama }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= HARGA ================= --}}
    <section id="harga" class="mx-auto max-w-4xl px-4 py-20 md:py-28">
        <div class="text-center">
            <h2 class="font-display text-3xl font-extrabold text-navy md:text-4xl">Layanan & harga</h2>
            <p class="mx-auto mt-3 max-w-xl text-ink/70">Pilih jenis layanan, hitung estimasi, lalu pesan. Harga final dihitung otomatis oleh sistem.</p>
        </div>

        <div class="mt-10 rounded-3xl bg-white p-5 shadow-soft md:p-8">
            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Jenis layanan">
                @foreach (Pelanggan::JENIS_LAUNDRY as $j)
                    <button type="button" role="tab" data-price-tab="{{ $j }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        class="price-tab inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-bold transition">
                        {!! $ic($jenisInfo[$j]['icon'] ?? 'shirt', 'h-4 w-4') !!} {{ $jenisInfo[$j]['label'] ?? ucfirst($j) }}
                    </button>
                @endforeach
            </div>

            @foreach (Pelanggan::JENIS_LAUNDRY as $j)
                <div data-price-panel="{{ $j }}" class="{{ $loop->first ? '' : 'hidden' }} mt-5">
                    <p class="text-sm text-ink/70">{{ $jenisInfo[$j]['desc'] ?? '' }}</p>
                    <ul class="mt-3 divide-y divide-navy/10 overflow-hidden rounded-2xl bg-ice">
                        @foreach (Pelanggan::JENIS_PENGERJAAN as $p)
                            <li class="flex items-center justify-between px-5 py-3.5">
                                <span class="font-semibold">{{ ucfirst($p) }}</span>
                                <span class="font-display text-lg font-bold text-navy">Rp {{ number_format(Pelanggan::TARIF[$j][$p] ?? 0, 0, ',', '.') }}<span class="text-xs font-medium text-ink/60">/kg</span></span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach

            <div class="mt-6 grid gap-4 rounded-2xl bg-sun-soft p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <div>
                    <label for="calcPengerjaan" class="text-xs font-bold">Jenis pengerjaan</label>
                    <select id="calcPengerjaan" class="field">
                        @foreach (Pelanggan::JENIS_PENGERJAAN as $p)<option value="{{ $p }}">{{ ucfirst($p) }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="calcKilo" class="text-xs font-bold">Perkiraan berat (kg)</label>
                    <input id="calcKilo" type="number" min="0.1" max="999" step="0.1" value="3" class="field">
                </div>
                <div class="rounded-2xl bg-white px-5 py-2 text-center shadow-soft">
                    <div class="text-xs font-semibold text-ink/60">Estimasi</div>
                    <div id="calcTotal" class="font-display text-xl font-bold text-navy">Rp 0</div>
                </div>
            </div>

            <label class="mt-4 flex items-center gap-2 text-sm font-semibold">
                <input type="checkbox" id="calcAntar" checked class="h-4 w-4 rounded border-navy/30">
                Antar-jemput (+Rp {{ number_format(Pelanggan::BIAYA_ANTAR_JEMPUT, 0, ',', '.') }}, sekali per pesanan)
            </label>

            <div class="mt-6 text-center"><a id="calcOrder" href="#reservasi" class="btn btn-sun">Pesan sekarang</a></div>
        </div>
    </section>

    {{-- ================= CARA PESAN ================= --}}
    <section id="cara-pesan" class="bg-white py-20 md:py-28">
        <div class="mx-auto max-w-6xl px-4">
            <div class="text-center">
                <h2 class="font-display text-3xl font-extrabold text-navy md:text-4xl">Pesan dalam 4 langkah</h2>
                <p class="mx-auto mt-3 max-w-xl text-ink/70">Kamu cukup tunggu di rumah, sisanya kami yang urus.</p>
            </div>
            <ol class="mt-14 grid gap-8 md:grid-cols-4">
                @foreach ($langkah as $i => [$judul, $isi])
                    <li class="relative after:absolute after:left-16 after:right-[-1.5rem] after:top-6 after:hidden after:h-px after:bg-navy/20 md:after:block md:last:after:hidden">
                        <span class="relative z-10 grid h-12 w-12 place-items-center rounded-full bg-navy font-display text-lg font-bold text-white ring-8 ring-white">{{ $i + 1 }}</span>
                        <h3 class="mt-4 font-display text-lg font-bold text-navy">{{ $judul }}</h3>
                        <p class="mt-1 text-sm text-ink/70">{{ $isi }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ================= RESERVASI ================= --}}
    <section id="reservasi" class="relative overflow-hidden bg-navy py-20 text-white md:py-28">
        <span class="absolute -left-24 top-10 h-72 w-72 rounded-full bg-royal/30" aria-hidden="true"></span>
        <div class="relative mx-auto grid max-w-6xl gap-10 px-4 lg:grid-cols-[1fr_1.15fr]">
            <div>
                <h2 class="font-display text-3xl font-extrabold leading-tight md:text-4xl">Reservasi laundry</h2>
                <p class="mt-3 max-w-md text-white/85">Isi form singkat ini. Pesananmu langsung masuk dengan status <strong>Diproses</strong> dan bisa dipantau dari portal pelanggan.</p>
                <ul class="mt-8 space-y-3 rounded-3xl bg-white/10 p-6 text-sm text-white/90">
                    <li>Harga dihitung otomatis dari tarif per kilo.</li>
                    <li>Pesanan hanya bisa dikirim setelah login sebagai pelanggan.</li>
                    <li>Status cucian: Diproses, Selesai, lalu Sudah Diambil.</li>
                    <li>Pastikan alamatmu ada di dalam area jangkauan {{ $map['kmLabel'] }} km (lihat peta di Contact Us).</li>
                </ul>
            </div>

            <div class="rounded-3xl bg-white p-5 text-ink shadow-lift md:p-7">
                @if ($resOld && $errors->any())
                    <div class="mb-4 rounded-2xl bg-red-50 p-3 text-sm text-red-800" role="alert">
                        <strong>Periksa kembali isian kamu:</strong>
                        <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <ol class="mb-6 grid grid-cols-3 gap-2 text-xs font-bold" id="stepper">
                    @foreach (['Detail cucian', 'Identitas', 'Cek & kirim'] as $i => $s)
                        <li>
                            <button type="button" data-goto="{{ $i + 1 }}" class="step-dot flex w-full items-center gap-2 text-left">
                                <span class="step-num grid h-8 w-8 shrink-0 place-items-center rounded-full">{{ $i + 1 }}</span>
                                <span class="hidden sm:inline">{{ $s }}</span>
                            </button>
                        </li>
                    @endforeach
                </ol>

                <form id="resForm" action="{{ route('pesanan.store') }}" method="POST">
                    @csrf

                    <div data-step="1" class="space-y-5">
                        <fieldset>
                            <legend class="text-sm font-bold">Pilih jenis layanan</legend>
                            <div class="mt-2 grid gap-2 sm:grid-cols-3">
                                @foreach (Pelanggan::JENIS_LAUNDRY as $j)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="jenis_laundry" value="{{ $j }}" class="peer sr-only" required @checked($v('jenis_laundry', 'laundry kiloan') === $j)>
                                        <span class="flex flex-col items-center gap-1 rounded-2xl bg-ice px-3 py-3 text-sm font-bold text-navy ring-1 ring-navy/10 transition peer-checked:bg-navy peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-royal/40">
                                            {!! $ic($jenisInfo[$j]['icon'] ?? 'shirt', 'h-5 w-5') !!}{{ $jenisInfo[$j]['label'] ?? ucfirst($j) }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend class="text-sm font-bold">Jenis pengerjaan</legend>
                            <div class="mt-2 grid grid-cols-2 gap-2">
                                @foreach (Pelanggan::JENIS_PENGERJAAN as $p)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="jenis_pengerjaan" value="{{ $p }}" class="peer sr-only" required @checked($v('jenis_pengerjaan', 'cuci aja') === $p)>
                                        <span class="block rounded-2xl bg-ice px-3 py-3 text-center text-sm font-bold text-navy ring-1 ring-navy/10 transition peer-checked:bg-navy peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-royal/40">{{ ucfirst($p) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <div>
                            <label for="total_kilo" class="text-sm font-bold">Perkiraan berat cucian (kg)</label>
                            <input type="number" id="total_kilo" name="total_kilo" step="0.1" min="0.1" max="999" required value="{{ $v('total_kilo', '3') }}" placeholder="mis. 3" class="field">
                            <p class="mt-1 text-xs text-ink/60">Berat final ditimbang ulang oleh petugas.</p>
                        </div>
                    </div>

                    <div data-step="2" class="hidden space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="nama" class="text-sm font-bold">Nama</label>
                                <input type="text" id="nama" name="nama" maxlength="100" required value="{{ $v('nama', $defaultNama) }}" class="field">
                            </div>
                            <div>
                                <label for="nomor_hp" class="text-sm font-bold">Nomor HP / WhatsApp</label>
                                <input type="tel" id="nomor_hp" name="nomor_hp" maxlength="20" required placeholder="08xxxxxxxxxx" pattern="[0-9+\-\s]{8,20}" value="{{ $v('nomor_hp') }}" class="field">
                            </div>
                        </div>
                        <div>
                            <label for="alamat" class="text-sm font-bold">Alamat jemput & antar</label>
                            <textarea id="alamat" name="alamat" rows="2" maxlength="500" required class="field">{{ $v('alamat') }}</textarea>
                        </div>
                        <div>
                            <label for="deskripsi_layanan" class="text-sm font-bold">Catatan <span class="font-normal text-ink/60">(opsional)</span></label>
                            <textarea id="deskripsi_layanan" name="deskripsi_layanan" rows="2" maxlength="1000" placeholder="mis. pisahkan baju putih, tanpa pewangi" class="field">{{ $v('deskripsi_layanan') }}</textarea>
                        </div>
                    </div>

                    <div data-step="3" class="hidden">
                        <dl class="divide-y divide-navy/10 overflow-hidden rounded-2xl bg-ice text-sm">
                            @foreach ([['Layanan', 'sum-jenis'], ['Pengerjaan', 'sum-kerja'], ['Berat', 'sum-kilo'], ['Biaya cucian', 'sum-cucian'], ['Biaya antar-jemput', 'sum-antar'], ['Estimasi selesai', 'sum-est'], ['Nama', 'sum-nama'], ['No. HP', 'sum-hp'], ['Alamat', 'sum-alamat']] as [$lbl, $id])
                                <div class="flex justify-between gap-4 px-4 py-2.5"><dt class="text-ink/60">{{ $lbl }}</dt><dd id="{{ $id }}" class="text-right font-semibold">-</dd></div>
                            @endforeach
                        </dl>
                        <div class="mt-4 flex items-center justify-between rounded-2xl bg-sun-soft px-4 py-3">
                            <span class="text-sm font-bold">Estimasi total</span>
                            <span id="sum-total" class="font-display text-2xl font-bold text-navy">Rp 0</span>
                        </div>
                        <p class="mt-2 text-xs text-ink/60">Total = berat &times; tarif per kilo + biaya antar-jemput. Harga final dihitung sistem berdasarkan tarif standar.</p>

                        <div class="mt-5">
                            @guest
                                <a href="{{ route('login') }}" id="loginToSend" class="btn btn-sun w-full">Login untuk kirim pesanan</a>
                                <p class="mt-2 text-center text-xs text-ink/60">Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-royal underline">Daftar gratis</a>. Isian kamu tersimpan sementara di perangkat ini.</p>
                            @else
                                @if ($isAdmin)
                                    <div class="rounded-2xl bg-mist p-3 text-sm">Kamu masuk sebagai <strong>admin</strong>. Catat pesanan lewat <a href="{{ route('pelanggan.create') }}" class="font-bold text-royal underline">Tambah Pesanan</a> di dashboard.</div>
                                @else
                                    <button type="submit" class="btn btn-sun w-full">Kirim pesanan</button>
                                @endif
                            @endguest
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-between gap-3" id="stepNav">
                        <button type="button" id="btnPrev" class="btn btn-line">Kembali</button>
                        <button type="button" id="btnNext" class="btn btn-navy">Lanjut</button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    {{-- ================= CONTACT US ================= --}}
    <section id="contact" class="mx-auto max-w-6xl px-4 py-20 md:py-28">
        <div class="max-w-2xl">
            <h2 class="font-display text-3xl font-extrabold text-navy md:text-4xl">Contact Us</h2>
            <p class="mt-3 text-ink/70">Datang langsung, chat WhatsApp, atau cek dulu apakah alamatmu masuk area antar-jemput {{ $brand }}.</p>
        </div>

        <div class="mt-10 grid gap-6 lg:grid-cols-[1fr_1.35fr]">
            <div class="space-y-4">
                <div class="rounded-3xl bg-white p-6 shadow-soft">
                    <ul class="space-y-5 text-sm">
                        <li class="flex gap-4"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-mist text-royal">{!! $ic('pin', 'h-5 w-5') !!}</span>
                            <div><strong class="font-display text-navy">Alamat</strong><address class="mt-0.5 not-italic text-ink/75">{{ $alamat }}</address></div></li>
                        <li class="flex gap-4"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-mist text-royal">{!! $ic('clock', 'h-5 w-5') !!}</span>
                            <div><strong class="font-display text-navy">Jam operasional</strong><p class="mt-0.5 text-ink/75">{{ $jam }}</p></div></li>
                        <li class="flex gap-4"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-mist text-royal">{!! $ic('users', 'h-5 w-5') !!}</span>
                            <div><strong class="font-display text-navy">WhatsApp</strong><p class="mt-0.5 text-ink/75">{{ $waDisplay }}</p></div></li>
                    </ul>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="https://wa.me/{{ $waNumber }}?text={{ $waText }}" target="_blank" rel="noopener" class="btn btn-sun">Chat WhatsApp</a>
                        <a href="{{ $gmaps }}" target="_blank" rel="noopener" class="btn btn-line">Buka di Google Maps</a>
                    </div>
                </div>

                <div class="rounded-3xl bg-white p-6 shadow-soft">
                    <h3 class="font-display text-lg font-bold text-navy">Masih ada pertanyaan?</h3>
                    @if ($qOld && $errors->any())
                        <div class="mt-3 rounded-2xl bg-red-50 p-3 text-sm text-red-800" role="alert"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif
                    <form action="{{ route('question.store') }}" method="POST" class="mt-3 space-y-3">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div><label for="q_nama" class="text-xs font-bold">Nama <span class="font-normal text-ink/60">(maks. 10 karakter)</span></label>
                                <input id="q_nama" type="text" name="nama" value="{{ $qOld ? old('nama') : '' }}" class="field"></div>
                            <div><label for="q_email" class="text-xs font-bold">Email</label>
                                <input id="q_email" type="text" name="email" value="{{ $qOld ? old('email') : '' }}" class="field"></div>
                        </div>
                        <div><label for="q_pertanyaan" class="text-xs font-bold">Pertanyaan</label>
                            <textarea id="q_pertanyaan" name="pertanyaan" rows="3" class="field">{{ $qOld ? old('pertanyaan') : '' }}</textarea></div>
                        <button type="submit" class="btn btn-navy">Kirim pertanyaan</button>
                    </form>
                </div>
            </div>

            <div class="overflow-hidden rounded-3xl bg-white shadow-lift">
                <div id="peta" class="h-[420px] w-full lg:h-full lg:min-h-[560px]" role="region" aria-label="Peta lokasi dan area jangkauan antar-jemput {{ $brand }}"></div>
            </div>
        </div>
    </section>

    {{-- ================= FOOTER ================= --}}
    <footer class="bg-ink text-white">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 md:grid-cols-[1.5fr_1fr_1.5fr]">
            <div>
                <span class="font-display text-xl font-bold">{{ $brand }}</span>
                <p class="mt-3 max-w-xs text-sm text-white/70">Laundry antar-jemput yang bersih, wangi, dan rapi. Pesan online, pantau statusnya kapan saja.</p>
            </div>
            <div>
                <h3 class="font-display font-bold">Menu</h3>
                <ul class="mt-3 space-y-2 text-sm text-white/75">
                    @foreach ($menu as [$href, $label])<li><a href="{{ $href }}" class="hover:text-sun">{{ $label }}</a></li>@endforeach
                    <li><a href="#reservasi" class="hover:text-sun">Reservasi</a></li>
                </ul>
            </div>
            <div>
                <h3 class="font-display font-bold">Lokasi</h3>
                <p class="mt-3 text-sm text-white/75">{{ $alamat }}</p>
                <p class="mt-2 text-sm text-white/75">{{ $jam }}</p>
            </div>
        </div>
        <div class="border-t border-white/10 py-4 text-center text-xs text-white/60">&copy; {{ date('Y') }} {{ $brand }}. Semua hak dilindungi.</div>
    </footer>

    {{-- WhatsApp floating --}}
    <a href="https://wa.me/{{ $waNumber }}?text={{ $waText }}" target="_blank" rel="noopener" aria-label="Chat WhatsApp"
        class="btn fixed bottom-5 right-5 z-50 h-14! w-14! p-0! bg-[#25D366]! shadow-lift">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M12.04 2A9.9 9.9 0 0 0 3.6 17.07L2 22l5.07-1.55A9.94 9.94 0 1 0 12.04 2Zm0 18.1a8.1 8.1 0 0 1-4.13-1.13l-.3-.18-3 .92.98-2.93-.2-.31a8.1 8.1 0 1 1 6.65 3.63Zm4.45-6.07c-.24-.12-1.44-.71-1.66-.79-.22-.08-.39-.12-.55.12-.16.24-.63.79-.77.95-.14.16-.28.18-.52.06a6.6 6.6 0 0 1-1.94-1.2 7.3 7.3 0 0 1-1.34-1.67c-.14-.24-.02-.37.1-.49.11-.11.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.55-1.32-.75-1.8-.2-.47-.4-.4-.55-.41h-.47c-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2s.86 2.32.98 2.48c.12.16 1.69 2.58 4.1 3.62.57.25 1.02.4 1.37.5.58.18 1.1.16 1.51.1.46-.07 1.44-.59 1.64-1.16.2-.57.2-1.06.14-1.16-.06-.1-.22-.16-.46-.28Z"/></svg>
    </a>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
    (function () {
        const TARIF = @json(Pelanggan::TARIF);
        const BIAYA_ANTAR = @json(Pelanggan::BIAYA_ANTAR_JEMPUT);   // reservasi landing selalu antar-jemput
        const DURASI = @json(Pelanggan::DURASI_JAM);
        const DURASI_EXPRESS = @json(Pelanggan::DURASI_EXPRESS);
        const jamLabel = j => (j >= 24 && j % 24 === 0) ? j + ' jam (' + (j / 24) + ' hari)' : j + ' jam';
        const durasiJam = (jenis, kerja) => jenis === 'laundry express' ? (DURASI_EXPRESS[kerja] || DURASI[jenis]) : (DURASI[jenis] || DURASI['laundry kiloan']);
        const JENIS_LABEL = @json(collect(Pelanggan::JENIS_LAUNDRY)->mapWithKeys(fn ($j) => [$j => ($jenisInfo[$j]['label'] ?? ucfirst($j))]));
        const START_STEP = {{ (int) $startStep }};
        const HAS_SERVER_OLD = {{ $resOld ? 'true' : 'false' }};
        const MAP = @json($map);
        const rupiah = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
        const $ = (s, r = document) => r.querySelector(s);
        const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

        /* ---- Navbar mobile ---- */
        const navBtn = $('#navToggle'), mNav = $('#mobileNav');
        navBtn.addEventListener('click', () => navBtn.setAttribute('aria-expanded', mNav.classList.toggle('hidden') === false));
        $$('#mobileNav a').forEach(a => a.addEventListener('click', () => { mNav.classList.add('hidden'); navBtn.setAttribute('aria-expanded', 'false'); }));

        /* ---- Form reservasi (3 langkah) ---- */
        const form = $('#resForm');
        const radio = n => (form.querySelector(`input[name="${n}"]:checked`) || {}).value || '';
        const setRadio = (n, v) => { const el = form.querySelector(`input[name="${n}"][value="${v}"]`); if (el) el.checked = true; };
        const cucian = () => Math.round(((TARIF[radio('jenis_laundry')] || {})[radio('jenis_pengerjaan')] || 0) * (parseFloat(form.total_kilo.value) || 0));
        const estimate = () => cucian() + BIAYA_ANTAR;

        let step = 1;
        const panels = $$('[data-step]', form), dots = $$('.step-dot');
        function summary() {
            $('#sum-jenis').textContent = JENIS_LABEL[radio('jenis_laundry')] || '-';
            $('#sum-kerja').textContent = radio('jenis_pengerjaan') || '-';
            $('#sum-kilo').textContent = (form.total_kilo.value || '0') + ' kg';
            $('#sum-nama').textContent = form.nama.value || '-';
            $('#sum-hp').textContent = form.nomor_hp.value || '-';
            $('#sum-alamat').textContent = form.alamat.value || '-';
            $('#sum-cucian').textContent = rupiah(cucian());
            $('#sum-antar').textContent = rupiah(BIAYA_ANTAR);
            $('#sum-est').textContent = jamLabel(durasiJam(radio('jenis_laundry'), radio('jenis_pengerjaan')));
            $('#sum-total').textContent = rupiah(estimate());
        }
        function show(n) {
            step = Math.min(3, Math.max(1, n));
            panels.forEach(p => p.classList.toggle('hidden', +p.dataset.step !== step));
            dots.forEach((d, i) => {
                const cur = i + 1 === step, done = i + 1 < step;
                $('.step-num', d).className = 'step-num grid h-8 w-8 shrink-0 place-items-center rounded-full ' + (cur ? 'bg-sun text-ink' : done ? 'bg-royal text-white' : 'bg-ice text-navy');
                d.disabled = i + 1 > step;
                d.setAttribute('aria-current', cur ? 'step' : 'false');
            });
            $('#btnPrev').style.visibility = step === 1 ? 'hidden' : 'visible';
            $('#btnNext').style.display = step === 3 ? 'none' : '';
            if (step === 3) summary();
        }
        function validStep(n) {
            for (const f of $$('input, textarea, select', $(`[data-step="${n}"]`, form))) { if (!f.checkValidity()) { f.reportValidity(); return false; } }
            return true;
        }
        $('#btnNext').addEventListener('click', () => { if (validStep(step)) show(step + 1); });
        $('#btnPrev').addEventListener('click', () => show(step - 1));
        dots.forEach((d, i) => d.addEventListener('click', () => { if (i + 1 < step) show(i + 1); }));
        form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA' && step < 3) { e.preventDefault(); $('#btnNext').click(); } });

        /* ---- Draft tersimpan (untuk tamu yang login dulu) ---- */
        const KEY = 'dl_reservasi_draft';
        const FIELDS = ['jenis_laundry', 'jenis_pengerjaan', 'total_kilo', 'nama', 'nomor_hp', 'alamat', 'deskripsi_layanan'];
        const isRadio = k => ['jenis_laundry', 'jenis_pengerjaan'].includes(k);
        function saveDraft() {
            try { const d = {}; FIELDS.forEach(k => d[k] = isRadio(k) ? radio(k) : form[k].value); localStorage.setItem(KEY, JSON.stringify(d)); } catch (e) {}
        }
        if (!HAS_SERVER_OLD) {
            try {
                const d = JSON.parse(localStorage.getItem(KEY) || 'null');
                if (d) FIELDS.forEach(k => { if (isRadio(k)) { d[k] && setRadio(k, d[k]); } else if (d[k] && !form[k].value) { form[k].value = d[k]; } });
            } catch (e) {}
        }
        form.addEventListener('input', saveDraft);
        form.addEventListener('change', saveDraft);
        form.addEventListener('submit', () => { try { localStorage.removeItem(KEY); } catch (e) {} });
        const loginLink = $('#loginToSend');
        if (loginLink) loginLink.addEventListener('click', saveDraft);
        show(START_STEP);

        /* ---- Katalog layanan -> isi form ---- */
        $$('.svc').forEach(b => b.addEventListener('click', () => {
            setRadio('jenis_laundry', b.dataset.jenis);
            const note = b.dataset.note, ta = form.deskripsi_layanan;
            if (note && !ta.value.includes(note)) ta.value = ta.value ? ta.value + ', ' + note : note;
            show(1); saveDraft();
            $('#reservasi').scrollIntoView({ behavior: 'smooth' });
        }));

        /* ---- Tab harga & kalkulator ---- */
        const tabs = $$('.price-tab'), pPanels = $$('[data-price-panel]');
        let curJenis = tabs[0] ? tabs[0].dataset.priceTab : '';
        const calcP = $('#calcPengerjaan'), calcK = $('#calcKilo'), calcA = $('#calcAntar');
        function paintTabs() {
            tabs.forEach(t => {
                const on = t.dataset.priceTab === curJenis;
                t.setAttribute('aria-selected', on);
                t.classList.toggle('bg-navy', on); t.classList.toggle('text-white', on);
                t.classList.toggle('bg-ice', !on); t.classList.toggle('text-navy', !on);
            });
            pPanels.forEach(p => p.classList.toggle('hidden', p.dataset.pricePanel !== curJenis));
            $('#calcTotal').textContent = rupiah(Math.round(((TARIF[curJenis] || {})[calcP.value] || 0) * (parseFloat(calcK.value) || 0)) + (calcA.checked ? BIAYA_ANTAR : 0));
        }
        tabs.forEach(t => t.addEventListener('click', () => { curJenis = t.dataset.priceTab; paintTabs(); }));
        [calcP, calcK, calcA].forEach(el => el.addEventListener('input', paintTabs));
        calcA.addEventListener('change', paintTabs);
        $('#calcOrder').addEventListener('click', () => {
            setRadio('jenis_laundry', curJenis); setRadio('jenis_pengerjaan', calcP.value);
            if (calcK.value) form.total_kilo.value = calcK.value;
            show(1); saveDraft();
        });
        paintTabs();

        /* ---- Peta Leaflet: lokasi + radius antar-jemput ---- */
        const peta = $('#peta');
        if (!window.L) {
            peta.innerHTML = '<p class="p-6 text-sm text-ink/70">Peta tidak dapat dimuat. Gunakan tombol Buka di Google Maps.</p>';
            return;
        }
        const map = L.map(peta, { scrollWheelZoom: false }).setView([MAP.lat, MAP.lng], 14);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
        }).addTo(map);

        const area = L.circle([MAP.lat, MAP.lng], { radius: MAP.km * 1000, color: '#2563EB', weight: 2, fillColor: '#93C5FD', fillOpacity: .25 }).addTo(map);
        map.fitBounds(area.getBounds(), { padding: [16, 16] });

        const pin = L.divIcon({
            className: 'dl-pin', iconSize: [40, 48], iconAnchor: [20, 46], popupAnchor: [0, -42],
            html: '<svg width="40" height="48" viewBox="0 0 40 48"><path d="M20 46C20 46 36 31 36 18a16 16 0 0 0-32 0c0 13 16 28 16 28Z" fill="#1E3A8A" stroke="#fff" stroke-width="2.5"/><circle cx="20" cy="18" r="6.5" fill="#F59E0B"/></svg>'
        });
        const pop = document.createElement('div');
        pop.innerHTML = '<strong></strong><br><span></span><br><a target="_blank" rel="noopener">Buka di Google Maps</a>';
        pop.querySelector('strong').textContent = MAP.nama;
        pop.querySelector('span').textContent = MAP.alamat;
        pop.querySelector('a').href = MAP.gmaps;
        L.marker([MAP.lat, MAP.lng], { icon: pin, title: MAP.nama, alt: 'Lokasi ' + MAP.nama }).addTo(map).bindPopup(pop);

        const legend = L.control({ position: 'bottomleft' });
        legend.onAdd = () => { const d = L.DomUtil.create('div', 'dl-legend'); d.innerHTML = '<i></i>Area Jangkauan Layanan Antar-Jemput ' + MAP.nama + ' (radius ' + MAP.kmLabel + ' km)'; return d; };
        legend.addTo(map);

        map.on('click', () => map.scrollWheelZoom.enable());
        map.on('mouseout', () => map.scrollWheelZoom.disable());
    })();
    </script>

    @include('partials.notif-permission-modal')
</body>

</html>
