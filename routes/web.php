<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\UserController;
// FITUR LOGIN GOOGLE 
use App\Http\Controllers\GoogleAuthController;
use Illuminate\Support\Facades\Route;

// Landing page publik Dhafin Laundry (bisa diakses tamu maupun yang sudah login)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/home', [HomeController::class, 'index']);
Route::post('question/store', [QuestionController::class, 'store'])->name('question.store');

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
        });

        Route::prefix('pesanan')->name('pesanan.')->group(function () {
            Route::get('/', [PesananController::class, 'index'])->name('index');    // -> tab riwayat
            Route::get('buat', [PesananController::class, 'create'])->name('create'); // -> tab buat pesanan
            Route::post('/', [PesananController::class, 'store'])->name('store');
        });
    });

    // --- Khusus ADMIN: semua di bawah /admin/* ---
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

        Route::resource('pelanggan', PelangganController::class)->except('show');
        Route::patch('pelanggan/{pelanggan}/status', [PelangganController::class, 'updateStatus'])
            ->name('pelanggan.status');

        Route::resource('user', UserController::class)->except('show');
    });
});


Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.login');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
