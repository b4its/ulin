<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Panel\A11yPreferenceController;
use App\Http\Controllers\Panel\AssistantController;
use App\Http\Controllers\Panel\AuditTrailController;
use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\LaporanController;
use App\Http\Controllers\Panel\ManajemenAksesController;
use App\Http\Controllers\Panel\ManajemenUserController;
use App\Http\Controllers\Panel\NotifikasiController;
use App\Http\Controllers\Panel\PanduanPreferenceController;
use App\Http\Controllers\Panel\PelacakanController;
use App\Http\Controllers\Panel\PengajuanController;
use App\Http\Controllers\Panel\PengaturanController;
use App\Http\Controllers\Panel\PersetujuanController;
use App\Http\Controllers\Panel\PrivateFileController;
use App\Http\Controllers\Panel\ProfilController;
use App\Http\Controllers\Panel\TicketApiController;
use App\Http\Controllers\Panel\TindakLanjutController;
use App\Http\Controllers\Panel\TtsController;
use App\Http\Controllers\Panel\VerifikasiTriaseController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\PublicEmergencyController;
use App\Http\Middleware\EnsureUlinAuthenticated;
use App\Http\Middleware\EnsureUlinRoleAccess;
use Illuminate\Support\Facades\Route;

// Beranda Publik pada root "/" & Pengajuan Darurat Publik "/darurat"
Route::get('/', [PublicController::class, 'index'])->name('home');
Route::get('/darurat', [PublicEmergencyController::class, 'index'])->name('public.darurat');
Route::post('/darurat', [PublicEmergencyController::class, 'store'])->name('public.darurat.store');
Route::post('/api/sari/assess-submission', [PublicEmergencyController::class, 'assessDraft'])
    ->middleware('throttle:30,1')
    ->name('api.sari.assess');

