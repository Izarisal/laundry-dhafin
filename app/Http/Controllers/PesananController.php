<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Sisi pelanggan (portal /pelanggan/dashboard): buat pesanan, pantau status, lihat riwayat.
 * Pelanggan TIDAK bisa mengubah status cucian, mengedit, atau menghapus. Untuk pembayaran pelanggan hanya
 * boleh MENGAJUKAN (status "Menunggu Konfirmasi"); pelunasan hanya bisa dikonfirmasi admin.
 * Semua query dibatasi ke user_id milik pelanggan yang sedang login.
 */
class PesananController extends Controller
{
    private const TAB = ['baru', 'status', 'riwayat', 'bayar'];

    /** Portal pelanggan: 3 tab dalam satu halaman. */
    public function dashboard(Request $request)
    {
        $saya = Pelanggan::where('user_id', $request->user()->id);

        $data['aktif']     = (clone $saya)->aktif()->latest()->get();
        $data['riwayat']   = (clone $saya)->latest()->paginate(8)->appends(['tab' => 'riwayat']);
        $data['terakhir']  = (clone $saya)->latest()->first();

        // Tab Pembayaran: semua pesanan belum lunas (Belum Dibayar, ditolak, Menunggu), apa pun status cucian-nya.
        $data['tagihan']       = (clone $saya)->where('status_bayar', '!=', Pelanggan::BAYAR_LUNAS)->latest()->get();
        $data['jumlahTagihan'] = $data['tagihan']->count();
        $data['instruksiBayar'] = $this->instruksiBayar();
        $data['ringkasan'] = [
            'jumlah' => (clone $saya)->count(),
            'total'  => (int) (clone $saya)->sum('total_harga'),
        ];

        // Tab awal: dari ?tab=..., form gagal validasi -> "baru", selain itu "status" bila ada cucian aktif.
        $tab = $request->query('tab');
        if (! in_array($tab, self::TAB, true)) {
            $tab = $data['aktif']->isNotEmpty() ? 'status' : 'baru';
        }
        if (old('jenis_laundry') !== null) {
            $tab = 'baru';
        }
        $data['tab'] = $tab;

        return view('pelanggan.dashboard', $data);
    }

    /**
     * Instruksi pembayaran per metode dari config/laundry.php. Hanya data yang terisi yang dikembalikan;
     * metode tanpa data = array kosong (view menampilkan "Hubungi admin untuk instruksi pembayaran").
     */
    private function instruksiBayar(): array
    {
        $c = config('laundry');

        $transfer = array_filter([
            'Bank'          => $c['bank_nama'] ?? null,
            'No. rekening'  => $c['bank_norek'] ?? null,
            'Atas nama'     => $c['bank_atas_nama'] ?? null,
        ], fn($v) => filled($v));

        $qris = $c['qris_url'] ?? null;
        $qris = is_string($qris) && preg_match('#^https?://#i', $qris) ? $qris : null;

        return [
            'Transfer Bank'   => ['baris' => $transfer, 'gambar' => null, 'catatan' => null],
            'QRIS'            => ['baris' => [], 'gambar' => $qris, 'catatan' => null],
            'E-Wallet'        => ['baris' => array_filter(['Nomor E-Wallet' => $c['ewallet'] ?? null], fn($v) => filled($v)), 'gambar' => null, 'catatan' => null],
            'Tunai di Outlet' => ['baris' => [], 'gambar' => null, 'catatan' => 'Bayar langsung di kasir outlet. Admin akan mengonfirmasi pembayaranmu.'],
        ];
    }

    /** Potongan HTML kartu pesanan aktif; dipanggil berkala (polling) oleh tab "Status Cucian". */
    public function aktif(Request $request)
    {
        $aktif = Pelanggan::where('user_id', $request->user()->id)->aktif()->latest()->get();

        return response(view('pelanggan._aktif', ['aktif' => $aktif])->render())
            ->header('Cache-Control', 'no-store');
    }

    // Rute lama dipertahankan agar tautan lama tetap berfungsi.
    public function index()
    {
        return redirect()->route('portal.dashboard', ['tab' => 'riwayat']);
    }

