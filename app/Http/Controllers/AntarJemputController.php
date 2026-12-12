<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;

/**
 * Daftar cucian siap yang diantar kurir (antar_jemput = true) - khusus admin.
 * Pesanan antar/ambil sendiri tidak pernah tampil di sini.
 */
class AntarJemputController extends Controller
{
    private const TAB = ['siap', 'riwayat'];

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TAB, true) ? $request->query('tab') : 'siap';

        $query = $tab === 'riwayat'
            ? Pelanggan::riwayatAntarJemput()->latest('updated_at')
            : Pelanggan::siapAntarJemput()->oldest('updated_at'); // yang paling lama menunggu di atas

        if ($request->filled('q')) {
            $kata = $request->q;
            $query->where(function ($q) use ($kata) {
                $q->where('nama', 'like', "%{$kata}%")
                  ->orWhere('nomor_hp', 'like', "%{$kata}%")
                  ->orWhere('alamat', 'like', "%{$kata}%");
            });
        }

        return view('admin.antar-jemput.index', [
            'dataPesanan'   => $query->paginate(10)->withQueryString(),
            'tab'           => $tab,
            'jumlahSiap'    => Pelanggan::siapAntarJemput()->count(),
            'jumlahRiwayat' => Pelanggan::riwayatAntarJemput()->count(),
        ]);
    }

    /**
     * Tandai terantar -> Selesai. Lewat update() Eloquent agar notifikasi pelanggan terpicu.
     * Tidak mensyaratkan lunas.
     */
    public function selesai(Pelanggan $pelanggan)
    {
        if ($pelanggan->status_cucian !== Pelanggan::STATUS_SIAP || ! $pelanggan->antar_jemput) {
            return back()->with('error', 'Pesanan ' . $pelanggan->kode() . ' tidak bisa ditandai selesai: harus berstatus siap dan berjenis antar-jemput.');
        }

        $pelanggan->update(['status_cucian' => Pelanggan::STATUS_SELESAI]);

        return back()->with('success', 'Pesanan ' . $pelanggan->kode() . ' (' . $pelanggan->nama . ') ditandai selesai.');
    }
}
