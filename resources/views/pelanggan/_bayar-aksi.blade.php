{{--
  Tombol & info pembayaran satu pesanan (portal pelanggan). Dipakai di _aktif (di-refresh polling),
  tab Pembayaran, dan tabel Riwayat. Tombol memakai [data-bayar] dan ditangani lewat event delegation
  di pelanggan/dashboard.blade.php, jadi tetap berfungsi setelah isi #aktif diganti oleh polling.
  Variabel: $p (Pelanggan), $gaya (opsional, style inline tombol)
--}}
@if ($p->status_bayar === \App\Models\Pelanggan::BAYAR_BELUM)
    @php $ditolak = filled($p->catatan_bayar); @endphp
    @if ($ditolak)
        <p class="mb-2 rounded-xl bg-red-50 px-3 py-2 text-left text-xs text-red-800"><strong>Pembayaran ditolak.</strong> {{ $p->catatan_bayar }}</p>
    @endif
    <button type="button" data-bayar data-id="{{ $p->pelanggan_id }}" data-kode="{{ $p->kode() }}" data-total="{{ $p->total_harga }}"
        data-url="{{ route('pesanan.bayar', $p) }}" class="btn btn-sun" @isset($gaya) style="{{ $gaya }}" @endisset>{{ $ditolak ? 'Ajukan ulang' : 'Bayar sekarang' }}</button>
@elseif ($p->status_bayar === \App\Models\Pelanggan::BAYAR_MENUNGGU)
    <p class="text-xs font-semibold text-royal">Menunggu konfirmasi admin</p>
@endif
