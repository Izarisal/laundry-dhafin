@extends('layouts.admin.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $kg = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');

        $depan = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();

        // Penanda perubahan omzet vs bulan lalu
        if ($perubahan === null || $perubahan == 0) {
            $kelasDelta = 'dl-delta--flat';
            $tandaDelta = $perubahan === null ? '—' : '0%';
        } else {
            $kelasDelta = $perubahan > 0 ? 'dl-delta--up' : 'dl-delta--down';
            $tandaDelta = ($perubahan > 0 ? '▲ ' : '▼ ') . number_format(abs($perubahan), 1, ',', '.') . '%';
        }

        $ikon = [
            'dompet' => '<path d="M20 12V8a2 2 0 0 0-2-2H5a2 2 0 0 1 0-4h12v4"/><path d="M3 5v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-3"/><path d="M21 12h-4a2 2 0 0 0 0 4h4z"/>',
            'tren'   => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
            'tas'    => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
            'jam'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        ];
        $svg = fn ($k) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ikon[$k] . '</svg>';

        $urutanStatus = \App\Models\Pelanggan::STATUS;

        $tabDash = [
            ['key' => 'ringkasan', 'label' => 'Ringkasan'],
            ['key' => 'rekap',     'label' => 'Rekap Bulanan'],
            ['key' => 'terbaru',   'label' => 'Pesanan Terbaru'],
        ];
        $tabAktif = in_array(request('tab'), array_column($tabDash, 'key'), true) ? request('tab') : 'ringkasan';
    @endphp

    {{-- Judul + filter tahun --}}
    <div class="dl-pagehead">
        <div>
            <h1>Halo, {{ $depan }}! 👋</h1>
            <p>Ringkasan pendapatan dan pesanan Dhafin Laundry.</p>
        </div>
        <div class="d-flex flex-wrap align-items-end gap-2">
            <form method="GET"
                action="{{ route('admin.dashboard') }}"
                class="dl-filter">

                <input type="hidden" name="tab" value="{{ $tabAktif }}" data-tab-input>

                <label for="filterTahun">Tahun rekap</label>

                <select id="filterTahun"
                        name="tahun"
                        class="form-select form-select-sm"
                        onchange="this.form.submit()">
                    @foreach ($tahunTersedia as $t)
                        <option value="{{ $t }}" @selected($t === $tahun)>
                            {{ $t }}
                        </option>
                    @endforeach
                </select>

                <noscript>
                    <button type="submit" class="btn btn-secondary btn-sm">
                        Terapkan
                    </button>
                </noscript>
            </form>

            <a href="{{ route('pelanggan.create') }}" class="btn btn-success btn-sm">＋ Tambah Pesanan</a>
        </div>
    </div>

    {{-- KPI utama (bulan berjalan; tidak terpengaruh filter tahun) --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dl-kpi">
                <div class="dl-kpi__top">
                    <span class="dl-kpi__label">Pendapatan Bulan Ini</span>
                    <span class="dl-kpi__icon dl-kpi__icon--navy">{!! $svg('dompet') !!}</span>
                </div>
                <div class="dl-kpi__value">{{ $rp($bulanIni['omzet']) }}</div>
                <div class="dl-kpi__sub">{{ $namaBulanIni }} {{ $tahunIni }}</div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dl-kpi">
                <div class="dl-kpi__top">
                    <span class="dl-kpi__label">Vs Bulan Lalu</span>
                    <span class="dl-kpi__icon dl-kpi__icon--{{ $perubahan !== null && $perubahan < 0 ? 'red' : 'green' }}">{!! $svg('tren') !!}</span>
                </div>
                <div class="dl-kpi__value"><span class="dl-delta {{ $kelasDelta }}" style="font-size:1.05rem">{{ $tandaDelta }}</span></div>
                <div class="dl-kpi__sub">
                    @if ($perubahan === null)
                        Belum ada omzet bulan lalu
                    @else
                        Bulan lalu: {{ $rp($bulanLalu['omzet']) }}
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dl-kpi">
                <div class="dl-kpi__top">
                    <span class="dl-kpi__label">Pesanan Bulan Ini</span>
                    <span class="dl-kpi__icon dl-kpi__icon--amber">{!! $svg('tas') !!}</span>
                </div>
                <div class="dl-kpi__value">{{ number_format($bulanIni['transaksi'], 0, ',', '.') }}</div>
                <div class="dl-kpi__sub">Bulan lalu: {{ number_format($bulanLalu['transaksi'], 0, ',', '.') }} pesanan</div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dl-kpi">
                <div class="dl-kpi__top">
                    <span class="dl-kpi__label">Sedang Diproses</span>
                    <span class="dl-kpi__icon dl-kpi__icon--amber">{!! $svg('jam') !!}</span>
                </div>
                <div class="dl-kpi__value">{{ number_format($diproses, 0, ',', '.') }}</div>
                <div class="dl-kpi__sub">+ {{ number_format($siap, 0, ',', '.') }} siap diantar/diambil</div>
            </div>
        </div>
    </div>

    @include('partials.tabs', ['tabs' => $tabDash, 'aktif' => $tabAktif, 'tipe' => 'button', 'panelPrefix' => 'dash', 'label' => 'Bagian dashboard'])

    {{-- Panel: Ringkasan (grafik + ringkasan tahun) --}}
    <div id="dash-ringkasan" class="dl-tabpanel" role="tabpanel" aria-labelledby="tab-dash-ringkasan" data-tabpanel="ringkasan" @if ($tabAktif !== 'ringkasan') hidden @endif>
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="dl-panel h-100">
                <div class="dl-panel__head">
                    <h2>Pendapatan Bulanan {{ $tahun }}</h2>
                    <div class="dl-seg" role="group" aria-label="Jenis grafik">
                        <button type="button" class="is-on" data-chart-type="bar">Bar</button>
                        <button type="button" data-chart-type="line">Line</button>
                    </div>
                </div>
                <div class="dl-panel__body">
                    <div class="dl-chart-wrap">
                        <canvas id="chartOmzet" role="img" aria-label="Grafik omzet per bulan tahun {{ $tahun }}. Rinciannya ada pada tabel di bawah."></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="dl-panel h-100">
                <div class="dl-panel__head"><h2>Ringkasan {{ $tahun }}</h2></div>
                <div class="dl-panel__body">
                    <ul class="dl-stats">
                        <li><span>Total omzet</span><strong class="big">{{ $rp($totalTahun['omzet']) }}</strong></li>
                        <li><span>Sudah lunas</span><strong>{{ $rp($totalTahun['lunas']) }}</strong></li>
                        <li><span>Belum dibayar</span><strong>{{ $rp($totalTahun['omzet'] - $totalTahun['lunas']) }}</strong></li>
                        <li><span>Total transaksi</span><strong>{{ number_format($totalTahun['transaksi'], 0, ',', '.') }}</strong></li>
                        <li><span>Total berat</span><strong>{{ $kg($totalTahun['kilo']) }} kg</strong></li>
                        <li>
                            <span>Bulan terbaik</span>
                            <strong>{{ $bulanTerbaik ? $bulanTerbaik['nama'] . ' · ' . $rp($bulanTerbaik['omzet']) : '—' }}</strong>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    </div>

    {{-- Panel: Rekap Bulanan --}}
    <div id="dash-rekap" class="dl-tabpanel" role="tabpanel" aria-labelledby="tab-dash-rekap" data-tabpanel="rekap" @if ($tabAktif !== 'rekap') hidden @endif>
    <div class="dl-panel mb-4">
        <div class="dl-panel__head">
            <h2>Rekapitulasi Pendapatan {{ $tahun }}</h2>
            <small>Omzet = total harga seluruh pesanan yang masuk pada bulan tersebut</small>
        </div>
        <div class="table-responsive">
            <table class="table align-middle text-nowrap">
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th class="num">Transaksi</th>
                        <th class="num">Total Berat</th>
                        <th class="num">Sudah Lunas</th>
                        <th class="num">Total Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rekap as $nomor => $b)
                        @php $sekarangBaris = $tahun === $tahunIni && $b['bulan'] === $namaBulanIni; @endphp
                        <tr class="{{ $sekarangBaris ? 'is-now' : '' }} {{ $b['transaksi'] === 0 ? 'is-zero' : '' }}">
                            <td class="fw-bold">{{ $b['bulan'] }} @if ($sekarangBaris)<span class="lw-chip lw-chip--admin ms-1">bulan ini</span>@endif</td>
                            <td class="num">{{ $b['transaksi'] }}</td>
                            <td class="num">{{ $b['transaksi'] ? $kg($b['kilo']) . ' kg' : '—' }}</td>
                            <td class="num">{{ $b['transaksi'] ? $rp($b['lunas']) : '—' }}</td>
                            <td class="num fw-bold">{{ $b['transaksi'] ? $rp($b['omzet']) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total {{ $tahun }}</td>
                        <td class="num">{{ number_format($totalTahun['transaksi'], 0, ',', '.') }}</td>
                        <td class="num">{{ $kg($totalTahun['kilo']) }} kg</td>
                        <td class="num">{{ $rp($totalTahun['lunas']) }}</td>
                        <td class="num">{{ $rp($totalTahun['omzet']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    </div>

    {{-- Panel: Pesanan Terbaru + ubah status cepat --}}
    <div id="dash-terbaru" class="dl-tabpanel" role="tabpanel" aria-labelledby="tab-dash-terbaru" data-tabpanel="terbaru" @if ($tabAktif !== 'terbaru') hidden @endif>
    <div class="dl-panel mb-4">
        <div class="dl-panel__head">
            <h2>Pesanan Terbaru</h2>
            <a href="{{ route('pelanggan.index') }}" class="small fw-bold">Lihat semua &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="table align-middle text-nowrap">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Layanan</th>
                        <th>Berat</th>
                        <th>Total</th>
                        <th>Bayar</th>
                        <th>Status</th>
                        <th>Ubah Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($terbaru as $p)
                        @php
                            // Tahap berikutnya; "Disetrika" dilewati untuk pesanan "cuci aja"
                            $i       = array_search($p->status_cucian, $urutanStatus, true);
                            $berikut = ($i !== false && isset($urutanStatus[$i + 1])) ? $urutanStatus[$i + 1] : null;
                            if ($berikut === \App\Models\Pelanggan::STATUS_DISETRIKA && ! $p->perluSetrika()) {
                                $berikut = \App\Models\Pelanggan::STATUS_SIAP;
                            }
                            $labelBerikut = $berikut === \App\Models\Pelanggan::STATUS_SIAP ? $p->labelSiap() : $berikut;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $p->nama }}</div>
                                <div class="dl-code">{{ $p->kode() }} &middot; {{ $p->created_at->format('d/m/Y H:i') }}</div>
                            </td>
                            <td>{{ ucfirst($p->jenis_laundry) }} <span class="text-muted">&middot; {{ $p->jenis_pengerjaan }}</span></td>
                            <td>{{ $kg($p->total_kilo) }} kg</td>
                            <td class="fw-bold">{{ $rp($p->total_harga) }}</td>
                            <td>@include('partials.badge-bayar', ['status' => $p->status_bayar])</td>
                            <td>@include('partials.badge-status', ['status' => $p->status_cucian])</td>
                            <td>
                                <div class="dl-quick">
                                    @if ($berikut)
                                        <form action="{{ route('pelanggan.status', $p) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status_cucian" value="{{ $berikut }}">
                                            <button type="submit" class="btn btn-primary btn-sm">{{ $labelBerikut }} &rarr;</button>
                                        </form>
                                    @else
                                        <span class="dl-done">✓ Selesai</span>
                                    @endif

                                    <form action="{{ route('pelanggan.status', $p) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status_cucian" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Pilih status untuk pesanan {{ $p->kode() }}">
                                            @foreach ($urutanStatus as $s)
                                                <option value="{{ $s }}" @selected($p->status_cucian === $s)>{{ $s }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Belum ada pesanan. 🧺</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            var canvas = document.getElementById('chartOmzet');
            if (!canvas || typeof Chart === 'undefined') return;

            var labels    = @json($grafik['label']);
            var omzet     = @json($grafik['omzet']);
            var transaksi = @json($grafik['transaksi']);
            var aktif     = @json($grafik['bulanAktif']); // indeks bulan berjalan atau null

            var NAVY = '#1E3A8A', AMBER = '#F59E0B', GRID = '#E2E8F0';
            var rp      = function (n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(n); };
            var ringkas = function (n) { return new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 }).format(n); };

            Chart.defaults.font.family = "'Figtree', system-ui, sans-serif";
            Chart.defaults.color = '#64748B';

            var chart = null;
            window.dlChartOmzet = function () { return chart; };

            function bangun(tipe) {
                if (chart) chart.destroy();
                var garis = tipe === 'line';

                chart = new Chart(canvas, {
                    type: tipe,
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Omzet',
                            data: omzet,
                            backgroundColor: garis
                                ? 'rgba(30, 58, 138, .10)'
                                : omzet.map(function (_, i) { return i === aktif ? AMBER : NAVY; }),
                            borderColor: NAVY,
                            borderWidth: garis ? 2.5 : 0,
                            borderRadius: garis ? 0 : 8,
                            maxBarThickness: 38,
                            fill: garis,
                            tension: .35,
                            pointRadius: garis ? 4 : 0,
                            pointBackgroundColor: omzet.map(function (_, i) { return i === aktif ? AMBER : NAVY; }),
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                padding: 10,
                                callbacks: {
                                    label: function (c) { return ' ' + rp(c.parsed.y); },
                                    afterLabel: function (c) { return ' ' + transaksi[c.dataIndex] + ' transaksi'; }
                                }
                            }
                        },
                        scales: {
                            x: { grid: { display: false }, border: { display: false } },
                            y: {
                                beginAtZero: true,
                                border: { display: false },
                                grid: { color: GRID },
                                ticks: { callback: function (v) { return ringkas(v); }, maxTicksLimit: 6 }
                            }
                        }
                    }
                });
            }

            bangun('bar');

            // Setelah panel Ringkasan tampil lagi, ukur ulang kanvas
            window.dlResizeChart = function () { if (chart) { chart.resize(); chart.update('none'); } };

            document.querySelectorAll('[data-chart-type]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('[data-chart-type]').forEach(function (b) { b.classList.toggle('is-on', b === btn); });
                    bangun(btn.getAttribute('data-chart-type'));
                });
            });
        })();
    </script>
    <script>
        (function () {
            var nav = document.querySelector('[data-dl-tabs]');
            if (!nav) return;
            var tabs   = Array.prototype.slice.call(nav.querySelectorAll('[data-tab]'));
            var panels = document.querySelectorAll('[data-tabpanel]');
            var input  = document.querySelector('[data-tab-input]');

            function pilih(key, fokus) {
                tabs.forEach(function (t) {
                    var on = t.getAttribute('data-tab') === key;
                    t.classList.toggle('is-active', on);
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                    t.setAttribute('tabindex', on ? '0' : '-1');
                    if (on && fokus) t.focus();
                });
                panels.forEach(function (p) { p.hidden = p.getAttribute('data-tabpanel') !== key; });
                if (input) input.value = key;

                try {
                    var u = new URL(window.location.href);
                    u.searchParams.set('tab', key);
                    history.replaceState(null, '', u.toString());
                } catch (e) {}

                if (key === 'ringkasan' && window.dlResizeChart) window.dlResizeChart();
            }

            tabs.forEach(function (t, i) {
                t.addEventListener('click', function () { pilih(t.getAttribute('data-tab'), false); });
                t.addEventListener('keydown', function (e) {
                    var j = null;
                    if (e.key === 'ArrowRight') j = (i + 1) % tabs.length;
                    else if (e.key === 'ArrowLeft') j = (i - 1 + tabs.length) % tabs.length;
                    else if (e.key === 'Home') j = 0;
                    else if (e.key === 'End') j = tabs.length - 1;
                    if (j !== null) { e.preventDefault(); pilih(tabs[j].getAttribute('data-tab'), true); }
                });
            });
        })();
    </script>
@endpush
