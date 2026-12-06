<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Hanya admin (dijaga route admin/* + middleware role:admin). Pelanggan memakai portal sendiri.
        $query = Pelanggan::query();

        $data['jumlah'] = [
            'total'    => (clone $query)->count(),
            // key lama dipertahankan agar view admin tidak berubah:
            // diproses = belum siap (Diterima/Dicuci/Disetrika), selesai = Siap Diantar/Diambil, diambil = Selesai
            'diproses' => (clone $query)->whereIn('status_cucian', [Pelanggan::STATUS_DITERIMA, Pelanggan::STATUS_DICUCI, Pelanggan::STATUS_DISETRIKA])->count(),
            'selesai'  => (clone $query)->where('status_cucian', Pelanggan::STATUS_SIAP)->count(),
            'diambil'  => (clone $query)->where('status_cucian', Pelanggan::STATUS_SELESAI)->count(),
        ];
        $data['totalHarga'] = (clone $query)->sum('total_harga');
        $data['terbaru']    = (clone $query)->latest()->limit(5)->get();

        return view('admin.dashboard', $data);
    }
}
