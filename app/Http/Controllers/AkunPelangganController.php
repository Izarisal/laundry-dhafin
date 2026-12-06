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
    public function index(Request $request)
    {
        $query = User::query()
            ->where('role', User::ROLE_PELANGGAN)
            ->withCount('pesanan')
            ->withSum('pesanan as total_belanja', 'total_harga')
            ->withMax('pesanan as pesanan_terakhir', 'created_at')
            ->orderBy('name');

        if ($request->filled('q')) {
            $kata = $request->q;
            $query->where(function ($q) use ($kata) {
                $q->where('name', 'like', "%{$kata}%")
                  ->orWhere('email', 'like', "%{$kata}%");
            });
        }

        return view('admin.akun-pelanggan.index', [
            'dataPelanggan' => $query->paginate(10)->withQueryString(),
            'totalAkun'     => User::where('role', User::ROLE_PELANGGAN)->count(),
        ]);
    }
}
