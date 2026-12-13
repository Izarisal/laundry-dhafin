<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Daftar akun berperan "pelanggan" beserta ringkasan pesanannya - khusus admin, hanya-baca.
 * Mengubah/menghapus akun tetap lewat menu Data User.
 */
class AkunPelangganController extends Controller
{
    private const FILTER = ['sudah', 'belum'];

    public function index(Request $request)
    {
        $query = User::query()
            ->where('role', User::ROLE_PELANGGAN)
            ->withCount('pesanan')
            ->withSum('pesanan as total_belanja', 'total_harga')
            ->withMax('pesanan as pesanan_terakhir', 'created_at')
            ->orderBy('name');

        // Tab: sudah / belum pernah memesan (nilai lain diabaikan = semua akun)
        $filter = in_array($request->query('filter'), self::FILTER, true) ? $request->query('filter') : '';
        if ($filter === 'sudah') {
            $query->has('pesanan');
        } elseif ($filter === 'belum') {
            $query->doesntHave('pesanan');
        }

        if ($request->filled('q')) {
            $kata = $request->q;
            $query->where(function ($q) use ($kata) {
                $q->where('name', 'like', "%{$kata}%")
                  ->orWhere('email', 'like', "%{$kata}%");
            });
        }

        $akun = User::where('role', User::ROLE_PELANGGAN);

        return view('admin.akun-pelanggan.index', [
            'dataPelanggan' => $query->paginate(10)->withQueryString(),
            'totalAkun'     => (clone $akun)->count(),
            'jumlahSudah'   => (clone $akun)->has('pesanan')->count(),
            'filterAktif'   => $filter,
        ]);
    }
}