// Autentikasi Panel ULin
Route::prefix('panel')->name('panel.')->group(function (): void {
    Route::get('/', fn () => redirect()->route('panel.dashboard'));

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/login/unlock-role-cards', [AuthController::class, 'unlockRoleCards'])->name('login.unlock-role-cards');
    Route::post('/login/lock-role-cards', [AuthController::class, 'lockRoleCards'])->name('login.lock-role-cards');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

    // TTS publik untuk aksesibilitas (non-PII text) atau dapat diakses saat panel aktif
    Route::match(['get', 'post'], '/api/tts', [TtsController::class, 'speak'])->name('api.tts');

    // Seluruh halaman & API internal wajib terautentikasi & aktif
    Route::middleware(EnsureUlinAuthenticated::class)->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/export', [DashboardController::class, 'exportCsv'])->name('dashboard.export');

        Route::middleware(EnsureUlinRoleAccess::class.':peta')->group(function (): void {
            Route::get('/peta-respons', [DashboardController::class, 'map'])->name('peta');
        });

        Route::middleware(EnsureUlinRoleAccess::class.':verifikasi_triase')->group(function (): void {
            Route::get('/verifikasi-triase', [VerifikasiTriaseController::class, 'index'])->name('verifikasi-triase');
            Route::post('/verifikasi-triase/report/{reportCode}', [VerifikasiTriaseController::class, 'verifyReport'])->name('verifikasi-triase.verify-report');
            Route::post('/verifikasi-triase/reassignment/{code}', [VerifikasiTriaseController::class, 'decideReassignment'])->name('verifikasi-triase.reassign');
            Route::post('/verifikasi-triase/sari-decision', [VerifikasiTriaseController::class, 'decideSariSuggestion'])->name('verifikasi-triase.sari-decision');
        });

        Route::middleware(EnsureUlinRoleAccess::class.':pengajuan')->group(function (): void {
            Route::get('/pengajuan', [PengajuanController::class, 'index'])->name('pengajuan');
            Route::post('/pengajuan', [PengajuanController::class, 'store'])->name('pengajuan.store');
            Route::put('/pengajuan/{code}', [PengajuanController::class, 'update'])->name('pengajuan.update');
            Route::post('/pengajuan/draft', [PengajuanController::class, 'saveDraft'])->name('pengajuan.draft.save');
            Route::delete('/pengajuan/draft', [PengajuanController::class, 'clearDraft'])->name('pengajuan.draft.clear');
        });

        Route::middleware(EnsureUlinRoleAccess::class.':persetujuan')->group(function (): void {
            Route::get('/persetujuan', [PersetujuanController::class, 'index'])->name('persetujuan');
            Route::post('/persetujuan', [PersetujuanController::class, 'decide'])->name('persetujuan.decide');
            Route::post('/persetujuan/triage', [PersetujuanController::class, 'triage'])->name('persetujuan.triage');
            Route::post('/persetujuan/assign', [PersetujuanController::class, 'assign'])->name('persetujuan.assign');
        });

        Route::middleware(EnsureUlinRoleAccess::class.':tindak_lanjut')->group(function (): void {
            Route::get('/tindak-lanjut', [TindakLanjutController::class, 'index'])->name('tindak-lanjut');
            Route::post('/tindak-lanjut/start', [TindakLanjutController::class, 'start'])->name('tindak-lanjut.start');
            Route::post('/tindak-lanjut/progress', [TindakLanjutController::class, 'progress'])->name('tindak-lanjut.progress');
            Route::post('/tindak-lanjut/reassign', [TindakLanjutController::class, 'requestReassignment'])->name('tindak-lanjut.reassign');
            Route::post('/tindak-lanjut/complete', [TindakLanjutController::class, 'complete'])->name('tindak-lanjut.complete');
            Route::post('/tindak-lanjut/audit-incident/{reportCode}', [TindakLanjutController::class, 'auditIncident'])->name('tindak-lanjut.audit-incident');
        });

        Route::middleware(EnsureUlinRoleAccess::class.':pelacakan')->group(function (): void {
            Route::get('/pelacakan', [PelacakanController::class, 'index'])->name('pelacakan');
            Route::get('/pelacakan/{code}', [PelacakanController::class, 'show'])->name('pelacakan.detail');
            Route::put('/pelacakan/{code}', [PelacakanController::class, 'update'])->name('pelacakan.update');
            Route::delete('/pelacakan/{code}', [PelacakanController::class, 'destroy'])->name('pelacakan.destroy');
            Route::post('/pelacakan/{code}/confirm', [PelacakanController::class, 'confirmOrReopen'])->name('pelacakan.confirm');
            Route::post('/pelacakan/{code}/comment', [PelacakanController::class, 'comment'])->name('pelacakan.comment');
        });

        Route::middleware(EnsureUlinRoleAccess::class.':laporan')->group(function (): void {
            Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
            Route::get('/laporan/export', [LaporanController::class, 'exportCsv'])->name('laporan.export');
        });

        Route::middleware(EnsureUlinRoleAccess::class.':audit')->group(function (): void {
            Route::get('/audit-trail', [AuditTrailController::class, 'index'])->name('audit-trail');
        });

        // Asisten Chat Sari & Pertimbangan AI Sari (seluruh pengguna terautentikasi)
        Route::get('/asisten-sari', [AssistantController::class, 'page'])->name('asisten-sari');
        Route::post('/asisten-sari/policy', [AssistantController::class, 'updatePolicy'])->name('asisten-sari.policy');
        Route::post('/asisten-sari/reject-consideration', [AssistantController::class, 'rejectAllConsideration'])->name('asisten-sari.reject-consideration');

        // Notifikasi pribadi (seluruh pengguna terautentikasi)
        Route::get('/notifikasi/riwayat', [NotifikasiController::class, 'history'])->name('notifikasi.riwayat');
        Route::post('/notifikasi/riwayat/{id}/read', [NotifikasiController::class, 'markRead'])->name('notifikasi.read');
        Route::post('/notifikasi/riwayat/read-all', [NotifikasiController::class, 'markAllRead'])->name('notifikasi.read-all');

        // API Internal terautentikasi
        Route::get('/api/notifications', [NotifikasiController::class, 'poll'])->name('api.notifications');
        Route::get('/api/tickets/{code}', [TicketApiController::class, 'show'])->name('api.tickets.show');
        Route::get('/api/assistant/session', [AssistantController::class, 'session'])->name('api.assistant.session');
        Route::delete('/api/assistant/session', [AssistantController::class, 'resetSession'])->name('api.assistant.session.reset');
        Route::post('/api/assistant', [AssistantController::class, 'query'])->name('api.assistant');
        Route::post('/api/assistant/stream', [AssistantController::class, 'stream'])->name('api.assistant.stream');
        Route::get('/api/assistant/pengajuan-options', [AssistantController::class, 'pengajuanOptions'])->name('api.assistant.pengajuan-options');
        Route::post('/api/assistant/submit-pengajuan', [AssistantController::class, 'submitPengajuan'])->name('api.assistant.submit-pengajuan');
        Route::post('/api/assistant/workflow-action', [AssistantController::class, 'workflowAction'])->name('api.assistant.workflow-action');
        Route::get('/api/sari/audit-preview', [AssistantController::class, 'sariAuditPreview'])->name('api.sari.audit-preview');
        Route::post('/api/sari/reaudit', [AssistantController::class, 'sariReaudit'])->name('api.sari.reaudit');
        Route::get('/api/a11y-preferences', [A11yPreferenceController::class, 'show'])->name('api.a11y.show');
        Route::post('/api/a11y-preferences', [A11yPreferenceController::class, 'update'])->name('api.a11y.update');
        Route::delete('/api/a11y-preferences', [A11yPreferenceController::class, 'reset'])->name('api.a11y.reset');
        Route::get('/api/panduan-preferences', [PanduanPreferenceController::class, 'show'])->name('api.panduan.show');
        Route::post('/api/panduan-preferences', [PanduanPreferenceController::class, 'update'])->name('api.panduan.update');

        // Streaming File Privat terotorisasi
        Route::get('/files/ticket/{code}/attachment', [PrivateFileController::class, 'ticketAttachment'])->name('files.ticket-attachment');
        Route::get('/files/ticket/{code}/evidence/{evidenceId}', [PrivateFileController::class, 'ticketEvidence'])->name('files.ticket-evidence');
        Route::get('/files/report/{reportCode}/attachment', [PrivateFileController::class, 'reportAttachment'])->name('files.report-attachment');

        // Siaran Notifikasi (Admin Sistem / sesuai izin Manajemen Akses)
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
            Route::post('/users/{id}/reactivate', [ManajemenUserController::class, 'reactivate'])->name('users.reactivate');
            Route::delete('/users/{id}', [ManajemenUserController::class, 'destroy'])->name('users.destroy');
            Route::post('/users/reset', [ManajemenUserController::class, 'reset'])->name('users.reset');
        });

        Route::middleware(EnsureUlinRoleAccess::class.':pengaturan')->group(function (): void {
            Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
            Route::post('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
            Route::post('/pengaturan/operasional', [PengaturanController::class, 'updateOperational'])->name('pengaturan.operasional');
            Route::post('/pengaturan/pertimbangan-policy', [PengaturanController::class, 'updateConsiderationPolicy'])->name('pengaturan.pertimbangan.policy');
            Route::post('/pengaturan/tolak-semua-pertimbangan', [PengaturanController::class, 'rejectAllConsideration'])->name('pengaturan.reject-consideration');
            Route::post('/pengaturan/kategori', [PengaturanController::class, 'storeCategory'])->name('pengaturan.category');
            Route::put('/pengaturan/kategori/{id}', [PengaturanController::class, 'updateCategory'])->name('pengaturan.category.update');
            Route::delete('/pengaturan/kategori/{id}', [PengaturanController::class, 'destroyCategory'])->name('pengaturan.category.destroy');
            Route::post('/pengaturan/unit', [PengaturanController::class, 'storeUnit'])->name('pengaturan.unit');
            Route::put('/pengaturan/unit/{id}', [PengaturanController::class, 'updateUnit'])->name('pengaturan.unit.update');
            Route::delete('/pengaturan/unit/{id}', [PengaturanController::class, 'destroyUnit'])->name('pengaturan.unit.destroy');
            Route::post('/pengaturan/reset', [PengaturanController::class, 'reset'])->name('pengaturan.reset');
        });

        Route::get('/profil', [ProfilController::class, 'edit'])->name('profil');
        Route::post('/profil', [ProfilController::class, 'update'])->name('profil.update');
        Route::get('/panduan', fn () => view('panel.panduan'))->name('panduan');
    });
});
