@php
    $kelas = match ($status) {
        'Diterima', 'Dicuci', 'Disetrika' => 'lw-badge--proses',
        'Siap Diantar/Diambil'            => 'lw-badge--selesai',
        'Selesai'                         => 'lw-badge--diambil',
        default                           => 'lw-badge--lain',
    };
@endphp
<span class="lw-badge {{ $kelas }}">{{ $status }}</span>
