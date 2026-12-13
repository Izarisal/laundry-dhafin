<?php

use App\Http\Controllers\AkunPelangganController;
use App\Http\Controllers\AntarJemputController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuktiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PertanyaanController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Landing page publik Dhafin Laundry (bisa diakses tamu maupun yang sudah login)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/home', [HomeController::class, 'index']);
// Form pertanyaan: dibatasi 5 kiriman/menit per IP karena sekarang disimpan ke database
Route::post('question/store', [QuestionController::class, 'store'])->middleware('throttle:5,1')->name('question.store');
Route::get('question/terima-kasih', [QuestionController::class, 'thanks'])->name('question.thanks');

/*
|--------------------------------------------------------------------------
| Autentikasi (tamu)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

/*
|--------------------------------------------------------------------------
| Wajib login
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Pintu masuk umum: admin -> /admin/dashboard, pelanggan -> /pelanggan/dashboard
    Route::get('dashboard', [AuthController::class, 'home'])->name('dashboard');

    // --- Khusus PELANGGAN: portal (buat pesanan, status real-time, riwayat) ---
    Route::middleware('role:pelanggan')->group(function () {
        Route::prefix('pelanggan')->name('portal.')->group(function () {
            Route::get('dashboard', [PesananController::class, 'dashboard'])->name('dashboard');
            Route::get('status', [PesananController::class, 'aktif'])->name('status'); // potongan HTML untuk polling

            // Notifikasi status laundry (lonceng di navbar)
            Route::get('notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi');
            Route::post('notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
            Route::post('notifikasi/{id}/baca', [NotifikasiController::class, 'baca'])->whereNumber('id')->name('notifikasi.baca');
        });

        Route::prefix('pesanan')->name('pesanan.')->group(function () {
            Route::get('/', [PesananController::class, 'index'])->name('index');    // -> tab riwayat
            Route::get('buat', [PesananController::class, 'create'])->name('create'); // -> tab buat pesanan
            Route::post('/', [PesananController::class, 'store'])->name('store');
            Route::post('{pelanggan}/bayar', [PesananController::class, 'bayar'])->whereNumber('pelanggan')->name('bayar');
        });
    });

    // --- Khusus ADMIN: semua di bawah /admin/* ---
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

        Route::resource('pelanggan', PelangganController::class)->except('show');
        Route::patch('pelanggan/{pelanggan}/status', [PelangganController::class, 'updateStatus'])
            ->name('pelanggan.status');
        Route::patch('pelanggan/{pelanggan}/bayar', [PelangganController::class, 'bayar'])
            ->whereNumber('pelanggan')->name('pelanggan.bayar');

        // Antar/Jemput: pesanan siap yang diantar kurir (bukan pelanggan.* agar menu "Data Pesanan" tidak ikut aktif)
        Route::get('antar-jemput', [AntarJemputController::class, 'index'])->name('antar-jemput.index');
        Route::patch('antar-jemput/{pelanggan}/selesai', [AntarJemputController::class, 'selesai'])->name('antar-jemput.selesai');
        Route::post('antar-jemput/{pelanggan}/bukti', [AntarJemputController::class, 'unggahBukti'])
            ->whereNumber('pelanggan')->name('antar-jemput.bukti');

        // Berkas bukti disajikan lewat route admin (tanpa symlink storage, tidak bisa dibuka tanpa login admin)
        Route::get('bukti/bayar/{pelanggan}', [BuktiController::class, 'bayar'])->whereNumber('pelanggan')->name('bukti.bayar');
        Route::get('bukti/antar/{pelanggan}', [BuktiController::class, 'antar'])->whereNumber('pelanggan')->name('bukti.antar');

        Route::resource('user', UserController::class)->except('show');

        // Daftar akun pelanggan (hanya-baca) + ringkasan pesanannya
        Route::get('akun-pelanggan', [AkunPelangganController::class, 'index'])->name('akun-pelanggan.index');

        // Kotak masuk pertanyaan dari landing page
        Route::get('pertanyaan', [PertanyaanController::class, 'index'])->name('pertanyaan.index');
        Route::get('pertanyaan/{pertanyaan}', [PertanyaanController::class, 'show'])->whereNumber('pertanyaan')->name('pertanyaan.show');
        Route::post('pertanyaan/{pertanyaan}/balas', [PertanyaanController::class, 'balas'])->whereNumber('pertanyaan')->name('pertanyaan.balas');
        Route::patch('pertanyaan/{pertanyaan}/status', [PertanyaanController::class, 'updateStatus'])->name('pertanyaan.status');
        Route::delete('pertanyaan/{pertanyaan}', [PertanyaanController::class, 'destroy'])->name('pertanyaan.destroy');
    });
});

// Login dengan Google (Socialite)
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.login');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
