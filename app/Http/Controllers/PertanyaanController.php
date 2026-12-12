<?php

namespace App\Http\Controllers;

use App\Models\Pertanyaan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Kotak masuk pertanyaan - khusus admin (lihat routes/web.php).
 * Balasan dikirim admin lewat email (tombol "Balas"); di sini hanya statusnya yang dicatat.
 */
class PertanyaanController extends Controller
{
    public function index(Request $request)
    {
        $query = Pertanyaan::query()->latest();

        $statusAktif = in_array($request->query('status'), Pertanyaan::STATUS, true) ? $request->query('status') : '';
        if ($statusAktif !== '') {
            $query->where('status', $statusAktif);
        }
        if ($request->filled('q')) {
            $kata = $request->q;
            $query->where(function ($q) use ($kata) {
                $q->where('nama', 'like', "%{$kata}%")
                  ->orWhere('email', 'like', "%{$kata}%")
                  ->orWhere('pertanyaan', 'like', "%{$kata}%");
            });
        }

        return view('admin.pertanyaan.index', [
            'dataPertanyaan' => $query->paginate(10)->withQueryString(),
            'jumlahBaru'     => $jumlahBaru = Pertanyaan::baru()->count(),
            'totalSemua'     => Pertanyaan::count(),
            'statusAktif'    => $statusAktif,
        ]);
    }

    public function updateStatus(Request $request, Pertanyaan $pertanyaan)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Pertanyaan::STATUS)],
        ]);

        $pertanyaan->update([
            'status'     => $data['status'],
            'dibalas_at' => $data['status'] === Pertanyaan::STATUS_DIBALAS ? now() : null,
        ]);

        return back()->with('success', 'Status pertanyaan dari ' . $pertanyaan->nama . ' diubah menjadi ' . $pertanyaan->status . '.');
    }

    public function destroy(Pertanyaan $pertanyaan)
    {
        $pertanyaan->delete();

        return back()->with('success', 'Pertanyaan berhasil dihapus.');
    }
}
