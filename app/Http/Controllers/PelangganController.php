<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * CRUD penuh pesanan laundry - khusus admin (lihat routes/web.php).
 */
class PelangganController extends Controller
{
    public function index(Request $request)
    {
        // Dua tab: "prioritas" (default; hanya yang sedang dikerjakan) dan "semua" (seluruh pesanan)
        $tab = $request->query('tab') === 'semua' ? 'semua' : 'prioritas';

        $query = Pelanggan::with('user');

        $bayarAktif   = '';
        $layananAktif = '';

        if ($tab === 'prioritas') {
            // Tanpa Siap Diantar/Diambil & Selesai. Urutan: deadline terdekat, lalu prioritas layanan & waktu masuk (lihat scopeUrutPrioritas)
            $query->prioritasKerja()->urutPrioritas();

            // Filter cepat layanan (nilai tidak dikenal = semua layanan)

            $layananAktif = in_array($request->query('layanan'), [...array_keys(Pelanggan::FILTER_LAYANAN), 'mendesak'], true)
                ? $request->query('layanan') : '';
            if ($layananAktif === 'mendesak') {
                $query->mendesak();
            } elseif ($layananAktif !== '') {
                $query->where('jenis_laundry', Pelanggan::FILTER_LAYANAN[$layananAktif]);
            }
        } else {
            // Tab "Semua Laundry": tampilan semula, terbaru dulu
            $query->latest();

            if ($request->filled('status')) {
                $query->where('status_cucian', $request->status);
            }
            // Filter pembayaran (nilai tidak dikenal = semua)
            $bayarAktif = in_array($request->query('bayar'), Pelanggan::STATUS_BAYAR, true) ? $request->query('bayar') : '';
            if ($bayarAktif !== '') {
                $query->where('status_bayar', $bayarAktif);
            }
        }

        if ($request->filled('q')) {
            $kata = $request->q;
            $query->where(function ($q) use ($kata) {
                $q->where('nama', 'like', "%{$kata}%")
                  ->orWhere('nomor_hp', 'like', "%{$kata}%");
            });
        }

        $hitungBayar = Pelanggan::query()
            ->selectRaw('status_bayar, COUNT(*) as total')
            ->groupBy('status_bayar')
            ->pluck('total', 'status_bayar');

        // Jumlah pesanan per status untuk chip status (satu query groupBy; tidak terpengaruh filter status)
        $hitung = Pelanggan::query()
            ->selectRaw('status_cucian, COUNT(*) as total')
            ->groupBy('status_cucian')
            ->pluck('total', 'status_cucian');

        // Jumlah per layanan (hanya pesanan yang sedang dikerjakan) untuk chip filter layanan
        $hitungLayanan = Pelanggan::prioritasKerja()
            ->selectRaw('jenis_laundry, COUNT(*) as total')
            ->groupBy('jenis_laundry')
            ->pluck('total', 'jenis_laundry');

        $data['tab']           = $tab;
        $data['dataPelanggan'] = $query->paginate(10)->withQueryString();
        $data['hitungStatus']  = $hitung;
        $data['hitungBayar']   = $hitungBayar;
        $data['bayarAktif']    = $bayarAktif;
        $data['layananAktif']  = $layananAktif;
        $data['hitungLayanan'] = $hitungLayanan;
        $data['jumlahMendesak'] = Pelanggan::prioritasKerja()->mendesak()->count();
        $data['jumlahPrioritas'] = (int) $hitungLayanan->sum();
        $data['totalSemua']    = (int) $hitung->sum();
        return view('admin.pelanggan.index', $data);
    }

    public function create()
    {
        $data['dataUser'] = User::where('role', User::ROLE_PELANGGAN)->orderBy('name')->get();
        return view('admin.pelanggan.create', $data);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        Pelanggan::create($data); // total_harga dihitung otomatis di model

        return redirect()->route('pelanggan.index')->with('success', 'Pesanan berhasil ditambahkan.');
    }

    public function edit(Pelanggan $pelanggan)
    {
        $data['pesanan']  = $pelanggan;
        $data['dataUser'] = User::where('role', User::ROLE_PELANGGAN)->orderBy('name')->get();
        return view('admin.pelanggan.edit', $data);
    }

    public function update(Request $request, Pelanggan $pelanggan)
    {
        $pelanggan->update($this->validasi($request));

        return redirect()->route('pelanggan.index')->with('success', 'Pesanan berhasil diperbarui.');
    }

    /**
     * Ubah status cucian saja (dropdown cepat di tabel).
     */
    public function updateStatus(Request $request, Pelanggan $pelanggan)
    {
        $data = $request->validate([
            'status_cucian' => ['required', Rule::in(Pelanggan::STATUS)],
        ]);

        $pelanggan->update($data);

        return back()->with('success', "Status pesanan {$pelanggan->nama} diubah menjadi {$pelanggan->status_cucian}.");
    }

