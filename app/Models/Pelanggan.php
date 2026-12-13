<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Carbon\CarbonInterface;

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

    /**
     * Durasi pengerjaan (jam) per layanan; dasar perhitungan `estimasi_selesai` (deadline).
     * Express 3 jam, Kiloan 2 hari (48 jam), Satuan 3 hari (72 jam).
     */
    public const DURASI_JAM = [
        'laundry express' => 3,
        'laundry kiloan'  => 48,
        'laundry satuan'  => 72,
    ];

    // Urutan prioritas layanan saat deadline sama (kecil = didahulukan)
    public const PRIORITAS_LAYANAN = [
        'laundry express' => 1,
        'laundry kiloan'  => 2,
        'laundry satuan'  => 3,
    ];

    // Filter cepat layanan di halaman Data Pesanan: kode query string => jenis_laundry
    public const FILTER_LAYANAN = [
        'express' => 'laundry express',
        'kiloan'  => 'laundry kiloan',
        'satuan'  => 'laundry satuan',
    ];

    // Ambang urgensi (menit sisa waktu): <= 3 jam = merah, <= 12 jam = oranye, selebihnya longgar
    public const AMBANG_KRITIS_MENIT = 180;
    public const AMBANG_SEGERA_MENIT = 720;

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
            'estimasi_selesai' => 'datetime',
        ];
    }

    /** Pesanan yang belum selesai (tampil di tab "Status Cucian"). */
    public function scopeAktif($query)
    {
        return $query->where('status_cucian', '!=', self::STATUS_SELESAI);
    }

    /**
     * Ekspresi SQL deadline: `estimasi_selesai`, atau (fallback data lama yang belum terisi)
     * created_at + durasi layanan. Disesuaikan dengan driver database (MySQL di .env, SQLite untuk testing).
     */
    public static function ekspresiDeadline(): string
    {
        $kasus = 'CASE jenis_laundry';
        foreach (self::DURASI_JAM as $jenis => $jam) {
            $kasus .= " WHEN '{$jenis}' THEN {$jam}";
        }
        $kasus .= ' ELSE ' . self::DURASI_JAM['laundry kiloan'] . ' END';

        $fallback = match ((new static)->getConnection()->getDriverName()) {
            'sqlite' => "datetime(created_at, '+' || {$kasus} || ' hours')",
            'pgsql'  => "created_at + ({$kasus}) * INTERVAL '1 hour'",
            default  => "DATE_ADD(created_at, INTERVAL ({$kasus}) HOUR)", // mysql, mariadb
        };

        return "COALESCE(estimasi_selesai, {$fallback})";
    }

    /**
     * Urutan default Data Pesanan:
     *  1. belum Selesai di atas, Selesai di bawah (Selesai: terbaru dulu)
     *  2. deadline paling dekat (ASC)
     *  3. deadline sama -> prioritas layanan (Express > Kiloan > Satuan)
     *  4. lalu waktu masuk paling awal
     */
    public function scopeUrutPrioritas($query)
    {
        $selesai = 'status_cucian = ?';
        $b       = [self::STATUS_SELESAI];

        $prioritas = 'CASE jenis_laundry';
        foreach (self::PRIORITAS_LAYANAN as $jenis => $urut) {
            $prioritas .= " WHEN '{$jenis}' THEN {$urut}";
        }
        $prioritas .= ' ELSE 9 END';

        return $query
            ->orderByRaw("CASE WHEN {$selesai} THEN 1 ELSE 0 END ASC", $b)
            ->orderByRaw("CASE WHEN {$selesai} THEN NULL ELSE " . self::ekspresiDeadline() . ' END ASC', $b)
            ->orderByRaw("CASE WHEN {$selesai} THEN 0 ELSE {$prioritas} END ASC", $b)
            ->orderByRaw("CASE WHEN {$selesai} THEN NULL ELSE created_at END ASC", $b)
            ->orderBy('created_at', 'desc')
            ->orderBy('pelanggan_id', 'desc');
    }

    /** Pesanan yang masih dikerjakan (Diterima, Dicuci, Disetrika): isi tab "Prioritas Laundry". */
    public function scopePrioritasKerja($query)
    {
        return $query->whereIn('status_cucian', [self::STATUS_DITERIMA, self::STATUS_DICUCI, self::STATUS_DISETRIKA]);
    }

    /** Pesanan mendesak: belum Selesai dan deadline sudah lewat atau tinggal <= 3 jam. */
    public function scopeMendesak($query)
    {
        return $query->aktif()->whereRaw(
            self::ekspresiDeadline() . ' <= ?',
            [now()->addMinutes(self::AMBANG_KRITIS_MENIT)->format('Y-m-d H:i:s')]
        );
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

    /** Deadline pengerjaan; fallback created_at + durasi layanan bila kolom belum terisi. */
    public function batasWaktu(): Carbon
    {
        return $this->estimasi_selesai
            ?? self::hitungEstimasi((string) $this->jenis_laundry, $this->created_at ?? now());
    }

    /** Sisa waktu dalam detik (negatif = sudah lewat deadline). */
    public function sisaDetik(): int
    {
        return $this->batasWaktu()->getTimestamp() - now()->getTimestamp();
    }

    /** selesai | terlambat | kritis (<= 3 jam) | segera (<= 12 jam) | longgar */
    public function levelUrgensi(): string
    {
        if ($this->status_cucian === self::STATUS_SELESAI) {
            return 'selesai';
        }

        $menit = $this->sisaDetik() / 60;

        return match (true) {
            $menit <= 0                          => 'terlambat',
            $menit <= self::AMBANG_KRITIS_MENIT  => 'kritis',
            $menit <= self::AMBANG_SEGERA_MENIT  => 'segera',
            default                              => 'longgar',
        };
    }

    /** Teks: "Sisa 2 jam 15 mnt", "Sisa 1 hari 5 jam", "Terlambat 30 mnt". */
    public function labelSisa(): string
    {
        if ($this->status_cucian === self::STATUS_SELESAI) {
            return 'Selesai';
        }

        $detik = $this->sisaDetik();
        $menit = max(1, intdiv(abs($detik), 60));

        if ($menit >= 1440) {
            $hari = intdiv($menit, 1440);
            $jam  = intdiv($menit % 1440, 60);
            $teks = $hari . ' hari' . ($jam > 0 ? " {$jam} jam" : '');
        } elseif ($menit >= 60) {
            $jam  = intdiv($menit, 60);
            $sisa = $menit % 60;
            $teks = $jam . ' jam' . ($sisa > 0 ? " {$sisa} mnt" : '');
        } else {
            $teks = $menit . ' mnt';
        }

        return ($detik <= 0 ? 'Terlambat ' : 'Sisa ') . $teks;
    }

    /** Deadline = waktu masuk + durasi layanan (express 3 jam, kiloan 48 jam, satuan 72 jam). */
    public static function hitungEstimasi(string $jenisLaundry, CarbonInterface $waktuMasuk): Carbon
    {
        $jam = self::DURASI_JAM[$jenisLaundry] ?? self::DURASI_JAM['laundry kiloan'];

        return Carbon::instance($waktuMasuk)->addHours($jam);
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

            // Waktu masuk = created_at; deadline dihitung otomatis saat dibuat, dan dihitung ulang
            // dari created_at bila jenis layanan diganti. Bukan input form (tidak fillable).
            if (! $pesanan->exists) {
                $pesanan->created_at ??= now();
            }
            if (! $pesanan->exists || $pesanan->estimasi_selesai === null || $pesanan->isDirty('jenis_laundry')) {
                $pesanan->estimasi_selesai = self::hitungEstimasi(
                    (string) $pesanan->jenis_laundry,
                    $pesanan->created_at ?? now()
                );
            }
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
