<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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

    /**
     * Unggah bukti pengantaran (foto). Hanya admin/petugas (route di grup role:admin); pelanggan tidak punya akses.
     * Hanya untuk pesanan antar-jemput yang sudah siap diantar atau selesai. Mengunggah ulang menggantikan bukti lama.
     */
    public function unggahBukti(Request $request, Pelanggan $pelanggan)
    {
        if (! $pelanggan->antar_jemput || ! in_array($pelanggan->status_cucian, [Pelanggan::STATUS_SIAP, Pelanggan::STATUS_SELESAI], true)) {
            return back()->with('error', 'Bukti pengantaran hanya bisa diunggah untuk pesanan antar-jemput yang berstatus siap diantar atau selesai.');
        }

        $request->validate([
            'bukti_antar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:3072'],
        ], [
            'bukti_antar.required' => 'Pilih foto bukti pengantaran terlebih dahulu.',
            'bukti_antar.image'    => 'Bukti pengantaran harus berupa gambar.',
            'bukti_antar.mimes'    => 'Bukti pengantaran harus berformat JPG atau PNG.',
            'bukti_antar.max'      => 'Ukuran bukti pengantaran maksimal 3 MB.',
            'bukti_antar.uploaded' => 'Unggahan gagal. Pastikan ukuran foto maksimal 3 MB lalu coba lagi.',
        ], ['bukti_antar' => 'Bukti pengantaran']);

        $baru = null;
        try {
            $baru = $request->file('bukti_antar')->store('bukti-antar', 'local'); // disk privat, nama acak

            if (! $baru) {
                throw new \RuntimeException('Berkas tidak tersimpan.');
            }

            $lama = $pelanggan->bukti_antar;

            // Kolom bukti sengaja tidak fillable: diisi eksplisit oleh server, bukan dari input.
            $pelanggan->bukti_antar      = $baru;
            $pelanggan->bukti_antar_at   = now();
            $pelanggan->bukti_antar_oleh = $request->user()->id;
            $pelanggan->save();
        } catch (\Throwable $e) {
            report($e);
            if ($baru) {
                Storage::disk('local')->delete($baru);
            }

            return back()->with('error', 'Bukti pengantaran gagal disimpan. Silakan coba lagi.');
        }

        if ($lama && $lama !== $baru) {
            Storage::disk('local')->delete($lama);
        }

        return back()->with('success', 'Bukti pengantaran ' . $pelanggan->kode() . ' berhasil diunggah.');
    }
}
