<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyajikan berkas bukti (pembayaran & pengantaran) ke admin lewat route berautentikasi.
 * Tidak bergantung pada symlink public/storage maupun APP_URL, dan berkas tidak bisa dibuka tanpa login admin.
 */
class BuktiController extends Controller
{
    /** Bukti pembayaran dari pelanggan (disimpan di disk "public", folder bukti-bayar). */
    public function bayar(Pelanggan $pelanggan): StreamedResponse
    {
        return $this->kirim($pelanggan->bukti_bayar, 'public', 'bukti-bayar/');
    }

    /** Bukti pengantaran dari petugas (disk "local" yang privat, folder bukti-antar). */
    public function antar(Pelanggan $pelanggan): StreamedResponse
    {
        return $this->kirim($pelanggan->bukti_antar, 'local', 'bukti-antar/');
    }

    private function kirim(?string $path, string $disk, string $folder): StreamedResponse
    {
        // Path hanya boleh berada di folder buktinya sendiri (cegah path traversal dari nilai tak terduga di DB).
        abort_if(blank($path) || ! str_starts_with($path, $folder) || str_contains($path, '..'), 404);

        $storage = Storage::disk($disk);
        abort_unless($storage->exists($path), 404);

        return $storage->response($path, null, [
            'Cache-Control'          => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