    public function create()
    {
        return redirect()->route('portal.dashboard', ['tab' => 'baru']);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama'              => ['required', 'string', 'max:100'],
            'antar_jemput'      => ['nullable', 'boolean'],
            // Alamat wajib kecuali pelanggan memilih antar & ambil sendiri (antar_jemput = 0).
            'alamat'            => ['required_unless:antar_jemput,0', 'nullable', 'string', 'max:500'],
            'jenis_laundry'     => ['required', Rule::in(Pelanggan::JENIS_LAUNDRY)],
            'jenis_pengerjaan'  => ['required', Rule::in(Pelanggan::JENIS_PENGERJAAN)],
            'nomor_hp'          => ['required', 'regex:/^[0-9+\\-\\s]{8,20}$/'],
            'deskripsi_layanan' => ['nullable', 'string', 'max:1000'],
            'total_kilo'        => ['required', 'numeric', 'min:0.1', 'max:999'],
        ], [
            'required'               => ':attribute wajib diisi.',
            'alamat.required_unless' => 'Alamat penjemputan wajib diisi.',
            'in'                     => ':attribute tidak valid.',
            'numeric'                => ':attribute harus berupa angka.',
            'total_kilo.min'         => 'Total kilo minimal 0,1.',
            'nomor_hp.regex'         => 'Nomor HP tidak valid (8-20 digit).',
        ], [
            'nama'             => 'Nama',
            'alamat'           => 'Alamat',
            'jenis_laundry'    => 'Jenis laundry',
            'jenis_pengerjaan' => 'Jenis pengerjaan',
            'nomor_hp'         => 'Nomor HP',
            'total_kilo'       => 'Total kilo',
        ]);

        // Form tanpa field antar_jemput (mis. reservasi di landing) dianggap antar-jemput.
        $data['antar_jemput'] = $request->boolean('antar_jemput', true);
        if (! $data['antar_jemput']) {
            $data['alamat'] = Pelanggan::ALAMAT_OUTLET;
        }

        // Pemilik, status, dan pembayaran ditentukan server, bukan dari input pengguna.
        $data['user_id']       = $request->user()->id;
        $data['status_cucian'] = Pelanggan::STATUS_DITERIMA;
        $data['status_bayar']  = Pelanggan::BAYAR_BELUM;

        Pelanggan::create($data); // total_harga dihitung otomatis di model

        return redirect()->route('portal.dashboard', ['tab' => 'status'])
            ->with('success', 'Pesanan berhasil dibuat. Pantau progres cucianmu di sini.');
    }

    /**
     * Ajukan pembayaran (manual): status menjadi "Menunggu Konfirmasi", admin yang melunasi.
     * Berlaku untuk pesanan apa pun yang belum dibayar, termasuk yang sudah Selesai.
     */
    public function bayar(Request $request, Pelanggan $pelanggan)
    {
        abort_unless($pelanggan->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'metode_bayar' => ['required', Rule::in(Pelanggan::METODE_BAYAR)],
            'bukti_bayar'  => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'required'         => ':attribute wajib dipilih.',
            'in'               => ':attribute tidak valid.',
            'bukti_bayar.mimes' => 'Bukti pembayaran harus berupa JPG, PNG, atau PDF.',
            'bukti_bayar.max'  => 'Ukuran bukti pembayaran maksimal 2 MB.',
        ], ['metode_bayar' => 'Metode pembayaran', 'bukti_bayar' => 'Bukti pembayaran']);

        $path = null;
        $ok = DB::transaction(function () use ($pelanggan, $request, $data, &$path) {
            // Kunci baris agar klik ganda / dua tab tidak mengajukan dua kali.
            $p = Pelanggan::whereKey($pelanggan->getKey())->lockForUpdate()->first();
            if (! $p || $p->status_bayar !== Pelanggan::BAYAR_BELUM) {
                return false;
            }

            if ($request->hasFile('bukti_bayar')) {
                $path = $request->file('bukti_bayar')->store('bukti-bayar', 'public'); // nama acak
            }

            // Status & waktu ditentukan server; tidak ada nilai uang/status dari klien.
            $p->update([
                'status_bayar'  => Pelanggan::BAYAR_MENUNGGU,
                'metode_bayar'  => $data['metode_bayar'],
                'bukti_bayar'   => $path,
                'catatan_bayar' => null,
                'dibayar_at'    => now(),
            ]);

            return true;
        });

        if (! $ok) {
            return redirect()->route('portal.dashboard', ['tab' => 'bayar'])
                ->with('error', 'Pembayaran pesanan ' . $pelanggan->kode() . ' sudah diajukan atau sudah lunas.');
        }

        return redirect()->route('portal.dashboard', ['tab' => 'bayar'])
            ->with('success', 'Pembayaran diajukan. Admin akan mengonfirmasi setelah memeriksanya.');
    }
}
