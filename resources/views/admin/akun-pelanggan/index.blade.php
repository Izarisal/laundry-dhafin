@extends('layouts.admin.app')

@section('title', 'Data Pelanggan')

@section('content')
    @include('partials.page-header', [
        'judul' => 'Data Pelanggan',
        'sub'   => $totalAkun . ' akun pelanggan terdaftar. Ubah atau hapus akun lewat menu Data User.',
    ])

    <div class="card border-0 shadow mb-4">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('akun-pelanggan.index') }}" class="row g-2">
                <div class="col-8 col-md-9">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama / email" aria-label="Cari pelanggan">
                </div>
                <div class="col-4 col-md-3 d-grid d-md-flex gap-2">
                    <button class="btn btn-primary" type="submit">Cari</button>
                    <a href="{{ route('akun-pelanggan.index') }}" class="btn btn-outline-gray-600">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table align-middle text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th class="num">Pesanan</th>
                        <th class="num">Total Belanja</th>
                        <th>Pesanan Terakhir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dataPelanggan as $u)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $u->name }}</div>
                                <div class="small text-muted">{{ $u->email }}</div>
                            </td>
                            <td class="num">{{ $u->pesanan_count }}</td>
                            <td class="num">Rp {{ number_format((int) $u->total_belanja, 0, ',', '.') }}</td>
                            <td>{{ $u->pesanan_terakhir ? \Illuminate\Support\Carbon::parse($u->pesanan_terakhir)->format('d/m/Y') : '—' }}</td>
                            <td>
                                <a href="{{ route('pelanggan.index', ['q' => $u->name]) }}" class="btn btn-secondary btn-sm">Lihat pesanan</a>
                                <a href="{{ route('user.edit', $u) }}" class="btn btn-info btn-sm">Edit akun</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">Belum ada akun pelanggan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($dataPelanggan->hasPages())
            <div class="card-footer">{{ $dataPelanggan->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
