@extends('layouts.admin.app')

@section('title', 'Balas Pertanyaan')

@section('content')
    @php $dibalas = $pertanyaan->status === \App\Models\Pertanyaan::STATUS_DIBALAS; @endphp

    @include('partials.page-header', [
        'judul' => 'Balas Pertanyaan',
        'sub'   => 'Balasan ditulis di sini dan otomatis dikirim ke email pengirim.',
    ])

    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-bold fs-5">{{ $pertanyaan->nama }}</div>
                            <div class="small text-muted">{{ $pertanyaan->email }}</div>
                        </div>
                        <span class="badge bg-{{ $dibalas ? 'success' : 'warning' }}">{{ ucfirst($pertanyaan->status) }}</span>
                    </div>
                    <div class="small text-muted mt-1">Masuk {{ $pertanyaan->created_at->format('d/m/Y H:i') }}</div>
                    <hr>
                    <div class="small fw-bold text-muted mb-1">PERTANYAAN</div>
                    <p class="mb-0" style="white-space:pre-line">{{ $pertanyaan->pertanyaan }}</p>

                    @if ($dibalas && $pertanyaan->balasan)
                        <hr>
                        <div class="small fw-bold text-muted mb-1">BALASAN TERAKHIR @if ($pertanyaan->dibalas_at)&middot; {{ $pertanyaan->dibalas_at->format('d/m/Y H:i') }}@endif</div>
                        <p class="mb-0" style="white-space:pre-line">{{ $pertanyaan->balasan }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow">
                <div class="card-body">
                    <form action="{{ route('pertanyaan.balas', $pertanyaan) }}" method="POST" id="formBalas">
                        @csrf
                        <label for="balasan" class="form-label fw-bold">{{ $dibalas ? 'Kirim balasan lagi' : 'Tulis balasan' }}</label>
                        <textarea id="balasan" name="balasan" rows="8" maxlength="2000" required
                            class="form-control @error('balasan') is-invalid @enderror"
                            placeholder="Tulis balasan untuk {{ $pertanyaan->nama }}...">{{ old('balasan') }}</textarea>
                        @error('balasan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Dikirim ke <strong>{{ $pertanyaan->email }}</strong>. Maksimal 2000 karakter.</div>

                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <button type="submit" class="btn btn-primary" id="btnKirim">Kirim balasan</button>
                            <a href="{{ route('pertanyaan.index') }}" class="btn btn-outline-gray-600">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Cegah klik ganda saat email sedang dikirim
    document.getElementById('formBalas').addEventListener('submit', function () {
        var b = document.getElementById('btnKirim'); b.disabled = true; b.textContent = 'Mengirim...';
    });
</script>
@endpush
