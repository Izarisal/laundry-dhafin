<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Dashboard admin (route /admin/dashboard, dijaga middleware role:admin).
 *
 * Definisi angka:
 *  - Omzet      = SUM(total_harga) semua pesanan yang MASUK pada periode itu (berdasarkan created_at).
 *  - "Sudah lunas" = bagian omzet yang status_bayar-nya Lunas (selisihnya = piutang).
 *  - Diproses   = status Diterima / Dicuci / Disetrika.
 *
 * KPI "bulan ini" selalu memakai bulan berjalan; filter tahun hanya memengaruhi grafik & tabel rekap.
 */
class DashboardController extends Controller
{
    public const BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public const BULAN_SINGKAT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public function index(Request $request)
    {
        $sekarang  = Carbon::now();
        $tahunIni  = (int) $sekarang->year;

        // --- Filter tahun (default: tahun berjalan; nilai di luar daftar diabaikan) ---
        $tahunTersedia = $this->tahunTersedia($tahunIni);
        $tahun         = (int) $request->query('tahun', $tahunIni);
        if (! in_array($tahun, $tahunTersedia, true)) {
            $tahun = $tahunIni;
        }

        // --- Rekap per bulan (Jan..Des) untuk tahun terpilih ---
        $rekap = $this->rekapBulanan($tahun);

        $grafik = [
            'label'      => self::BULAN_SINGKAT,
            'omzet'      => array_values(array_column($rekap, 'omzet')),
            'transaksi'  => array_values(array_column($rekap, 'transaksi')),
            // indeks 0-11 bulan berjalan (untuk disorot), null bila tahun terpilih bukan tahun ini
            'bulanAktif' => $tahun === $tahunIni ? $sekarang->month - 1 : null,
        ];

        $totalTahun = [
            'omzet'     => array_sum(array_column($rekap, 'omzet')),
            'lunas'     => array_sum(array_column($rekap, 'lunas')),
            'transaksi' => array_sum(array_column($rekap, 'transaksi')),
            'kilo'      => array_sum(array_column($rekap, 'kilo')),
        ];

        // Bulan dengan omzet tertinggi (null bila belum ada omzet sama sekali)
        $bulanTerbaik = null;
        if ($totalTahun['omzet'] > 0) {
            $maks = max(array_column($rekap, 'omzet'));
            foreach ($rekap as $nomor => $baris) {
                if ($baris['omzet'] === $maks) {
                    $bulanTerbaik = ['nama' => $baris['bulan'], 'omzet' => $maks];
                    break;
                }
            }
        }

        // --- KPI bulan berjalan vs bulan lalu ---
        $awalBulanIni  = $sekarang->copy()->startOfMonth();
        $awalBulanLalu = $sekarang->copy()->subMonthNoOverflow()->startOfMonth();

        $bulanIni  = $this->ringkas($awalBulanIni, $awalBulanIni->copy()->endOfMonth());
        $bulanLalu = $this->ringkas($awalBulanLalu, $awalBulanLalu->copy()->endOfMonth());

        // Persentase perubahan omzet; null bila bulan lalu belum ada omzet (tidak bisa dibagi nol)
        $perubahan = $bulanLalu['omzet'] > 0
            ? round(($bulanIni['omzet'] - $bulanLalu['omzet']) / $bulanLalu['omzet'] * 100, 1)
            : null;

        $diproses = Pelanggan::whereIn('status_cucian', [
            Pelanggan::STATUS_DITERIMA, Pelanggan::STATUS_DICUCI, Pelanggan::STATUS_DISETRIKA,
        ])->count();
        $siap = Pelanggan::where('status_cucian', Pelanggan::STATUS_SIAP)->count();

        return view('admin.dashboard', [
            'tahun'         => $tahun,
            'tahunIni'      => $tahunIni,
            'tahunTersedia' => $tahunTersedia,
            'rekap'         => $rekap,
            'grafik'        => $grafik,
            'totalTahun'    => $totalTahun,
            'bulanTerbaik'  => $bulanTerbaik,
            'namaBulanIni'  => self::BULAN[$sekarang->month],
            'bulanIni'      => $bulanIni,
            'bulanLalu'     => $bulanLalu,
            'perubahan'     => $perubahan,
            'diproses'      => $diproses,
            'siap'          => $siap,
            'terbaru'       => Pelanggan::latest()->limit(8)->get(),
        ]);
    }

    /**
     * Daftar tahun untuk dropdown: dari tahun pesanan pertama sampai tahun berjalan (terbaru di atas).
     */
    private function tahunTersedia(int $tahunIni): array
    {
        $pertama = Pelanggan::query()->min('created_at');
        $awal    = $pertama ? (int) Carbon::parse($pertama)->year : $tahunIni;
        $awal    = min($awal, $tahunIni);

        return range($tahunIni, $awal);
    }

    /**
     * Agregasi satu query: jumlah transaksi, total kilo, omzet, dan omzet lunas per bulan.
     * Hasil selalu 12 baris (bulan tanpa pesanan bernilai 0).
     *
     * @return array<int, array{bulan:string, transaksi:int, kilo:float, omzet:int, lunas:int}>
     */
    private function rekapBulanan(int $tahun): array
    {
        $bulan = $this->ekspresiBulan();
        $awal  = Carbon::create($tahun, 1, 1, 0, 0, 0);
        $akhir = $awal->copy()->endOfYear();

        $baris = Pelanggan::query()
            ->selectRaw("{$bulan} as bulan")
            ->selectRaw('COUNT(*) as transaksi')
            ->selectRaw('COALESCE(SUM(total_kilo), 0) as kilo')
            ->selectRaw('COALESCE(SUM(total_harga), 0) as omzet')
            ->selectRaw('COALESCE(SUM(CASE WHEN status_bayar = ? THEN total_harga ELSE 0 END), 0) as lunas', [Pelanggan::BAYAR_LUNAS])
            ->whereBetween('created_at', [$awal, $akhir])
            ->groupBy('bulan')
            ->get()
            ->keyBy(fn ($r) => (int) $r->bulan);

        $hasil = [];
        foreach (self::BULAN as $nomor => $nama) {
            $r = $baris->get($nomor);
            $hasil[$nomor] = [
                'bulan'     => $nama,
                'transaksi' => (int) ($r->transaksi ?? 0),
                'kilo'      => (float) ($r->kilo ?? 0),
                'omzet'     => (int) ($r->omzet ?? 0),
                'lunas'     => (int) ($r->lunas ?? 0),
            ];
        }

        return $hasil;
    }

    /**
     * Jumlah transaksi & omzet pada rentang tanggal tertentu.
     *
     * @return array{transaksi:int, omzet:int}
     */
    private function ringkas(Carbon $dari, Carbon $sampai): array
    {
        $r = Pelanggan::query()
            ->selectRaw('COUNT(*) as transaksi')
            ->selectRaw('COALESCE(SUM(total_harga), 0) as omzet')
            ->whereBetween('created_at', [$dari, $sampai])
            ->first();

        return [
            'transaksi' => (int) ($r->transaksi ?? 0),
            'omzet'     => (int) ($r->omzet ?? 0),
        ];
    }

    /**
     * Ekspresi SQL "nomor bulan" sesuai driver database (MySQL di .env, SQLite untuk testing).
     */
    private function ekspresiBulan(): string
    {
        return match (Pelanggan::query()->getConnection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%m', created_at) AS INTEGER)",
            'pgsql'  => 'EXTRACT(MONTH FROM created_at)',
            default  => 'MONTH(created_at)', // mysql, mariadb, sqlsrv
        };
    }
}
