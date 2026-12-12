@extends('layouts.admin.app')

@section('title', 'Transaksi Laundry')

@section('content')
    @include('partials.page-header', [
        'judul' => 'Transaksi Laundry',
        'sub' => 'Daftar seluruh pesanan & status cucian.',
        'tombol' => ['url' => route('pelanggan.create'), 'teks' => 'Tambah Pesanan', 'kelas' => 'btn-success text-white'],
    ])

    @php
        $statusAktif = in_array(request('status'), \App\Models\Pelanggan::STATUS, true) ? request('status') : '';
        $kataCari    = request('q');
        $urlTab      = fn ($status) => route('pelanggan.index', array_filter(['status' => $status, 'bayar' => $bayarAktif, 'q' => $kataCari], fn ($v) => filled($v)));
        $urlBayar    = fn ($bayar) => route('pelanggan.index', array_filter(['status' => $statusAktif, 'bayar' => $bayar, 'q' => $kataCari], fn ($v) => filled($v)));
        $chipBayar   = [
            ['', 'Semua pembayaran', $totalSemua],
            [\App\Models\Pelanggan::BAYAR_BELUM, 'Belum Dibayar', (int) ($hitungBayar[\App\Models\Pelanggan::BAYAR_BELUM] ?? 0)],
            [\App\Models\Pelanggan::BAYAR_MENUNGGU, 'Menunggu Konfirmasi', (int) ($hitungBayar[\App\Models\Pelanggan::BAYAR_MENUNGGU] ?? 0)],
            [\App\Models\Pelanggan::BAYAR_LUNAS, 'Lunas', (int) ($hitungBayar[\App\Models\Pelanggan::BAYAR_LUNAS] ?? 0)],
        ];

        $tabs = [['key' => '', 'label' => 'Semua', 'url' => $urlTab(''), 'count' => $totalSemua]];
        foreach (\App\Models\Pelanggan::STATUS as $s) {
            $tabs[] = ['key' => $s, 'label' => $s, 'url' => $urlTab($s), 'count' => (int) ($hitungStatus[$s] ?? 0)];
        }
    @endphp

    @include('partials.tabs', ['tabs' => $tabs, 'aktif' => $statusAktif, 'label' => 'Filter status pesanan'])

    <div class="dl-chips" role="group" aria-label="Filter pembayaran">
        @foreach ($chipBayar as [$nilai, $label, $jumlah])
            <a href="{{ $urlBayar($nilai) }}" class="dl-chip {{ $bayarAktif === $nilai ? 'is-active' : '' }} {{ $nilai === \App\Models\Pelanggan::BAYAR_MENUNGGU && $jumlah > 0 ? 'is-alert' : '' }}"
                @if ($bayarAktif === $nilai) aria-current="true" @endif>{{ $label }} <span class="dl-chip__n">{{ $jumlah }}</span></a>
        @endforeach
    </div>

    <div class="card border-0 shadow mb-4">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('pelanggan.index') }}" class="row g-2">
                @if ($statusAktif !== '')
                    <input type="hidden" name="status" value="{{ $statusAktif }}">
                @endif
                @if ($bayarAktif !== '')
                    <input type="hidden" name="bayar" value="{{ $bayarAktif }}">
                @endif
                <div class="col-12 col-md-9">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                        placeholder="Cari nama / nomor HP" aria-label="Cari nama atau nomor HP">
                </div>
                <div class="col-12 col-md-3 d-grid d-md-flex gap-2">
                    <button class="btn btn-primary" type="submit">Cari</button>
                    <a href="{{ route('pelanggan.index') }}" class="btn btn-outline-gray-600">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-centered table-nowrap mb-0 rounded">
                <thead class="thead-light">
                    <tr>
                        <th class="border-0">#</th>
                        <th class="border-0">Pelanggan</th>
                        <th class="border-0">Kontak</th>
                        <th class="border-0">Layanan</th>
                        <th class="border-0">Kilo</th>
                        <th class="border-0">Total Harga</th>
                        <th class="border-0">Pembayaran</th>
                        <th class="border-0">Status</th>
                        <th class="border-0 rounded-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dataPelanggan as $p)
                        <tr>
                            <td>{{ $p->pelanggan_id }}</td>
                            <td>
                                <div class="fw-bold">{{ $p->nama }}</div>
                                <div class="small text-muted text-wrap" style="max-width:220px">{{ $p->alamat }}</div>
                                @if ($p->deskripsi_layanan)
                                    <div class="small fst-italic text-wrap" style="max-width:220px">"{{ $p->deskripsi_layanan }}"</div>
                                @endif
                            </td>
                            <td>{{ $p->nomor_hp }}</td>
                            <td>{{ ucfirst($p->jenis_laundry) }}<br><small class="text-muted">{{ $p->jenis_pengerjaan }}</small>
                                <div class="mt-1"><span class="badge {{ $p->antar_jemput ? 'bg-info' : 'bg-secondary' }}">{{ $p->antar_jemput ? 'Antar-jemput' : 'Antar sendiri' }}</span></div></td>
                            <td>{{ rtrim(rtrim($p->total_kilo, '0'), '.') }} kg</td>
                            <td>Rp {{ number_format($p->total_harga, 0, ',', '.') }}</td>
                            <td class="text-wrap" style="min-width:190px">
                                @include('partials.badge-bayar', ['status' => $p->status_bayar])
                                @if ($p->metode_bayar)
                                    <div class="small text-muted mt-1">{{ $p->metode_bayar }}@if ($p->dibayar_at) &middot; {{ $p->dibayar_at->format('d/m/Y H:i') }}@endif</div>
                                @endif
                                @if ($p->bukti_bayar)
                                    <div class="small"><a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($p->bukti_bayar) }}" target="_blank" rel="noopener">Lihat bukti</a></div>
                                @endif
                                @if ($p->status_bayar === \App\Models\Pelanggan::BAYAR_BELUM && $p->catatan_bayar)
                                    <div class="small text-danger">Ditolak: {{ $p->catatan_bayar }}</div>
                                @endif

                                @if ($p->status_bayar === \App\Models\Pelanggan::BAYAR_MENUNGGU)
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        <form action="{{ route('pelanggan.bayar', $p) }}" method="POST" onsubmit="return confirm('Konfirmasi pembayaran {{ $p->kode() }} sebagai lunas?')">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="aksi" value="konfirmasi">
                                            <button type="submit" class="btn btn-success btn-sm text-white">Konfirmasi Lunas</button>
                                        </form>
                                    </div>
                                    <details class="dl-tolak mt-1">
                                        <summary>Tolak</summary>
                                        <form action="{{ route('pelanggan.bayar', $p) }}" method="POST" class="mt-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="aksi" value="tolak">
                                            <textarea name="catatan_bayar" rows="2" maxlength="255" required class="form-control form-control-sm" placeholder="Alasan penolakan" aria-label="Alasan penolakan"></textarea>
                                            <button type="submit" class="btn btn-danger btn-sm mt-1">Tolak pembayaran</button>
                                        </form>
                                    </details>
                                @elseif ($p->status_bayar === \App\Models\Pelanggan::BAYAR_BELUM)
                                    <form action="{{ route('pelanggan.bayar', $p) }}" method="POST" class="mt-2" onsubmit="return confirm('Tandai pesanan {{ $p->kode() }} sudah dibayar (lunas)?')">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="aksi" value="lunas">
                                        <button type="submit" class="btn btn-outline-gray-600 btn-sm">Tandai Lunas</button>
                                    </form>
                                @endif
                            </td>
                            <td>
                                <form action="{{ route('pelanggan.status', $p) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status_cucian" class="form-select form-select-sm" style="min-width:140px"
                                        onchange="this.form.submit()" aria-label="Ubah status">
                                        @foreach (\App\Models\Pelanggan::STATUS as $s)
                                            <option value="{{ $s }}" @selected($p->status_cucian === $s)>{{ $s }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td>
                                <a href="{{ route('pelanggan.edit', $p) }}" class="btn btn-info btn-sm">Edit</a>
                                <form action="{{ route('pelanggan.destroy', $p) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Hapus pesanan {{ e($p->nama) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($dataPelanggan->hasPages())
            <div class="card-footer">{{ $dataPelanggan->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
