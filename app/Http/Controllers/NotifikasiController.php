<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notifikasi status laundry untuk pelanggan (ikon lonceng di navbar portal).
 * Semua query dibatasi ke user yang sedang login.
 */
class NotifikasiController extends Controller
{
    /** JSON: jumlah belum dibaca + 10 notifikasi terbaru. Dipanggil berkala (polling). */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = $user->notifikasi()->latest('id')->limit(10)->get()->map(fn (Notifikasi $n) => [
            'id'      => $n->id,
            'judul'   => $n->judul,
            'pesan'   => $n->pesan,
            'is_read' => $n->is_read,
            'waktu'   => $n->created_at->locale('id')->diffForHumans(),
        ]);

        return response()->json([
            'unread' => $user->notifikasi()->belumDibaca()->count(),
            'items'  => $items,
        ])->header('Cache-Control', 'no-store');
    }

    /** Tandai satu notifikasi sebagai dibaca. */
    public function baca(Request $request, int $id): JsonResponse
    {
        $request->user()->notifikasi()->whereKey($id)->update(['is_read' => true]);

        return response()->json(['ok' => true]);
    }

    /** Tandai semua notifikasi sebagai dibaca. */
    public function bacaSemua(Request $request): JsonResponse
    {
        $request->user()->notifikasi()->belumDibaca()->update(['is_read' => true]);

        return response()->json(['ok' => true]);
    }
}
