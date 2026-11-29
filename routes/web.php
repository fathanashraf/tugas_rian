<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\AhpController;
use App\Http\Middleware\CheckRole;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FormController;

// Halaman Utama
Route::get('/', function () {
    return view('welcome');
});

// Fallback route 'login' jika belum memakai Breeze/Fortify/Jetstream
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('auth.login');
Route::post('/login', [AuthController::class, 'login'])->name('login');

// Rute Logout
Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->name('logout');

// Rute Dashboard (mengarahkan sesuai role user yang login)
Route::middleware(['auth'])->get('/dashboard', function () {
    $user = Auth::user();

    if ($user && ($user->role ?? null) === 'admin') {
        return redirect('/admin');
    }

    return redirect('/kuesioner');
})->name('dashboard');

// Rute Khusus Admin (Dilindungi Middleware Auth & Role Admin)
Route::middleware(['auth', CheckRole::class . ':admin'])->group(function () {
    // Dashboard / Master Data Admin
    Route::get('/admin', [MasterController::class, 'index'])->name('admin.index');

    // Alternatif
    Route::post('/admin/alternatif', [MasterController::class, 'storeAlternatif'])->name('admin.alternatif.store');
    Route::put('/admin/alternatif/{id}', [MasterController::class, 'updateAlternatif'])->name('admin.alternatif.update');
    Route::delete('/admin/alternatif/{id}', [MasterController::class, 'destroyAlternatif'])->name('admin.alternatif.destroy');

    // Kriteria
    Route::post('/admin/kriteria', [MasterController::class, 'storeKriteria'])->name('admin.kriteria.store');
    Route::put('/admin/kriteria/{id}', [MasterController::class, 'updateKriteria'])->name('admin.kriteria.update');
    Route::delete('/admin/kriteria/{id}', [MasterController::class, 'destroyKriteria'])->name('admin.kriteria.destroy');

    // Skala Saaty
    Route::post('/admin/skala', [MasterController::class, 'storeSkala'])->name('admin.skala.store');
    Route::delete('/admin/skala/{id}', [MasterController::class, 'destroySkala'])->name('admin.skala.destroy');

    // Pertanyaan Kuesioner
    Route::post('/admin/pertanyaan', [MasterController::class, 'storePertanyaan'])->name('admin.pertanyaan.store');
    Route::put('/admin/pertanyaan/{id}', [MasterController::class, 'updatePertanyaan'])->name('admin.pertanyaan.update');
    Route::delete('/admin/pertanyaan/{id}', [MasterController::class, 'destroyPertanyaan'])->name('admin.pertanyaan.destroy');

    // Perhitungan AHP Admin
    Route::get('/admin/perhitungan', [AhpController::class, 'hitungAhp'])->name('admin.perhitungan');

    Route::get('/form/index', [FormController::class, 'index'])->name('form.index');
});

// Rute User (Kuesioner & Hasil)
Route::middleware(['auth'])->group(function () {
    Route::get('/kuesioner', [AhpController::class, 'kuesioner'])->name('kuesioner');
    Route::post('/simpan-kuesioner', [AhpController::class, 'simpanKuesioner'])->name('kuesioner.simpan');
    Route::get('/hasil', [AhpController::class, 'hasil'])->name('hasil');
});