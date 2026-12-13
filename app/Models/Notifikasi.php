<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel `notifikasi`: pemberitahuan update status cucian untuk pelanggan.
 */
class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected $fillable = ['user_id', 'pelanggan_id', 'judul', 'pesan', 'is_read'];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }

    public function scopeBelumDibaca($query)
    {
        return $query->where('is_read', false);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Buat notifikasi dari perubahan status sebuah pesanan.
     * Pesanan walk-in (tanpa akun pelanggan) tidak menghasilkan notifikasi.
     */
    public static function dariStatusPesanan(Pelanggan $pesanan): ?self
    {
        if (! $pesanan->user_id) {
            return null;
        }

        [$judul, $pesanBody] = match ($pesanan->status_cucian) {
            Pelanggan::STATUS_DITERIMA  => ['Pesanan diterima', 'Pesanan ' . $pesanan->kode() . ' sudah kami terima dan segera diproses.'],
            Pelanggan::STATUS_DICUCI    => ['Cucian sedang dicuci', 'Pesanan ' . $pesanan->kode() . ' sedang dalam proses pencucian.'],
            Pelanggan::STATUS_DISETRIKA => ['Cucian sedang disetrika', 'Pesanan ' . $pesanan->kode() . ' sedang disetrika dan dirapikan.'],
            Pelanggan::STATUS_SIAP      => [
                $pesanan->labelSiap(),
                $pesanan->antar_jemput
                    ? 'Pesanan ' . $pesanan->kode() . ' sudah bersih dan siap diantar kurir ke alamatmu.'
                    : 'Pesanan ' . $pesanan->kode() . ' sudah bersih dan siap diambil di outlet.',
            ],
            Pelanggan::STATUS_SELESAI   => ['Pesanan selesai', 'Pesanan ' . $pesanan->kode() . ' telah selesai. Terima kasih sudah memakai Dhafin Laundry!'],
            default                     => ['Status pesanan diperbarui', 'Status pesanan ' . $pesanan->kode() . ' menjadi ' . $pesanan->status_cucian . '.'],
        };

        return self::create([
            'user_id'      => $pesanan->user_id,
            'pelanggan_id' => $pesanan->pelanggan_id,
            'judul'        => $judul,
            'pesan'        => $pesanBody,
        ]);
    }

    /**
     * Notifikasi perubahan status pembayaran: hanya saat menjadi Lunas atau pengajuan ditolak.
     * Walk-in (tanpa akun) tidak dinotifikasi.
     */
    public static function dariStatusBayar(Pelanggan $pesanan, ?string $sebelumnya = null): ?self
    {
        if (! $pesanan->user_id) {
            return null;
        }

        if ($pesanan->status_bayar === Pelanggan::BAYAR_LUNAS) {
            $judul = 'Pembayaran dikonfirmasi';
            $pesan = 'Pembayaran pesanan ' . $pesanan->kode() . ' sudah kami terima. Terima kasih!';
        } elseif ($pesanan->status_bayar === Pelanggan::BAYAR_BELUM && $sebelumnya === Pelanggan::BAYAR_MENUNGGU) {
            $judul = 'Pembayaran ditolak';
            $pesan = 'Pembayaran pesanan ' . $pesanan->kode() . ' belum bisa kami konfirmasi.'
                . ($pesanan->catatan_bayar ? ' Alasan: ' . $pesanan->catatan_bayar . '.' : '')
                . ' Silakan ajukan pembayaran lagi.';
        } else {
            return null;
        }

        return self::create([
            'user_id'      => $pesanan->user_id,
            'pelanggan_id' => $pesanan->pelanggan_id,
            'judul'        => $judul,
            'pesan'        => $pesan,
        ]);
    }
}
