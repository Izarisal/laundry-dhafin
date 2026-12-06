{{-- Pemakaian: @include('partials.page-header', ['judul'=>..., 'sub'=>..., 'tombol'=>['url'=>..., 'teks'=>..., 'kelas'=>'btn-success']]) --}}
<div class="lw-pagehead">
    <div>
        <h1>{{ $judul }}</h1>
        @isset($sub)<p>{{ $sub }}</p>@endisset
    </div>
    @isset($tombol)
        <div>
            <a href="{{ $tombol['url'] }}" class="btn {{ $tombol['kelas'] ?? 'btn-primary' }}">{{ $tombol['teks'] }}</a>
        </div>
    @endisset
</div>