    /**
     * Pembayaran oleh admin: konfirmasi pengajuan, tolak (dengan catatan), atau tandai lunas langsung (mis. tunai di outlet).
     */
    public function bayar(Request $request, Pelanggan $pelanggan)
    {
        $data = $request->validate([
            'aksi'          => ['required', Rule::in(['konfirmasi', 'tolak', 'lunas'])],
            'catatan_bayar' => ['nullable', 'required_if:aksi,tolak', 'string', 'max:255'],
        ], [
            'catatan_bayar.required_if' => 'Catatan penolakan wajib diisi.',
        ]);

        $buktiLama = null;
        $hasil = DB::transaction(function () use ($pelanggan, $data, &$buktiLama) {
            $p = Pelanggan::whereKey($pelanggan->getKey())->lockForUpdate()->firstOrFail();
            $menunggu = $p->status_bayar === Pelanggan::BAYAR_MENUNGGU;

            switch ($data['aksi']) {
                case 'konfirmasi':
                    if (! $menunggu) {
                        return ['error', 'Pesanan ' . $p->kode() . ' tidak sedang menunggu konfirmasi.'];
                    }
                    $p->update(['status_bayar' => Pelanggan::BAYAR_LUNAS, 'catatan_bayar' => null]);

                    return ['success', 'Pembayaran ' . $p->kode() . ' dikonfirmasi lunas.'];

                case 'tolak':
                    if (! $menunggu) {
                        return ['error', 'Pesanan ' . $p->kode() . ' tidak sedang menunggu konfirmasi.'];
                    }
                    $buktiLama = $p->bukti_bayar;
                    $p->update([
                        'status_bayar'  => Pelanggan::BAYAR_BELUM,
                        'catatan_bayar' => $data['catatan_bayar'],
                        'bukti_bayar'   => null,
                        'metode_bayar'  => null,
                        'dibayar_at'    => null,
                    ]);

                    return ['success', 'Pembayaran ' . $p->kode() . ' ditolak dan dikembalikan ke Belum Dibayar.'];

                default: // lunas langsung
                    if ($p->status_bayar === Pelanggan::BAYAR_LUNAS) {
                        return ['error', 'Pesanan ' . $p->kode() . ' sudah lunas.'];
                    }
                    $p->update([
                        'status_bayar'  => Pelanggan::BAYAR_LUNAS,
                        'metode_bayar'  => $p->metode_bayar ?: 'Tunai di Outlet',
                        'dibayar_at'    => $p->dibayar_at ?: now(),
                        'catatan_bayar' => null,
                    ]);

                    return ['success', 'Pesanan ' . $p->kode() . ' ditandai lunas.'];
            }
        });

        if ($buktiLama) {
            Storage::disk('public')->delete($buktiLama);
        }

        return back()->with($hasil[0], $hasil[1]);
    }

    public function destroy(Pelanggan $pelanggan)
    {
        $pelanggan->delete();

        return redirect()->route('pelanggan.index')->with('success', 'Pesanan berhasil dihapus.');
    }

    private function validasi(Request $request): array
    {
        $ada = $request->has('antar_jemput'); // form lama tanpa field ini = perilaku lama (tidak diubah)

        $data = $request->validate([
            'antar_jemput'      => ['nullable', 'boolean'],
            'user_id'           => ['nullable', Rule::exists('users', 'id')->where('role', User::ROLE_PELANGGAN)],
            'nama'              => ['required', 'string', 'max:100'],
            // Alamat wajib kecuali admin memilih antar & ambil sendiri (antar_jemput = 0).
            'alamat'            => ['required_unless:antar_jemput,0', 'nullable', 'string', 'max:500'],
            'jenis_laundry'     => ['required', Rule::in(Pelanggan::JENIS_LAUNDRY)],
            'jenis_pengerjaan'  => ['required', Rule::in(Pelanggan::JENIS_PENGERJAAN)],
            'nomor_hp'          => ['required', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'deskripsi_layanan' => ['nullable', 'string', 'max:1000'],
            'total_kilo'        => ['required', 'numeric', 'min:0.1', 'max:999'],
            'status_cucian'     => ['required', Rule::in(Pelanggan::STATUS)],
            'status_bayar'      => ['required', Rule::in(Pelanggan::STATUS_BAYAR)],
        ], [
            'required'       => ':attribute wajib diisi.',
            'in'             => ':attribute tidak valid.',
            'numeric'        => ':attribute harus berupa angka.',
            'total_kilo.min' => 'Total kilo minimal 0,1.',
            'nomor_hp.regex' => 'Nomor HP tidak valid (8-20 digit).',
            'alamat.required_unless' => 'Alamat wajib diisi untuk antar-jemput.',
        ], [
            'nama'             => 'Nama',
            'alamat'           => 'Alamat',
            'jenis_laundry'    => 'Jenis laundry',
            'jenis_pengerjaan' => 'Jenis pengerjaan',
            'nomor_hp'         => 'Nomor HP',
            'total_kilo'       => 'Total kilo',
            'status_cucian'    => 'Status cucian',
            'status_bayar'     => 'Status pembayaran',
        ]);

        if ($ada) {
            $data['antar_jemput'] = $request->boolean('antar_jemput');
            if (! $data['antar_jemput']) {
                $data['alamat'] = Pelanggan::ALAMAT_OUTLET;
            }
        } else {
            unset($data['antar_jemput']); // biarkan default DB / nilai lama
        }

        return $data;
    }
}
