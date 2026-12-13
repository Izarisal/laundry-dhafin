<?php

namespace App\Http\Controllers;

use App\Mail\BalasanPertanyaan;
use App\Models\Pertanyaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * Kotak masuk pertanyaan - khusus admin (lihat routes/web.php).
 * Admin menulis balasan langsung di website (halaman show); balasan disimpan lalu dikirim ke email pengirim.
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
            'jumlahBaru'     => Pertanyaan::baru()->count(),
            'totalSemua'     => Pertanyaan::count(),
            'statusAktif'    => $statusAktif,
        ]);
    }

    public function show(Pertanyaan $pertanyaan)
    {
        return view('admin.pertanyaan.show', ['pertanyaan' => $pertanyaan]);
    }

    /** Simpan balasan, kirim ke email pengirim, dan tandai dibalas. Gagal kirim = tidak ditandai dibalas. */
    public function balas(Request $request, Pertanyaan $pertanyaan)
    {
        $data = $request->validate([
            'balasan' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'balasan.required' => 'Isi balasan tidak boleh kosong.',
            'balasan.min'      => 'Balasan terlalu pendek.',
            'balasan.max'      => 'Balasan maksimal 2000 karakter.',
        ]);

        // Tujuan selalu alamat email pengirim yang tersimpan di database (bukan alamat admin/statis).
        if (! filter_var($pertanyaan->email, FILTER_VALIDATE_EMAIL)) {
            return back()->withInput()->with('error', 'Alamat email pengirim tidak valid (' . $pertanyaan->email . '), balasan belum dikirim.');
        }

        // Mailer "log" hanya menulis email ke storage/logs dan TIDAK mengirim apa pun. Jangan klaim terkirim.
        if (config('mail.default') === 'log') {
            Log::warning('Balasan pertanyaan #' . $pertanyaan->id . ' tidak dikirim: MAIL_MAILER masih "log".');

            return back()->withInput()->with('error', 'Email belum dikirim: pengiriman email di server ini masih berstatus "log" (email hanya ditulis ke storage/logs, tidak benar-benar terkirim). Atur MAIL_MAILER=smtp dan data SMTP di file .env, lalu jalankan php artisan config:clear. Balasan belum disimpan.');
        }

        try {
            Mail::to($pertanyaan->email)->send(new BalasanPertanyaan($pertanyaan, $data['balasan']));
        } catch (\Throwable $e) {
            report($e); // detail lengkap masuk storage/logs/laravel.log (tanpa kredensial)

            return back()->withInput()->with('error', 'Email gagal terkirim (' . class_basename($e) . '), balasan belum disimpan. Periksa pengaturan SMTP di .env dan storage/logs/laravel.log, lalu coba lagi.');
        }

        $pertanyaan->update([
            'balasan'    => $data['balasan'],
            'status'     => Pertanyaan::STATUS_DIBALAS,
            'dibalas_at' => now(),
        ]);

        return redirect()->route('pertanyaan.index')->with('success', 'Balasan untuk ' . $pertanyaan->nama . ' terkirim ke ' . $pertanyaan->email . '.');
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
