<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Panel\AuditTrailController;
use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\InsidenController;
use App\Http\Controllers\Panel\ManajemenAksesController;
use App\Http\Controllers\Panel\ManajemenUserController;
use App\Http\Controllers\Panel\MasterDataController;
use App\Http\Controllers\Panel\NotifikasiController;
use App\Http\Controllers\Panel\PelacakanController;
use App\Http\Controllers\Panel\PengajuanController;
use App\Http\Controllers\Panel\PengaturanController;
use App\Http\Controllers\Panel\PersetujuanController;
use App\Http\Controllers\Panel\ProfilController;
use App\Http\Controllers\Panel\TicketApiController;
use App\Http\Controllers\Panel\TindakLanjutController;
use App\Http\Controllers\Panel\TtsController;
use App\Http\Controllers\PublicController;
use App\Http\Middleware\EnsureUlinRoleAccess;
use Illuminate\Support\Facades\Route;

// Beranda Publik pada root "/"
Route::get('/', [PublicController::class, 'index'])->name('home');

// Seluruh halaman sistem & panel berada pada prefix "panel"
Route::prefix('panel')->name('panel.')->group(function (): void {
    Route::get('/', fn () => redirect()->route('panel.dashboard'));

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/export', [DashboardController::class, 'exportCsv'])->name('dashboard.export');
    Route::get('/peta-respons', [DashboardController::class, 'map'])->name('peta');

    Route::middleware(EnsureUlinRoleAccess::class.':insiden')->group(function (): void {
        Route::get('/insiden', [InsidenController::class, 'index'])->name('insiden');
        Route::post('/insiden', [InsidenController::class, 'store'])->name('insiden.store');
        Route::put('/insiden/{id}', [InsidenController::class, 'update'])->name('insiden.update');
        Route::delete('/insiden/{id}', [InsidenController::class, 'destroy'])->name('insiden.destroy');
        Route::post('/insiden/{id}/status', [InsidenController::class, 'updateStatus'])->name('insiden.status');
    });

    Route::middleware(EnsureUlinRoleAccess::class.':pengajuan')->group(function (): void {
        Route::get('/pengajuan', [PengajuanController::class, 'index'])->name('pengajuan');
        Route::post('/pengajuan', [PengajuanController::class, 'store'])->name('pengajuan.store');
        Route::put('/pengajuan/{code}', [PengajuanController::class, 'update'])->name('pengajuan.update');
    });

    Route::middleware(EnsureUlinRoleAccess::class.':persetujuan')->group(function (): void {
        Route::get('/persetujuan', [PersetujuanController::class, 'index'])->name('persetujuan');
        Route::post('/persetujuan', [PersetujuanController::class, 'decide'])->name('persetujuan.decide');
        Route::post('/persetujuan/triage', [PersetujuanController::class, 'triage'])->name('persetujuan.triage');
    });

    Route::middleware(EnsureUlinRoleAccess::class.':tindak_lanjut')->group(function (): void {
        Route::get('/tindak-lanjut', [TindakLanjutController::class, 'index'])->name('tindak-lanjut');
        Route::post('/tindak-lanjut/start', [TindakLanjutController::class, 'start'])->name('tindak-lanjut.start');
        Route::post('/tindak-lanjut/complete', [TindakLanjutController::class, 'complete'])->name('tindak-lanjut.complete');
    });

    Route::get('/pelacakan', [PelacakanController::class, 'index'])->name('pelacakan');
    Route::get('/pelacakan/{code}', [PelacakanController::class, 'show'])->name('pelacakan.detail');
    Route::put('/pelacakan/{code}', [PelacakanController::class, 'update'])->name('pelacakan.update');
    Route::delete('/pelacakan/{code}', [PelacakanController::class, 'destroy'])->name('pelacakan.destroy');
    Route::post('/pelacakan/{code}/confirm', [PelacakanController::class, 'confirmOrReopen'])->name('pelacakan.confirm');

    Route::get('/audit-trail', [AuditTrailController::class, 'index'])->name('audit-trail');

    Route::get('/api/notifications', [NotifikasiController::class, 'poll'])->name('api.notifications');
    Route::get('/api/tickets/{code}', [TicketApiController::class, 'show'])->name('api.tickets.show');
    Route::get('/api/tts', [TtsController::class, 'speak'])->name('api.tts');

    Route::middleware(EnsureUlinRoleAccess::class.':notifikasi')->group(function (): void {
        Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi');
        Route::post('/notifikasi', [NotifikasiController::class, 'store'])->name('notifikasi.store');
        Route::put('/notifikasi/{id}', [NotifikasiController::class, 'update'])->name('notifikasi.update');
        Route::delete('/notifikasi/{id}', [NotifikasiController::class, 'destroy'])->name('notifikasi.destroy');
    });

    Route::middleware(EnsureUlinRoleAccess::class.':manajemen_akses')->group(function (): void {
        Route::get('/manajemen-akses', [ManajemenAksesController::class, 'index'])->name('manajemen-akses');
        Route::post('/manajemen-akses', [ManajemenAksesController::class, 'update'])->name('manajemen-akses.update');
        Route::post('/manajemen-akses/reset', [ManajemenAksesController::class, 'reset'])->name('manajemen-akses.reset');
    });

    Route::middleware(EnsureUlinRoleAccess::class.':users')->group(function (): void {
        Route::get('/users', [ManajemenUserController::class, 'index'])->name('users');
        Route::post('/users', [ManajemenUserController::class, 'store'])->name('users.store');
        Route::put('/users/{id}', [ManajemenUserController::class, 'update'])->name('users.update');
        Route::post('/users/{id}/role', [ManajemenUserController::class, 'updateRole'])->name('users.update-role');
        Route::delete('/users/{id}', [ManajemenUserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/reset', [ManajemenUserController::class, 'reset'])->name('users.reset');
    });

    Route::middleware(EnsureUlinRoleAccess::class.':master_data')->group(function (): void {
        Route::get('/master-data', [MasterDataController::class, 'index'])->name('master-data');
        Route::post('/master-data/units', [MasterDataController::class, 'storeUnit'])->name('master-data.units.store');
        Route::put('/master-data/units/{id}', [MasterDataController::class, 'updateUnit'])->name('master-data.units.update');
        Route::delete('/master-data/units/{id}', [MasterDataController::class, 'destroyUnit'])->name('master-data.units.destroy');
        Route::post('/master-data/categories', [MasterDataController::class, 'storeCategory'])->name('master-data.categories.store');
        Route::put('/master-data/categories/{id}', [MasterDataController::class, 'updateCategory'])->name('master-data.categories.update');
        Route::delete('/master-data/categories/{id}', [MasterDataController::class, 'destroyCategory'])->name('master-data.categories.destroy');
        Route::post('/master-data/matrices/{id}', [MasterDataController::class, 'updateMatrix'])->name('master-data.matrices.update');
    });

    Route::middleware(EnsureUlinRoleAccess::class.':pengaturan')->group(function (): void {
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
        Route::post('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::post('/pengaturan/reset', [PengaturanController::class, 'reset'])->name('pengaturan.reset');
    });

    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil');
    Route::post('/profil', [ProfilController::class, 'update'])->name('profil.update');
});
