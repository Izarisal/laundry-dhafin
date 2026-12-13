@extends('layouts.admin.app')

@section('title', 'Antar/Jemput')

@section('content')
    @php
        $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $kg = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');

        $urlTab = fn ($t) => route('antar-jemput.index', array_filter(['tab' => $t === 'siap' ? null : $t, 'q' => request('q')], fn ($v) => filled($v)));
        $tabs = [
            ['key' => 'siap',    'label' => 'Siap Diantar/Dijemput', 'url' => $urlTab('siap'),    'count' => $jumlahSiap],
            ['key' => 'riwayat', 'label' => 'Riwayat Terantar',      'url' => $urlTab('riwayat'), 'count' => $jumlahRiwayat],
        ];
        $riwayat = $tab === 'riwayat';
    @endphp

    @include('partials.page-header', [
        'judul' => 'Antar/Jemput',
        'sub'   => $jumlahSiap > 0 ? $jumlahSiap . ' pesanan siap diantar kurir.' : 'Tidak ada pesanan yang menunggu diantar.',
    ])

    @include('partials.tabs', ['tabs' => $tabs, 'aktif' => $tab, 'label' => 'Daftar antar-jemput'])

    <div class="card border-0 shadow mb-4">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('antar-jemput.index') }}" class="row g-2">
                @if ($riwayat)
                    <input type="hidden" name="tab" value="riwayat">
                @endif
                <div class="col-12 col-md-9">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                        placeholder="Cari nama / nomor HP / alamat" aria-label="Cari antar-jemput">
                </div>
                <div class="col-12 col-md-3 d-grid d-md-flex gap-2">
                    <button class="btn btn-primary" type="submit">Cari</button>
                    <a href="{{ route('antar-jemput.index', $riwayat ? ['tab' => 'riwayat'] : []) }}" class="btn btn-outline-gray-600">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-centered table-nowrap mb-0 rounded">
                <thead class="thead-light">
                    <tr>
                        <th class="border-0">Pesanan</th>
                        <th class="border-0">Pelanggan</th>
                        <th class="border-0">Alamat</th>
                        <th class="border-0">Layanan</th>
                        <th class="border-0">Total</th>
                        <th class="border-0">Pembayaran</th>
                        <th class="border-0">{{ $riwayat ? 'Selesai' : 'Siap Sejak' }}</th>
                        <th class="border-0">Bukti Pengantaran</th>
                        @unless ($riwayat)<th class="border-0 rounded-end">Aksi</th>@endunless
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dataPesanan as $p)
                        @php $lunas = $p->status_bayar === \App\Models\Pelanggan::BAYAR_LUNAS; @endphp
                        <tr>
                            <td><span class="dl-code">{{ $p->kode() }}</span></td>
                            <td>
                                <div class="fw-bold">{{ $p->nama }}</div>
                                <div class="small">
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $p->nomor_hp) }}">{{ $p->nomor_hp }}</a>
                                    &middot;
                                    <a href="https://wa.me/{{ $p->nomorWa() }}" target="_blank" rel="noopener">WhatsApp</a>
                                </div>
                            </td>
                            <td class="text-wrap" style="min-width:220px;max-width:320px">{{ $p->alamat }}</td>
                            <td>{{ ucfirst($p->jenis_laundry) }}<br><small class="text-muted">{{ $p->jenis_pengerjaan }} &middot; {{ $kg($p->total_kilo) }} kg</small></td>
                            <td class="fw-bold">{{ $rp($p->total_harga) }}
                                @if (($r = $p->rincianBiaya()) && $r['antar_jemput'] > 0)
                                    <div class="small fw-normal text-muted text-wrap">{{ $rp($r['cucian']) }} + antar-jemput {{ $rp($r['antar_jemput']) }}</div>
                                @endif
                            </td>
                            <td>
                                @include('partials.badge-bayar', ['status' => $p->status_bayar])
                                @if ($p->status_bayar === \App\Models\Pelanggan::BAYAR_BELUM && ! $riwayat)
                                    <div class="small text-muted mt-1">Tagih {{ $rp($p->total_harga) }}</div>
                                @endif
                            </td>
                            <td>{{ $p->updated_at->format('d/m/Y H:i') }}</td>
                            <td class="text-wrap">@include('partials.bukti-antar', ['p' => $p, 'upload' => true])</td>
                            @unless ($riwayat)
                                <td>
                                    <form action="{{ route('antar-jemput.selesai', $p) }}" method="POST"
                                        onsubmit="return confirm('Tandai pesanan {{ $p->kode() }} ({{ e($p->nama) }}) sudah terantar dan selesai?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-success btn-sm text-white">Tandai Selesai</button>
                                    </form>
                                </td>
                            @endunless
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $riwayat ? 8 : 9 }}" class="text-center text-muted py-5">
                                @if (request()->filled('q'))
                                    Tidak ada hasil untuk &ldquo;{{ request('q') }}&rdquo;.
                                @elseif ($riwayat)
                                    Belum ada pesanan yang selesai diantar. 🛵
                                @else
                                    Belum ada cucian yang menunggu diantar. Pesanan antar-jemput muncul di sini begitu statusnya siap. 🛵
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($dataPesanan->hasPages())
            <div class="card-footer">{{ $dataPesanan->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
