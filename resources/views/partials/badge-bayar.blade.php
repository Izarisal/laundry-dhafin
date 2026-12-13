{{-- Badge status pembayaran (admin). Input: $status --}}
@php
    $kelasBayar = match ($status) {
        \App\Models\Pelanggan::BAYAR_LUNAS    => 'dl-pay--lunas',
        \App\Models\Pelanggan::BAYAR_MENUNGGU => 'dl-pay--menunggu',
        default                                  => 'dl-pay--belum',
    };
@endphp
<span class="dl-pay {{ $kelasBayar }}">{{ $status }}</span>
