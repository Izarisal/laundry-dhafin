<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Sisi pelanggan (portal /pelanggan/dashboard): buat pesanan, pantau status, lihat riwayat.
 * Pelanggan TIDAK bisa mengubah status/pembayaran, mengedit, atau menghapus.
 * Semua query dibatasi ke user_id milik pelanggan yang sedang login.
 */
class PesananController extends Controller
{
    private const TAB = ['baru', 'status', 'riwayat'];

    /** Portal pelanggan: 3 tab dalam satu halaman. */
    public function dashboard(Request $request)
    {
        $saya = Pelanggan::where('user_id', $request->user()->id);

        $data['aktif']     = (clone $saya)->aktif()->latest()->get();
        $data['riwayat']   = (clone $saya)->latest()->paginate(8)->appends(['tab' => 'riwayat']);
        $data['terakhir']  = (clone $saya)->latest()->first();
        $data['ringkasan'] = [
            'jumlah' => (clone $saya)->count(),
            'total'  => (int) (clone $saya)->sum('total_harga'),
        ];

        // Tab awal: dari ?tab=..., form gagal validasi -> "baru", selain itu "status" bila ada cucian aktif.
        $tab = $request->query('tab');
        if (! in_array($tab, self::TAB, true)) {
            $tab = $data['aktif']->isNotEmpty() ? 'status' : 'baru';
        }
        if ($request->session()->hasOldInput('jenis_laundry')) {
            $tab = 'baru';
        }
        $data['tab'] = $tab;

        return view('pelanggan.dashboard', $data);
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
}
