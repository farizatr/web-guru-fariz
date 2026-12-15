<?php

use App\Http\Controllers\KelasController;
use App\Http\Controllers\RekapNilaiCetakController;
use App\Http\Controllers\SiswaController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');

    // Ditulis sebelum resource supaya "template-siswa" tidak dianggap sebagai {kelas}.
    Route::get('kelas/template-siswa', [KelasController::class, 'templateSiswa'])->name('kelas.template-siswa');

    // parameters(): tanpa ini Laravel menamai parameternya {kela} (bentuk tunggal otomatis dari "kelas")
    Route::resource('kelas', KelasController::class)
        ->only(['index', 'store', 'show'])
        ->parameters(['kelas' => 'kelas']);
    Route::post('kelas/{kelas}/import-siswa', [KelasController::class, 'importSiswa'])->name('kelas.import-siswa');
    Route::put('kelas/{kelas}/mapel', [KelasController::class, 'updateMapel'])->name('kelas.update-mapel');

    Route::resource('kelas.siswa', SiswaController::class)
        ->only(['store', 'destroy'])
        ->parameters(['kelas' => 'kelas', 'siswa' => 'siswa']);

    Route::livewire('nilai', 'pages::nilai.input')->name('nilai.input');
    Route::livewire('nilai/rekap', 'pages::nilai.rekap')->name('nilai.rekap');
    Route::get('nilai/rekap/cetak', RekapNilaiCetakController::class)->name('nilai.rekap.cetak');
    Route::livewire('nilai/jenis', 'pages::nilai.jenis')->name('nilai.jenis');
});

require __DIR__.'/settings.php';
