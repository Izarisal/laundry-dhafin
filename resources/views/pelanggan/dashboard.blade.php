@php
    use App\Models\Pelanggan;

    $brand = 'Dhafin Laundry';
    $user  = auth()->user();
    $depan = \Illuminate\Support\Str::of($user->name)->explode(' ')->first();

    $icons = [
        'shirt' => '<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>',
        'tag'   => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1"/>',
        'zap'   => '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
    ];
    $ic = fn ($n, $c = 'h-5 w-5') => '<svg class="' . $c . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$n] . '</svg>';

    $jenis = [
        'laundry kiloan'  => ['Kiloan', 'shirt', 'Pakaian harian, 2 hari'],
        'laundry satuan'  => ['Satuan', 'tag', 'Bed cover, gorden, 3 hari'],
        'laundry express' => ['Express', 'zap', 'Prioritas, 6 jam / 24 jam'],
    ];

    // Isi form: old() bila gagal validasi; selain itu data pesanan terakhir agar tidak mengetik ulang.
    $alamatTerakhir = $terakhir && $terakhir->alamat !== Pelanggan::ALAMAT_OUTLET ? $terakhir->alamat : '';
    $valAntar = (string) old('antar_jemput', '1');

    $badgeCuci  = fn ($s) => match ($s) {
        'Siap Diantar/Diambil' => 'bg-sun-soft text-amber-800',
        'Selesai'              => 'bg-navy text-white',
        default                => 'bg-mist text-royal',
    };
    $badgeBayar = fn ($s) => match ($s) {
        'Lunas'               => 'bg-emerald-50 text-emerald-700',
        'Menunggu Konfirmasi' => 'bg-mist text-royal',
        default               => 'bg-sun-soft text-amber-800',
    };
    $idBayarLama = old('_bayar_id');
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>Portal Pelanggan - {{ $brand }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('partials.landing-head', ['noMap' => true])
</head>

<body class="antialiased">

    {{-- ================= BAR ATAS ================= --}}
    <header class="sticky top-0 z-40 border-b border-navy/10 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="{{ $brand }} - beranda">
                <svg width="36" height="36" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="12" fill="#1E3A8A"/><path d="M20 8c5 6.5 8 10 8 14a8 8 0 0 1-16 0c0-4 3-7.5 8-14Z" fill="#fff"/><circle cx="26.5" cy="12" r="3.2" fill="#F59E0B"/><path d="M15.5 23a4.5 4.5 0 0 0 4 3.8" stroke="#2563EB" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
                <span class="font-display text-lg font-bold text-navy">{{ $brand }}</span>
            </a>
            <div class="flex items-center gap-2">
                @include('pelanggan._notif-bell')
                <div class="hidden sm:block"><a href="{{ route('home') }}" class="btn btn-line">Beranda</a></div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-navy">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 pb-20 pt-8">

        {{-- Sapaan --}}
        <section class="relative overflow-hidden rounded-3xl bg-navy px-6 py-7 text-white md:px-9 md:py-9">
            <span class="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-royal/40" aria-hidden="true"></span>
            <div class="relative">
                <h1 class="font-display text-2xl font-extrabold md:text-3xl">Halo, {{ $depan }}</h1>
                <p class="mt-2 max-w-lg text-sm text-white/85 md:text-base">
                    @if ($aktif->count())
                        Ada <strong>{{ $aktif->count() }}</strong> cucian yang sedang kami kerjakan. Pantau progresnya di tab Status Cucian.
                    @else
                        Tidak ada cucian yang sedang diproses. Mau jemput cucianmu hari ini?
                    @endif
                </p>
            </div>
        </section>

        @if (session('success') || session('error'))
            <div class="mt-5 rounded-2xl px-4 py-3 text-sm font-semibold shadow-soft {{ session('error') ? 'bg-red-50 text-red-800' : 'bg-sun-soft text-ink' }}" role="status">
                {{ session('success') ?? session('error') }}
            </div>
        @endif

        {{-- ================= TAB ================= --}}
        <div class="mt-6 flex gap-1 overflow-x-auto rounded-full bg-white p-1.5 shadow-soft" role="tablist" aria-label="Menu portal pelanggan">
            @foreach ([['baru', 'Buat Pesanan'], ['status', 'Status Cucian'], ['riwayat', 'Riwayat'], ['bayar', 'Pembayaran']] as [$key, $label])
                <button type="button" role="tab" id="tab-{{ $key }}" data-tab="{{ $key }}" aria-controls="panel-{{ $key }}"
                    class="portal-tab flex-1 whitespace-nowrap rounded-full px-5 py-2.5 text-sm font-bold transition">
                    {{ $label }}
                    @if ($key === 'status')<span id="cntAktif" class="ml-1.5 rounded-full bg-sun px-2 py-0.5 text-xs text-ink">{{ $aktif->count() }}</span>@endif
                    @if ($key === 'bayar' && $jumlahTagihan > 0)<span id="cntTagihan" class="ml-1.5 rounded-full bg-sun px-2 py-0.5 text-xs text-ink">{{ $jumlahTagihan }}</span>@endif
                </button>
            @endforeach
        </div>

        {{-- ================= TAB 1: BUAT PESANAN ================= --}}
        <section id="panel-baru" role="tabpanel" aria-labelledby="tab-baru" class="mt-6" @if ($tab !== 'baru') hidden @endif>
            @if ($errors->any() && old('jenis_laundry'))
                <div class="mb-5 rounded-2xl bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <strong>Periksa kembali isian kamu:</strong>
                    <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form id="resForm" action="{{ route('pesanan.store') }}" method="POST" class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
                @csrf

                <div class="space-y-6 rounded-3xl bg-white p-5 shadow-soft md:p-7">
                    <fieldset>
                        <legend class="font-display text-base font-bold text-navy">Jenis layanan</legend>
                        <div class="mt-3 grid gap-2 sm:grid-cols-3">
                            @foreach (Pelanggan::JENIS_LAUNDRY as $j)
                                <label class="cursor-pointer">
                                    <input type="radio" name="jenis_laundry" value="{{ $j }}" class="peer sr-only" required @checked(old('jenis_laundry', 'laundry kiloan') === $j)>
                                    <span class="flex h-full flex-col gap-1 rounded-2xl bg-ice px-4 py-3 text-navy ring-1 ring-navy/10 transition peer-checked:bg-navy peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-royal/40">
                                        {!! $ic($jenis[$j][1]) !!}
                                        <span class="text-sm font-bold">{{ $jenis[$j][0] }}</span>
                                        <span class="text-xs opacity-75">{{ $jenis[$j][2] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="grid gap-6 sm:grid-cols-2">
                        <fieldset>
                            <legend class="font-display text-base font-bold text-navy">Pengerjaan</legend>
                            <div class="mt-3 grid grid-cols-2 gap-2">
                                @foreach (Pelanggan::JENIS_PENGERJAAN as $p)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="jenis_pengerjaan" value="{{ $p }}" class="peer sr-only" required @checked(old('jenis_pengerjaan', 'cuci aja') === $p)>
                                        <span class="block rounded-2xl bg-ice px-3 py-3 text-center text-sm font-bold text-navy ring-1 ring-navy/10 transition peer-checked:bg-navy peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-royal/40">{{ ucfirst($p) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <div>
                            <label for="total_kilo" class="font-display text-base font-bold text-navy">Perkiraan berat (kg)</label>
                            <input type="number" id="total_kilo" name="total_kilo" step="0.1" min="0.1" max="999" required value="{{ old('total_kilo', '3') }}" class="field !mt-3">
                            <p class="mt-1 text-xs text-ink/60">Ditimbang ulang oleh petugas.</p>
                        </div>
                    </div>

                    <fieldset>
                        <legend class="font-display text-base font-bold text-navy">Pengambilan</legend>
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach (['1' => ['Antar-jemput', 'Kurir menjemput dan mengantar ke alamatmu.'], '0' => ['Antar sendiri', 'Bawa dan ambil sendiri di outlet.']] as $val => [$jdl, $ket])
                                <label class="cursor-pointer">
                                    <input type="radio" name="antar_jemput" value="{{ $val }}" class="peer sr-only" required @checked($valAntar === (string) $val)>
                                    <span class="block rounded-2xl bg-ice px-4 py-3 text-navy ring-1 ring-navy/10 transition peer-checked:bg-navy peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-royal/40">
                                        <span class="block text-sm font-bold">{{ $jdl }}</span>
                                        <span class="block text-xs opacity-75">{{ $ket }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div id="boxAlamat">
                        <label for="alamat" class="text-sm font-bold">Alamat penjemputan & pengantaran</label>
                        <textarea id="alamat" name="alamat" rows="2" maxlength="500" placeholder="Jalan, nomor rumah, patokan" class="field">{{ old('alamat', $alamatTerakhir) }}</textarea>
                        <p class="mt-1 text-xs text-ink/60">Area antar-jemput radius 1,5 km dari Jl. Perkasa, Bambu Kuning, Tenayan Raya.</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="nama" class="text-sm font-bold">Nama</label>
                            <input type="text" id="nama" name="nama" maxlength="100" required value="{{ old('nama', $user->name) }}" class="field">
                        </div>
                        <div>
                            <label for="nomor_hp" class="text-sm font-bold">Nomor HP / WhatsApp</label>
                            <input type="tel" id="nomor_hp" name="nomor_hp" maxlength="20" required placeholder="08xxxxxxxxxx" pattern="[0-9+\-\s]{8,20}" value="{{ old('nomor_hp', $terakhir->nomor_hp ?? '') }}" class="field">
                        </div>
                    </div>

                    <div>
                        <label for="deskripsi_layanan" class="text-sm font-bold">Catatan <span class="font-normal text-ink/60">(opsional)</span></label>
                        <textarea id="deskripsi_layanan" name="deskripsi_layanan" rows="2" maxlength="1000" placeholder="mis. pisahkan baju putih, tanpa pewangi" class="field">{{ old('deskripsi_layanan') }}</textarea>
                    </div>
                </div>

                {{-- Ringkasan biaya --}}
                <aside class="h-fit rounded-3xl bg-white p-5 shadow-lift md:p-7 lg:sticky lg:top-24">
                    <h2 class="font-display text-lg font-bold text-navy">Estimasi biaya</h2>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-ink/60">Tarif</dt><dd id="sumTarif" class="font-semibold">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink/60">Berat</dt><dd id="sumKilo" class="font-semibold">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink/60">Biaya cucian</dt><dd id="sumCucian" class="font-semibold">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink/60">Pengambilan</dt><dd id="sumAntar" class="font-semibold">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink/60">Biaya antar-jemput</dt><dd id="sumBiayaAntar" class="font-semibold">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink/60">Estimasi selesai</dt><dd id="sumEstimasi" class="font-semibold">-</dd></div>
                    </dl>
                    <div class="mt-4 rounded-2xl bg-sun-soft px-4 py-3">
                        <div class="text-xs font-semibold text-ink/60">Perkiraan total</div>
                        <div id="sumTotal" class="font-display text-2xl font-bold text-navy">Rp 0</div>
                    </div>
                    <p class="mt-3 text-xs text-ink/60">Total = berat &times; tarif per kilo + Rp1.000 bila memilih antar-jemput (sekali per pesanan). Harga final dihitung otomatis oleh sistem setelah cucian ditimbang. Pembayaran dikonfirmasi oleh admin.</p>
                    <button type="submit" class="btn btn-sun mt-5 w-full">Kirim pesanan</button>
                </aside>
            </form>
        </section>

        {{-- ================= TAB 2: STATUS CUCIAN ================= --}}
        <section id="panel-status" role="tabpanel" aria-labelledby="tab-status" class="mt-6" @if ($tab !== 'status') hidden @endif>
            <p class="mb-4 flex items-center gap-2 text-xs text-ink/60">
                <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full rounded-full bg-royal opacity-60 motion-safe:animate-ping"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-royal"></span></span>
                Diperbarui otomatis tiap 15 detik. <span id="stamp"></span>
            </p>
            <div id="aktif" class="space-y-5" aria-live="polite">
                @include('pelanggan._aktif', ['aktif' => $aktif])
            </div>
        </section>

        {{-- ================= TAB 3: RIWAYAT ================= --}}
        <section id="panel-riwayat" role="tabpanel" aria-labelledby="tab-riwayat" class="mt-6" @if ($tab !== 'riwayat') hidden @endif>
            <div class="rounded-3xl bg-white p-5 shadow-soft md:p-7">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <h2 class="font-display text-lg font-bold text-navy">Semua transaksi</h2>
                    <p class="text-sm text-ink/70">{{ $ringkasan['jumlah'] }} pesanan &middot; total {{ $rp($ringkasan['total']) }}</p>
                </div>

                @if ($riwayat->count())
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left text-sm">
                            <thead>
                                <tr class="border-b border-navy/10 text-xs font-semibold text-ink/55">
                                    <th class="py-2 pr-3">Kode</th><th class="py-2 pr-3">Tanggal</th><th class="py-2 pr-3">Layanan</th>
                                    <th class="py-2 pr-3 text-right">Berat</th><th class="py-2 pr-3 text-right">Total</th>
                                    <th class="py-2 pr-3">Status</th><th class="py-2 pr-3">Pembayaran</th><th class="py-2">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-navy/5">
                                @foreach ($riwayat as $r)
                                    <tr>
                                        <td class="py-3 pr-3 font-semibold text-navy">{{ $r->kode() }}</td>
                                        <td class="py-3 pr-3 whitespace-nowrap">{{ $r->created_at->format('d/m/Y H:i') }}</td>
                                        <td class="py-3 pr-3">{{ ucwords($r->jenis_laundry) }}<span class="block text-xs text-ink/55">{{ ucfirst($r->jenis_pengerjaan) }} &middot; {{ $r->antar_jemput ? 'Antar-jemput' : 'Antar sendiri' }}</span></td>
                                        <td class="py-3 pr-3 text-right whitespace-nowrap">{{ rtrim(rtrim(number_format((float) $r->total_kilo, 2, ',', '.'), '0'), ',') }} kg</td>
                                        <td class="py-3 pr-3 text-right font-semibold whitespace-nowrap">{{ $rp($r->total_harga) }}</td>
                                        <td class="py-3 pr-3"><span class="inline-block whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $badgeCuci($r->status_cucian) }}">{{ $r->status_cucian }}</span></td>
                                        <td class="py-3 pr-3"><span class="inline-block whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $badgeBayar($r->status_bayar) }}">{{ $r->status_bayar }}</span></td>
                                        <td class="py-3 min-w-[150px]">@include('pelanggan._bayar-aksi', ['p' => $r, 'gaya' => 'padding:.45rem 1rem;font-size:.75rem'])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-5">{{ $riwayat->links() }}</div>
                @else
                    <div class="py-10 text-center">
                        <p class="font-display text-lg font-bold text-navy">Belum ada transaksi</p>
                        <p class="mt-1 text-sm text-ink/70">Pesanan pertamamu akan tercatat di sini.</p>
                        <button type="button" data-open-tab="baru" class="btn btn-sun mt-5">Buat pesanan</button>
                    </div>
                @endif
            </div>
        </section>

        {{-- ================= TAB 4: PEMBAYARAN ================= --}}
        <section id="panel-bayar" role="tabpanel" aria-labelledby="tab-bayar" class="mt-6" @if ($tab !== 'bayar') hidden @endif>
            <div class="rounded-3xl bg-white p-5 shadow-soft md:p-7">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <h2 class="font-display text-lg font-bold text-navy">Tagihan</h2>
                    <p class="text-sm text-ink/70">
                        @if ($jumlahTagihan > 0)
                            {{ $jumlahTagihan }} pesanan belum lunas &middot; total {{ $rp($tagihan->sum('total_harga')) }}
                        @else
                            Tidak ada tagihan.
                        @endif
                    </p>
                </div>
                <p class="mt-1 text-xs text-ink/60">Pembayaran dikonfirmasi oleh admin. Setelah kamu mengajukan, statusnya menjadi "Menunggu Konfirmasi" sampai admin memeriksanya.</p>

                @forelse ($tagihan as $t)
                    <article data-tagihan class="mt-4 rounded-2xl bg-ice p-4 ring-1 ring-navy/10 md:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-ink/55">{{ $t->kode() }} &middot; {{ $t->created_at->format('d/m/Y H:i') }}</p>
                                <h3 class="mt-1 font-display text-base font-bold text-navy">{{ ucwords($t->jenis_laundry) }} &middot; {{ ucfirst($t->jenis_pengerjaan) }}</h3>
                                <p class="mt-1 text-xs text-ink/70">{{ rtrim(rtrim(number_format((float) $t->total_kilo, 2, ',', '.'), '0'), ',') }} kg &middot;
                                    <span class="inline-block whitespace-nowrap rounded-full px-2 py-0.5 font-bold {{ $badgeCuci($t->status_cucian) }}">{{ $t->status_cucian }}</span></p>
                            </div>
                            <div class="text-right">
                                <p class="font-display text-xl font-bold text-navy">{{ $rp($t->total_harga) }}</p>
                                <span class="mt-1 inline-block whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $badgeBayar($t->status_bayar) }}">{{ $t->status_bayar }}</span>
                            </div>
                        </div>
                        <div class="mt-3">@include('pelanggan._bayar-aksi', ['p' => $t])</div>
                    </article>
                @empty
                    <div class="py-10 text-center">
                        <p class="font-display text-lg font-bold text-navy">Semua pesananmu sudah lunas</p>
                        <p class="mt-1 text-sm text-ink/70">Tagihan baru akan muncul di sini.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </main>

    {{-- ================= MODAL PEMBAYARAN (satu modal untuk semua tombol Bayar) ================= --}}
    <div id="bayarModal" class="fixed inset-0 z-[60] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="bayarJudul" hidden>
        <div data-bayar-tutup class="absolute inset-0 bg-ink/50 backdrop-blur-sm"></div>
        <form id="bayarForm" method="POST" action="" enctype="multipart/form-data"
            class="relative max-h-[92vh] w-full max-w-md overflow-y-auto rounded-3xl bg-white p-5 shadow-lift md:p-6">
            @csrf
            <input type="hidden" name="_bayar_id" id="bayarId" value="{{ $idBayarLama }}">

            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="bayarJudul" class="font-display text-lg font-bold text-navy">Bayar pesanan <span id="bayarKode"></span></h2>
                    <p class="mt-1 text-sm text-ink/70">Total tagihan <strong id="bayarTotal" class="text-navy"></strong></p>
                </div>
                <button type="button" data-bayar-tutup class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-ink/60 hover:bg-ice" aria-label="Tutup">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            @if ($errors->has('metode_bayar') || $errors->has('bukti_bayar'))
                <div class="mt-4 rounded-2xl bg-red-50 p-3 text-sm text-red-800" role="alert">
                    <ul class="list-disc pl-5">
                        @foreach (['metode_bayar', 'bukti_bayar'] as $f)@foreach ($errors->get($f) as $m)<li>{{ $m }}</li>@endforeach @endforeach
                    </ul>
                </div>
            @endif

            <fieldset class="mt-4">
                <legend class="text-sm font-bold text-navy">Metode pembayaran</legend>
                <div class="mt-2 grid grid-cols-2 gap-2">
                    @foreach (Pelanggan::METODE_BAYAR as $m)
                        <label class="cursor-pointer">
                            <input type="radio" name="metode_bayar" value="{{ $m }}" class="peer sr-only" required @checked(old('metode_bayar') === $m)>
                            <span class="flex min-h-[44px] items-center justify-center rounded-2xl bg-ice px-3 py-2 text-center text-sm font-bold text-navy ring-1 ring-navy/10 transition peer-checked:bg-navy peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-royal/40">{{ $m }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            {{-- Instruksi per metode (hanya data yang terisi di config/laundry.php) --}}
            <div class="mt-4 rounded-2xl bg-ice p-4 text-sm" aria-live="polite">
                <p id="bayarPilih" class="text-ink/70">Pilih metode pembayaran untuk melihat instruksinya.</p>
                @foreach ($instruksiBayar as $nama => $ins)
                    <div data-instruksi="{{ $nama }}" hidden>
                        @foreach ($ins['baris'] as $label => $nilai)
                            <div class="flex justify-between gap-3 py-0.5"><span class="text-ink/60">{{ $label }}</span><strong class="text-right text-navy">{{ $nilai }}</strong></div>
                        @endforeach
                        @if ($ins['gambar'])
                            <a href="{{ $ins['gambar'] }}" target="_blank" rel="noopener"><img src="{{ $ins['gambar'] }}" alt="Kode QRIS pembayaran" class="mx-auto mt-1 max-h-56 rounded-xl bg-white p-2"></a>
                        @endif
                        @if ($ins['catatan'])
                            <p class="text-ink/80">{{ $ins['catatan'] }}</p>
                        @endif
                        @if (! $ins['baris'] && ! $ins['gambar'] && ! $ins['catatan'])
                            <p class="text-ink/80">Hubungi admin untuk instruksi pembayaran.</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div id="bayarBukti" class="mt-4">
                <label for="bukti_bayar" class="text-sm font-bold text-navy">Bukti pembayaran <span class="font-normal text-ink/60">(opsional)</span></label>
                <input type="file" id="bukti_bayar" name="bukti_bayar" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                    class="field mt-1 block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-mist file:px-4 file:py-2 file:text-sm file:font-bold file:text-navy">
                <p class="mt-1 text-xs text-ink/60">JPG, PNG, atau PDF, maksimal 2 MB.</p>
            </div>

            <p class="mt-4 text-xs text-ink/60">Pembayaran dikonfirmasi oleh admin setelah kamu mengajukannya.</p>
            <button type="submit" id="bayarKirim" class="btn btn-sun mt-4 w-full disabled:opacity-60">Kirim pembayaran</button>
        </form>
    </div>

    <script>
    (function () {
        const TARIF = @json(Pelanggan::TARIF);
        const BIAYA_ANTAR = @json(Pelanggan::BIAYA_ANTAR_JEMPUT);
        const DURASI = @json(Pelanggan::DURASI_JAM);
        const DURASI_EXPRESS = @json(Pelanggan::DURASI_EXPRESS);
        const jamLabel = j => (j >= 24 && j % 24 === 0) ? j + ' jam (' + (j / 24) + ' hari)' : j + ' jam';
        const durasiJam = (jenis, kerja) => jenis === 'laundry express' ? (DURASI_EXPRESS[kerja] || DURASI[jenis]) : (DURASI[jenis] || DURASI['laundry kiloan']);
        const INITIAL_TAB = @json($tab);
        const HAS_SERVER_OLD = {{ old('jenis_laundry') ? 'true' : 'false' }};
        const STATUS_URL = @json(route('portal.status'));
        const BAYAR_LAMA = @json($errors->has('metode_bayar') || $errors->has('bukti_bayar') ? $idBayarLama : null);
        const rupiah = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
        const $ = (s, r = document) => r.querySelector(s);
        const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

        /* ---- Tab ---- */
        const tabs = $$('.portal-tab');
        function openTab(key, push) {
            tabs.forEach(t => {
                const on = t.dataset.tab === key;
                t.setAttribute('aria-selected', on);
                t.tabIndex = on ? 0 : -1;
                t.classList.toggle('bg-navy', on); t.classList.toggle('text-white', on);
                t.classList.toggle('text-navy', !on);
                $('#panel-' + t.dataset.tab).hidden = !on;
            });
            if (push) { const u = new URL(location.href); u.searchParams.set('tab', key); u.searchParams.delete('page'); history.replaceState(null, '', u); }
        }
        tabs.forEach((t, i) => {
            t.addEventListener('click', () => openTab(t.dataset.tab, true));
            t.addEventListener('keydown', e => {
                const k = { ArrowRight: 1, ArrowLeft: -1 }[e.key]; if (!k) return;
                const n = tabs[(i + k + tabs.length) % tabs.length]; n.focus(); openTab(n.dataset.tab, true);
            });
        });
        document.addEventListener('click', e => { const b = e.target.closest('[data-open-tab]'); if (b) openTab(b.dataset.openTab, true); });
        openTab(INITIAL_TAB, false);

        /* ---- Form: estimasi, antar-jemput, draft dari landing ---- */
        const form = $('#resForm');
        const radio = n => (form.querySelector(`input[name="${n}"]:checked`) || {}).value || '';
        const setRadio = (n, v) => { const el = form.querySelector(`input[name="${n}"][value="${v}"]`); if (el) el.checked = true; };
        const alamat = $('#alamat'), box = $('#boxAlamat');

        function hitung() {
            const tarif = (TARIF[radio('jenis_laundry')] || {})[radio('jenis_pengerjaan')] || 0;
            const kilo = parseFloat(form.total_kilo.value) || 0;
            const antar = radio('antar_jemput') === '1';
            $('#sumTarif').textContent = rupiah(tarif) + '/kg';
            $('#sumKilo').textContent = kilo + ' kg';
            const cucian = Math.round(tarif * kilo), biayaAntar = antar ? BIAYA_ANTAR : 0;
            $('#sumCucian').textContent = rupiah(cucian);
            $('#sumAntar').textContent = antar ? 'Antar-jemput' : 'Antar sendiri';
            $('#sumBiayaAntar').textContent = rupiah(biayaAntar);
            $('#sumEstimasi').textContent = radio('jenis_laundry') ? jamLabel(durasiJam(radio('jenis_laundry'), radio('jenis_pengerjaan'))) : '-';
            $('#sumTotal').textContent = rupiah(cucian + biayaAntar);
            box.hidden = !antar; alamat.required = antar;
        }
        form.addEventListener('input', hitung);
        form.addEventListener('change', hitung);

        const KEY = 'dl_reservasi_draft';   // draft yang disimpan form reservasi di landing page
        if (!HAS_SERVER_OLD) {
            try {
                const d = JSON.parse(localStorage.getItem(KEY) || 'null');
                if (d) {
                    ['jenis_laundry', 'jenis_pengerjaan'].forEach(k => d[k] && setRadio(k, d[k]));
                    ['total_kilo', 'deskripsi_layanan'].forEach(k => { if (d[k]) form[k].value = d[k]; });
                    ['nomor_hp', 'alamat'].forEach(k => { if (d[k] && !form[k].value) form[k].value = d[k]; });
                }
            } catch (e) {}
        }
        form.addEventListener('submit', () => { try { localStorage.removeItem(KEY); } catch (e) {} });
        hitung();

        /* ---- Status real-time: ambil ulang kartu pesanan aktif tiap 15 detik ---- */
        const aktif = $('#aktif');
        async function segarkan() {
            if (document.hidden) return;
            try {
                const r = await fetch(STATUS_URL, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                if (r.redirected || r.status === 401 || r.status === 419) { location.reload(); return; }   // sesi habis
                if (!r.ok) return;
                aktif.innerHTML = await r.text();
                $('#cntAktif').textContent = $$('[data-pesanan]', aktif).length;
                $('#stamp').textContent = 'Terakhir: ' + new Date().toLocaleTimeString('id-ID');
            } catch (e) { /* jaringan putus: coba lagi pada siklus berikutnya */ }
        }
        setInterval(segarkan, 15000);

        /* ---- Modal pembayaran: event delegation (tombol di #aktif diganti ulang oleh polling) ---- */
        const modal = $('#bayarModal'), bForm = $('#bayarForm'), bKirim = $('#bayarKirim');
        const bBukti = $('#bayarBukti'), bFile = $('#bukti_bayar');
        let pemicu = null;

        function tampilInstruksi() {
            const m = (bForm.querySelector('input[name="metode_bayar"]:checked') || {}).value || '';
            $$('[data-instruksi]', modal).forEach(el => { el.hidden = el.dataset.instruksi !== m; });
            $('#bayarPilih').hidden = m !== '';
            const tunai = m === 'Tunai di Outlet';
            bBukti.hidden = tunai; bFile.disabled = tunai;
        }
        function bukaBayar(d, pemicuEl) {
            pemicu = pemicuEl || null;
            bForm.action = d.url;
            $('#bayarId').value = d.id;
            $('#bayarKode').textContent = d.kode;
            $('#bayarTotal').textContent = rupiah(Number(d.total));
            bKirim.disabled = false; bKirim.textContent = 'Kirim pembayaran';
            tampilInstruksi();
            modal.hidden = false;
            document.body.classList.add('overflow-hidden');
            const f = bForm.querySelector('input[name="metode_bayar"]:checked') || bForm.querySelector('input[name="metode_bayar"]');
            if (f) f.focus();
        }
        function tutupBayar() {
            modal.hidden = true;
            document.body.classList.remove('overflow-hidden');
            if (pemicu && document.contains(pemicu)) pemicu.focus();
        }
        document.addEventListener('click', e => {
            const b = e.target.closest('[data-bayar]');
            if (b) { bForm.reset(); bukaBayar(b.dataset, b); return; }
            if (e.target.closest('[data-bayar-tutup]')) tutupBayar();
        });
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && !modal.hidden) tutupBayar(); });
        bForm.addEventListener('change', tampilInstruksi);
        bForm.addEventListener('submit', () => { bKirim.disabled = true; bKirim.textContent = 'Mengirim...'; });
        window.addEventListener('pageshow', () => { bKirim.disabled = false; bKirim.textContent = 'Kirim pembayaran'; });

        // Validasi gagal: buka lagi modal pesanan yang sama dengan pilihan metode sebelumnya
        if (BAYAR_LAMA) {
            const b = document.querySelector('[data-bayar][data-id="' + BAYAR_LAMA + '"]');
            if (b) bukaBayar(b.dataset, b);
        }
        document.addEventListener('visibilitychange', () => { if (!document.hidden) segarkan(); });
    })();
    </script>

    @include('partials.notif-permission-modal')
</body>

</html>
