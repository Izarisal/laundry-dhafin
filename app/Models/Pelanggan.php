<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel `pelanggan` menyimpan data pesanan/transaksi laundry.
 */
class Pelanggan extends Model
{
    protected $table      = 'pelanggan';
    protected $primaryKey = 'pelanggan_id';

    public const JENIS_LAUNDRY    = ['laundry kiloan', 'laundry satuan', 'laundry express'];
    public const JENIS_PENGERJAAN = ['cuci aja', 'cuci gosok'];

    // 5 tahap cucian (urutan = urutan progress stepper di portal pelanggan)
    public const STATUS_DITERIMA = 'Diterima';
    public const STATUS_DICUCI   = 'Dicuci';
    public const STATUS_DISETRIKA = 'Disetrika';
    public const STATUS_SIAP     = 'Siap Diantar/Diambil';
    public const STATUS_SELESAI  = 'Selesai';
    public const STATUS = [
        self::STATUS_DITERIMA, self::STATUS_DICUCI, self::STATUS_DISETRIKA,
        self::STATUS_SIAP, self::STATUS_SELESAI,
    ];

    public const BAYAR_BELUM = 'Belum Dibayar';
    public const BAYAR_LUNAS = 'Lunas';
    public const BAYAR_MENUNGGU = 'Menunggu Konfirmasi';
    public const STATUS_BAYAR = [self::BAYAR_BELUM, self::BAYAR_MENUNGGU, self::BAYAR_LUNAS];

    // Metode yang boleh dipilih pelanggan saat mengajukan pembayaran
    public const METODE_BAYAR = ['Transfer Bank', 'QRIS', 'E-Wallet', 'Tunai di Outlet'];

    // Alamat yang disimpan bila pelanggan memilih antar & ambil sendiri ke outlet
    public const ALAMAT_OUTLET = 'Antar & ambil sendiri di outlet';

    /**
     * Tarif standar (Rupiah per kilo) berdasarkan kombinasi
     * jenis_laundry x jenis_pengerjaan. Ubah angka di sini untuk mengganti tarif.
     */
    public const TARIF = [
        'laundry kiloan'  => ['cuci aja' => 6000,  'cuci gosok' => 9000],
        'laundry satuan'  => ['cuci aja' => 10000, 'cuci gosok' => 14000],
        'laundry express' => ['cuci aja' => 12000, 'cuci gosok' => 17000],
    ];

    // total_harga sengaja TIDAK fillable: selalu dihitung backend.
    protected $fillable = [
        'user_id',
        'nama',
        'alamat',
        'antar_jemput',
        'jenis_laundry',
        'jenis_pengerjaan',
        'nomor_hp',
        'deskripsi_layanan',
        'total_kilo',
        'status_cucian',
        'status_bayar',
        'metode_bayar',
        'bukti_bayar',
        'catatan_bayar',
        'dibayar_at',
    ];

    protected function casts(): array
    {
        return [
            'total_kilo'  => 'decimal:2',
            'total_harga' => 'integer',
            'antar_jemput' => 'boolean',
            'dibayar_at'   => 'datetime',
        ];
    }

    /** Pesanan yang belum selesai (tampil di tab "Status Cucian"). */
    public function scopeAktif($query)
    {
        return $query->where('status_cucian', '!=', self::STATUS_SELESAI);
    }

    /** Siap diantar kurir: status "Siap Diantar/Diambil" DAN antar-jemput (antar/ambil sendiri tidak ikut). */
    public function scopeSiapAntarJemput($query)
    {
        return $query->where('status_cucian', self::STATUS_SIAP)->where('antar_jemput', true);
    }

    /** Riwayat pengantaran kurir: antar-jemput yang sudah Selesai. */
    public function scopeRiwayatAntarJemput($query)
    {
        return $query->where('status_cucian', self::STATUS_SELESAI)->where('antar_jemput', true);
    }

    /** Nomor HP dinormalisasi ke format internasional tanpa "+" (62...) untuk wa.me. */
    public function nomorWa(): string
    {
        $angka = preg_replace('/\D+/', '', (string) $this->nomor_hp);
        if (str_starts_with($angka, '62')) {
            return $angka;
        }

        return '62' . ltrim($angka, '0');
    }

    /** Posisi tahap saat ini, 1-5 (untuk progress stepper). */
    public function tahapKe(): int
    {
        $i = array_search($this->status_cucian, self::STATUS, true);

        return $i === false ? 1 : $i + 1;
    }

    public function perluSetrika(): bool
    {
        return $this->jenis_pengerjaan === 'cuci gosok';
    }

    public function labelSiap(): string
    {
        return $this->antar_jemput ? 'Siap Diantar' : 'Siap Diambil';
    }

    public function kode(): string
    {
        return 'DL-' . str_pad((string) $this->pelanggan_id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Hitung total harga = tarif per kilo x total kilo (dibulatkan ke Rupiah).
     */
    public static function hitungTotalHarga(string $jenisLaundry, string $jenisPengerjaan, float|int|string $totalKilo): int
    {
        $tarif = self::TARIF[$jenisLaundry][$jenisPengerjaan] ?? 0;

        return (int) round($tarif * (float) $totalKilo);
    }

    protected static function booted(): void
    {
        // Setiap kali disimpan (create/update) harga dihitung ulang otomatis.
        static::saving(function (Pelanggan $pesanan) {
            $pesanan->total_harga = self::hitungTotalHarga(
                (string) $pesanan->jenis_laundry,
                (string) $pesanan->jenis_pengerjaan,
                $pesanan->total_kilo ?? 0
            );
        });

        // Setiap kali status cucian berubah (dropdown di dashboard admin, tabel pesanan, atau
        // form edit) pelanggan pemilik pesanan otomatis mendapat notifikasi baru.
        static::updated(function (Pelanggan $pesanan) {
            if ($pesanan->wasChanged('status_cucian')) {
                Notifikasi::dariStatusPesanan($pesanan);
            }

            // Pembayaran dikonfirmasi (Lunas) atau pengajuan ditolak (Menunggu -> Belum Dibayar)
            if ($pesanan->wasChanged('status_bayar')) {
                Notifikasi::dariStatusBayar($pesanan, $pesanan->getPrevious()['status_bayar'] ?? null);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
