{{--
  Bukti pengantaran laundry (admin). Variabel: $p (Pelanggan), $upload (bool, tampilkan form unggah).
  Berkas disajikan lewat route admin bukti.antar, bukan URL storage publik.
--}}
@php $upload = $upload ?? false; @endphp
@if ($p->punyaBuktiAntar())
    <a href="{{ route('bukti.antar', $p) }}" target="_blank" rel="noopener" title="Buka ukuran penuh">
        <img src="{{ route('bukti.antar', $p) }}" alt="Bukti pengantaran {{ $p->kode() }}" loading="lazy"
            class="img-thumbnail" style="max-height:70px;max-width:110px;object-fit:cover"
            onerror="this.replaceWith(document.createTextNode('Gambar tidak dapat dimuat'))">
    </a>
    <div class="small mt-1">
        <a href="{{ route('bukti.antar', $p) }}" target="_blank" rel="noopener">Buka ukuran penuh</a>
        @if ($p->bukti_antar_at)<div class="text-muted">Diunggah {{ $p->bukti_antar_at->format('d/m/Y H:i') }}</div>@endif
    </div>
@else
    <span class="small text-muted">Bukti pengantaran belum tersedia.</span>
@endif

@if ($upload)
    <form action="{{ route('antar-jemput.bukti', $p) }}" method="POST" enctype="multipart/form-data" class="mt-2" style="min-width:210px">
        @csrf
        <input type="file" name="bukti_antar" accept="image/jpeg,image/png" required
            class="form-control form-control-sm" aria-label="Foto bukti pengantaran {{ $p->kode() }}">
        <button type="submit" class="btn btn-outline-gray-600 btn-sm mt-1">{{ $p->punyaBuktiAntar() ? 'Ganti bukti' : 'Unggah bukti' }}</button>
        <div class="form-text">JPG/PNG, maks. 3 MB.</div>
    </form>
@endif
