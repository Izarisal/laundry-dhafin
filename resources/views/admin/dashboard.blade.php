@extends('layouts.admin.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $total   = max(1, $jumlah['total']);
        $pct     = fn ($n) => round($n / $total * 100, 1);
        $kpi = [
            ['Total Pesanan', $jumlah['total'],    'var(--lw-lilac)', '🧺'],
            ['Diproses',      $jumlah['diproses'], 'var(--lw-lemon)', '🫧'],
            ['Siap Diantar/Diambil', $jumlah['selesai'],  '#B7F0D2',         '✨'],
            ['Selesai',       $jumlah['diambil'],  'var(--lw-sky)',   '📦'],
        ];
    @endphp

    {{-- Sapaan --}}
    <section class="lw-hero">
        <div>
            <h2>Halo, {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first() }}! 👋</h2>
            <p>{{ $isAdmin ? 'Ringkasan seluruh transaksi laundry hari ini. Ubah status pesanan agar pelanggan bisa memantau.' : 'Ringkasan pesananmu. Pantau status cucian atau buat pesanan baru kapan saja.' }}</p>
        </div>
        <span class="lw-hero__emoji d-none d-sm-grid" aria-hidden="true">🧺</span>
    </section>

    {{-- KPI --}}
    <div class="row g-3 mb-4">
        @foreach ($kpi as [$label, $angka, $warna, $emoji])
            <div class="col-6 col-xl-3">
                <div class="lw-kpi" style="background: {{ $warna }}">
                    <div class="lw-kpi__icon" aria-hidden="true">{{ $emoji }}</div>
                    <div class="lw-kpi__label">{{ $label }}</div>
                    <div class="lw-kpi__value">{{ $angka }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        {{-- Distribusi status --}}
        <div class="col-lg-8">
            <div class="lw-panel h-100">
                <div class="lw-panel__head"><h2>Status cucian</h2><span class="small text-muted">Total nilai transaksi: <strong class="text-dark">Rp {{ number_format($totalHarga, 0, ',', '.') }}</strong></span></div>
                <div class="lw-panel__body">
                    @if ($jumlah['total'] > 0)
                        <div class="lw-bar" role="img" aria-label="Distribusi status cucian">
                            <span style="width: {{ $pct($jumlah['diproses']) }}%; background: var(--lw-lemon)"></span>
                            <span style="width: {{ $pct($jumlah['selesai']) }}%; background: #B7F0D2"></span>
                            <span style="width: {{ $pct($jumlah['diambil']) }}%; background: var(--lw-lilac)"></span>
                        </div>
                        <div class="lw-legend">
                            <span><i style="background: var(--lw-lemon)"></i>Diproses ({{ $jumlah['diproses'] }})</span>
                            <span><i style="background:#B7F0D2"></i>Siap Diantar/Diambil ({{ $jumlah['selesai'] }})</span>
                            <span><i style="background: var(--lw-lilac)"></i>Selesai ({{ $jumlah['diambil'] }})</span>
                        </div>
                    @else
                        <p class="mb-0 text-muted">Belum ada pesanan untuk ditampilkan.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Aksi cepat --}}
        <div class="col-lg-4">
            <div class="lw-panel h-100">
                <div class="lw-panel__head"><h2>Aksi cepat</h2></div>
                <div class="lw-panel__body lw-quick">
                    @if ($isAdmin)
                        <a href="{{ route('pelanggan.create') }}" class="btn btn-success">＋ Tambah Pesanan</a>
                        <a href="{{ route('pelanggan.index') }}" class="btn btn-secondary">Data Pesanan</a>
                        <a href="{{ route('user.index') }}" class="btn btn-secondary">Data User / Staff</a>
                    @else
                        <a href="{{ route('pesanan.create') }}" class="btn btn-success">＋ Buat Pesanan Baru</a>
                        <a href="{{ route('pesanan.index') }}" class="btn btn-secondary">Pesanan Saya</a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Pesanan terbaru --}}
    <div class="lw-panel mb-4">
        <div class="lw-panel__head">
            <h2>Pesanan terbaru</h2>
            <a href="{{ $isAdmin ? route('pelanggan.index') : route('pesanan.index') }}" class="small fw-bold">Lihat semua &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="table align-middle text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama</th>
                        <th>Layanan</th>
                        <th>Kilo</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($terbaru as $p)
                        <tr>
                            <td>{{ $p->created_at->format('d/m/Y') }}</td>
                            <td class="fw-bold">{{ $p->nama }}</td>
                            <td>{{ ucfirst($p->jenis_laundry) }} <span class="text-muted">&middot; {{ $p->jenis_pengerjaan }}</span></td>
                            <td>{{ rtrim(rtrim($p->total_kilo, '0'), '.') }} kg</td>
                            <td>Rp {{ number_format($p->total_harga, 0, ',', '.') }}</td>
                            <td>@include('partials.badge-status', ['status' => $p->status_cucian])</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">Belum ada pesanan. 🧺</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
