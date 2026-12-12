@extends('layouts.admin.app')

@section('title', 'Pertanyaan / Pesan')

@section('content')
    @include('partials.page-header', [
        'judul' => 'Pertanyaan / Pesan',
        'sub'   => $jumlahBaru > 0 ? $jumlahBaru . ' pertanyaan baru menunggu balasan.' : 'Semua pertanyaan sudah dibalas. 🎉',
    ])

    @php
        $urlTab = fn ($s) => route('pertanyaan.index', array_filter(['status' => $s, 'q' => request('q')], fn ($v) => filled($v)));
        $tabs = [
            ['key' => '',                                       'label' => 'Semua',   'url' => $urlTab(''),                                       'count' => $totalSemua],
            ['key' => \App\Models\Pertanyaan::STATUS_BARU,    'label' => 'Baru',    'url' => $urlTab(\App\Models\Pertanyaan::STATUS_BARU),    'count' => $jumlahBaru],
            ['key' => \App\Models\Pertanyaan::STATUS_DIBALAS, 'label' => 'Dibalas', 'url' => $urlTab(\App\Models\Pertanyaan::STATUS_DIBALAS), 'count' => $totalSemua - $jumlahBaru],
        ];
    @endphp

    @include('partials.tabs', ['tabs' => $tabs, 'aktif' => $statusAktif, 'label' => 'Filter status pertanyaan'])

    <div class="card border-0 shadow mb-4">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('pertanyaan.index') }}" class="row g-2">
                @if ($statusAktif !== '')
                    <input type="hidden" name="status" value="{{ $statusAktif }}">
                @endif
                <div class="col-12 col-md-9">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama / email / isi pertanyaan" aria-label="Cari pertanyaan">
                </div>
                <div class="col-12 col-md-3 d-grid d-md-flex gap-2">
                    <button class="btn btn-primary" type="submit">Cari</button>
                    <a href="{{ route('pertanyaan.index') }}" class="btn btn-outline-gray-600">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Masuk</th>
                        <th>Pengirim</th>
                        <th>Pertanyaan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dataPertanyaan as $t)
                        @php
                            $dibalas = $t->status === \App\Models\Pertanyaan::STATUS_DIBALAS;
                            $mailto  = 'mailto:' . $t->email
                                . '?subject=' . rawurlencode('Balasan pertanyaan Anda - Dhafin Laundry')
                                . '&body=' . rawurlencode('Halo ' . $t->nama . ",\n\n");
                        @endphp
                        <tr>
                            <td class="text-nowrap">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-nowrap">
                                <div class="fw-bold">{{ $t->nama }}</div>
                                <div class="small text-muted">{{ $t->email }}</div>
                            </td>
                            <td class="text-wrap" style="min-width:260px;max-width:420px">{{ $t->pertanyaan }}</td>
                            <td class="text-nowrap">
                                <span class="badge bg-{{ $dibalas ? 'success' : 'warning' }}">{{ ucfirst($t->status) }}</span>
                                @if ($dibalas && $t->dibalas_at)
                                    <div class="small text-muted mt-1">{{ $t->dibalas_at->format('d/m/Y H:i') }}</div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <a href="{{ $mailto }}" class="btn btn-info btn-sm">Balas</a>
                                <form action="{{ route('pertanyaan.status', $t) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $dibalas ? 'baru' : 'dibalas' }}">
                                    <button type="submit" class="btn btn-secondary btn-sm">{{ $dibalas ? 'Tandai baru' : 'Tandai dibalas' }}</button>
                                </form>
                                <form action="{{ route('pertanyaan.destroy', $t) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Hapus pertanyaan dari {{ e($t->nama) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">Belum ada pertanyaan. 💬</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($dataPertanyaan->hasPages())
            <div class="card-footer">{{ $dataPertanyaan->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
