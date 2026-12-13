@extends('layouts.admin.app')

@section('title', 'Transaksi Laundry')

@section('content')
    @include('partials.page-header', [
        'judul' => 'Transaksi Laundry',
        'sub' => 'Daftar seluruh pesanan & status cucian.',
        'tombol' => ['url' => route('pelanggan.create'), 'teks' => 'Tambah Pesanan', 'kelas' => 'btn-success text-white'],
    ])

    @php
        $semua       = $tab === 'semua';
        $statusAktif = $semua && in_array(request('status'), \App\Models\Pelanggan::STATUS, true) ? request('status') : '';
        $kataCari    = request('q');
        // Semua URL membawa tab + filter aktif agar filter tidak saling menghapus (tab prioritas = default, tidak ditulis di URL)
        $url = fn (array $p) => route('pelanggan.index', array_filter($p + ['tab' => $semua ? 'semua' : null, 'q' => $kataCari], fn ($v) => filled($v)));

        $tabs = [
            ['key' => 'prioritas', 'label' => 'Prioritas Laundry', 'url' => route('pelanggan.index'), 'count' => $jumlahPrioritas],
            ['key' => 'semua',     'label' => 'Semua Laundry',     'url' => route('pelanggan.index', ['tab' => 'semua']), 'count' => $totalSemua],
        ];

        // Opsi dropdown "Filter": [nilai, label, jumlah]. Tab Semua = status cucian + pembayaran (dua bagian), tab Prioritas = layanan.
        if ($semua) {
            $opsiStatus = [['', 'Semua status', $totalSemua]];
            foreach (\App\Models\Pelanggan::STATUS as $st) {
                $opsiStatus[] = [$st, $st, (int) ($hitungStatus[$st] ?? 0)];
            }
            $opsiBayar = [
                ['', 'Semua pembayaran', $totalSemua],
                [\App\Models\Pelanggan::BAYAR_BELUM, 'Belum Dibayar', (int) ($hitungBayar[\App\Models\Pelanggan::BAYAR_BELUM] ?? 0)],
                [\App\Models\Pelanggan::BAYAR_MENUNGGU, 'Menunggu Konfirmasi', (int) ($hitungBayar[\App\Models\Pelanggan::BAYAR_MENUNGGU] ?? 0)],
                [\App\Models\Pelanggan::BAYAR_LUNAS, 'Lunas', (int) ($hitungBayar[\App\Models\Pelanggan::BAYAR_LUNAS] ?? 0)],
            ];
        } else {
            $opsiLayanan = [
                ['', 'Semua layanan', $jumlahPrioritas],
                ['mendesak', 'Mendesak / Prioritas', $jumlahMendesak],
                ['express', 'Express', (int) ($hitungLayanan['laundry express'] ?? 0)],
                ['kiloan', 'Kiloan', (int) ($hitungLayanan['laundry kiloan'] ?? 0)],
                ['satuan', 'Satuan', (int) ($hitungLayanan['laundry satuan'] ?? 0)],
            ];
        }
        $jumlahFilter = ($statusAktif !== '' ? 1 : 0) + ($bayarAktif !== '' ? 1 : 0) + ($layananAktif !== '' ? 1 : 0);
    @endphp

    @include('partials.tabs', ['tabs' => $tabs, 'aktif' => $tab, 'label' => 'Daftar pesanan'])

    <div class="card border-0 shadow mb-4 dl-card--filter">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('pelanggan.index') }}" class="row g-2">
                @if ($semua)
                    <input type="hidden" name="tab" value="semua">
                @endif
                @if ($statusAktif !== '')
                    <input type="hidden" name="status" value="{{ $statusAktif }}">
                @endif
                @if ($bayarAktif !== '')
                    <input type="hidden" name="bayar" value="{{ $bayarAktif }}">
                @endif
                @if ($layananAktif !== '')
                    <input type="hidden" name="layanan" value="{{ $layananAktif }}">
                @endif
                <div class="col-12 col-md-8">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                        placeholder="Cari nama / nomor HP" aria-label="Cari nama atau nomor HP">
                </div>
                <div class="col-12 col-md-4 d-grid d-md-flex gap-2">
                    <button class="btn btn-primary" type="submit">Cari</button>
                    <a href="{{ route('pelanggan.index', $semua ? ['tab' => 'semua'] : []) }}" class="btn btn-outline-gray-600">Reset</a>

                    <div class="dropdown">
                        <button type="button" class="btn btn-outline-gray-600 dl-filter-btn w-100" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true">
                            Filter
                            @if ($jumlahFilter > 0)<span class="dl-filter-btn__n">{{ $jumlahFilter }}</span>@endif
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true"><path d="M2.5 4.5 6 8l3.5-3.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end dl-filter-menu">
                            @if ($semua)
                                <h6 class="dropdown-header">Status cucian</h6>
                                @foreach ($opsiStatus as [$nilai, $label, $jumlah])
                                    <a href="{{ $url(['status' => $nilai, 'bayar' => $bayarAktif]) }}" class="dropdown-item dl-filter-item {{ $statusAktif === $nilai ? 'is-active' : '' }}"
                                        @if ($statusAktif === $nilai) aria-current="true" @endif><span>{{ $label }}</span><span class="dl-chip__n">{{ $jumlah }}</span></a>
                                @endforeach
                                <hr class="dropdown-divider">
                                <h6 class="dropdown-header">Status pembayaran</h6>
                                @foreach ($opsiBayar as [$nilai, $label, $jumlah])
                                    <a href="{{ $url(['status' => $statusAktif, 'bayar' => $nilai]) }}" class="dropdown-item dl-filter-item {{ $bayarAktif === $nilai ? 'is-active' : '' }}"
                                        @if ($bayarAktif === $nilai) aria-current="true" @endif><span>{{ $label }}</span><span class="dl-chip__n {{ $nilai === \App\Models\Pelanggan::BAYAR_MENUNGGU && $jumlah > 0 ? 'is-alert' : '' }}">{{ $jumlah }}</span></a>
                                @endforeach
                            @else
                                <h6 class="dropdown-header">Layanan &amp; prioritas</h6>
                                @foreach ($opsiLayanan as [$nilai, $label, $jumlah])
                                    <a href="{{ $url(['layanan' => $nilai]) }}" class="dropdown-item dl-filter-item {{ $layananAktif === $nilai ? 'is-active' : '' }}"
                                        @if ($layananAktif === $nilai) aria-current="true" @endif><span>{{ $label }}</span><span class="dl-chip__n {{ $nilai === 'mendesak' && $jumlah > 0 ? 'is-urgent' : '' }}">{{ $jumlah }}</span></a>
                                @endforeach
                            @endif
                        </div>
                    </div>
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
                        @unless ($semua)
                            <th class="border-0">Masuk &amp; Estimasi Selesai</th>
                        @endunless
                        <th class="border-0">Kilo</th>
                        <th class="border-0">Total Harga</th>
                        <th class="border-0">Pembayaran</th>
                        <th class="border-0">Status</th>
                        <th class="border-0 rounded-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dataPelanggan as $p)
                        @php $level = $p->levelUrgensi(); @endphp
                        <tr class="{{ ! $semua && in_array($level, ['terlambat', 'kritis'], true) ? 'dl-row--urgent' : '' }}">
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
                                <div class="mt-1"><span class="badge {{ $p->antar_jemput ? 'bg-info' : 'bg-secondary' }}">{{ $p->antar_jemput ? 'Antar-jemput' : 'Antar sendiri' }}</span></div>
                                @if ($semua && $p->antar_jemput)
                                    <div class="small mt-2 text-wrap" style="min-width:150px"><span class="fw-bold text-muted">Bukti antar:</span><br>@include('partials.bukti-antar', ['p' => $p])</div>
                                @endif</td>
                            @unless ($semua)
                                <td>@include('partials.badge-sisa', ['p' => $p, 'level' => $level])</td>
                            @endunless
                            <td>{{ rtrim(rtrim($p->total_kilo, '0'), '.') }} kg</td>
                            <td>Rp {{ number_format($p->total_harga, 0, ',', '.') }}
                                @if (($r = $p->rincianBiaya()) && $r['antar_jemput'] > 0)
                                    <div class="small text-muted">Rp {{ number_format($r['cucian'], 0, ',', '.') }} + antar-jemput Rp {{ number_format($r['antar_jemput'], 0, ',', '.') }}</div>
                                @endif
                            </td>
                            <td class="text-wrap" style="min-width:190px">
                                @include('partials.badge-bayar', ['status' => $p->status_bayar])
                                @if ($semua)
                                @if ($p->metode_bayar)
                                    <div class="small text-muted mt-1">{{ $p->metode_bayar }}@if ($p->dibayar_at) &middot; {{ $p->dibayar_at->format('d/m/Y H:i') }}@endif</div>
                                @endif
                                @if ($p->bukti_bayar)
                                    @php $gambarBayar = in_array(strtolower(pathinfo($p->bukti_bayar, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true); @endphp
                                    <div class="small mt-1">
                                        @if ($gambarBayar)
                                            <a href="{{ route('bukti.bayar', $p) }}" target="_blank" rel="noopener" title="Buka ukuran penuh">
                                                <img src="{{ route('bukti.bayar', $p) }}" alt="Bukti pembayaran {{ $p->kode() }}" loading="lazy"
                                                    class="img-thumbnail" style="max-height:70px;max-width:110px;object-fit:cover"
                                                    onerror="this.replaceWith(document.createTextNode('Gambar tidak dapat dimuat'))">
                                            </a><br>
                                        @endif
                                        <a href="{{ route('bukti.bayar', $p) }}" target="_blank" rel="noopener">Lihat bukti{{ $gambarBayar ? ' (ukuran penuh)' : ' (PDF)' }}</a>
                                    </div>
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
                        <tr><td colspan="{{ $semua ? 9 : 10 }}" class="text-center text-muted py-4">{{ $semua ? 'Tidak ada data.' : 'Tidak ada pesanan yang sedang dikerjakan.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($dataPelanggan->hasPages())
            <div class="card-footer">{{ $dataPelanggan->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
