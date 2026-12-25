<?php

use App\Models\Incident;
use App\Models\IncidentReport;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\UlinNotification;
use App\Models\Unit;
use App\Models\User;
use App\Services\IncidentService;
use App\Support\EdgeTtsService;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function loginAsEmail(mixed $test, string $email, string $password): void
{
    $test->post('/panel/login', [
        'email' => $email,
        'password' => $password,
    ])->assertRedirect('/panel/dashboard');
}

test('beranda publik renders at root with sticky header, footer, theme switch, and ulin branding', function () {
    $response = $this->get('/');

    $response->assertStatus(200)
        ->assertSee('Siaga Saat')
        ->assertSee('Dibutuhkan.')
        ->assertSee('Unit Layanan Insiden dan Notifikasi')
        ->assertSee('sticky top-0', false)
        ->assertSee('Alur Kerja Terstruktur')
        ->assertSee('<footer', false)
        ->assertSee('data-theme-toggle', false)
        ->assertSee('assets/logo/no_bg/primary_warna_no_bg.png')
        ->assertSee('assets/logo/symbol/logo_light.png')
        ->assertSee('Get Started')
        ->assertSee('Cara Kerja')
        ->assertSee('Cara Kerja ULin di Samarinda')
        ->assertSee('ck-modal-fixed')
        ->assertSee('ck-modal-body')
        ->assertSee('/images/workflow-scenes/asap-1.webp')
        ->assertSee('/panel/login');

    UlinPrdService::ensureSeeded(force: true);
    $pemohon = User::query()->where('role_key', 'pemohon')->firstOrFail();

    $this->actingAs($pemohon)
        ->get('/')
        ->assertStatus(200)
        ->assertSee('Panel')
        ->assertSee('/panel/dashboard')
        ->assertDontSee('href="'.route('panel.login').'"', false);

    $this->actingAs($pemohon)
        ->get('/panel/login')
        ->assertRedirect('/panel/dashboard');
});

test('login page hides demo role account cards by default and unlocks only with exact access code', function () {
    $response = $this->get('/panel/login');

    $response->assertStatus(200)
        ->assertSee('Selamat Datang Kembali')
        ->assertSee('data-password-toggle="password"', false)
        ->assertSee('data-password-icon', false)
        ->assertDontSee('data-eye-closed', false)
        ->assertSee('Akses Akun Peran ULin')
        ->assertSee('role-access-code', false)
        ->assertDontSee('dina@ulin.b4its.cloud')
        ->assertDontSee('ratna@ulin.b4its.cloud')
        ->assertDontSee('AxisOryphemKeren12');

    // Wrong code must keep role cards locked and never expose accounts
    $this->postJson('/panel/login/unlock-role-cards', ['access_code' => 'KodeSalah123'])
        ->assertStatus(422)
        ->assertJson(['ok' => false]);

    $this->get('/panel/login')
        ->assertStatus(200)
        ->assertDontSee('dina@ulin.b4its.cloud')
        ->assertDontSee('ratna@ulin.b4its.cloud');

    // Exact code AxisOryphemKeren12 unlocks role account cards cleanly
    $this->postJson('/panel/login/unlock-role-cards', ['access_code' => 'AxisOryphemKeren12'])
        ->assertOk()
        ->assertJson(['ok' => true])
        ->assertJsonFragment(['email' => 'dina@ulin.b4its.cloud'])
        ->assertJsonFragment(['email' => 'ratna@ulin.b4its.cloud']);

    $this->get('/panel/login')
        ->assertStatus(200)
        ->assertSee('dina@ulin.b4its.cloud')
        ->assertSee('ratna@ulin.b4its.cloud');

    // Locking again hides them again
    $this->post('/panel/login/lock-role-cards')->assertRedirect('/panel/login');
    $this->get('/panel/login')->assertDontSee('dina@ulin.b4its.cloud');
});

test('login validates real credentials and logout redirects properly', function () {
    $this->post('/panel/login', [
        'email' => 'ratna@ulin.b4its.cloud',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');

    $this->post('/panel/logout')
        ->assertRedirect('/panel/login');

    // After logout, private dashboard must redirect back to login
    $this->get('/panel/dashboard')->assertRedirect('/panel/login');
});

test('panel dashboard renders executive command center kpis, incident filter, csv export, and sidebar for pimpinan', function () {
    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');

    $response = $this->get('/panel/dashboard');

    $response->assertStatus(200)
        ->assertSee('Pusat Kendali Insiden Eksekutif')
        ->assertSee('Total Permohonan')
        ->assertSee('Permohonan Kritis Aktif')
        ->assertSee('Kepatuhan Batas Waktu Layanan')
        ->assertSee('Ekspor Laporan Tabel')
        ->assertSee('assets/logo/symbol/logo_light.png')
        ->assertSee('assets/logo/symbol/logo_dark.png')
        ->assertSee('desktop-sidebar-toggle')
        ->assertSee('ulin-toast-container')
        ->assertSee('ulin-page-skeleton')
        ->assertSee('drawer-skeleton')
        ->assertSee('data-theme-toggle', false);

    $this->get('/panel/dashboard/export')
        ->assertStatus(200)
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});

test('peta respons page renders leaflet map and priority filter', function () {
    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');

    $this->get('/panel/peta-respons')
        ->assertStatus(200)
        ->assertSee('Peta Respons Darurat')
        ->assertSee('ulin-response-map')
        ->assertSee('ulin-full-map-modal')
        ->assertSee('Legenda Peta');

    $this->get('/panel/peta-respons?prioritas=CRITICAL')
        ->assertStatus(200)
        ->assertSee('ULIN-2026-0001');
});

test('pengajuan page renders multi-step form, draft saving, and handles submission for pemohon', function () {
    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');

    $this->get('/panel/pengajuan')
        ->assertStatus(200)
        ->assertSee('Ajukan Layanan Darurat')
        ->assertSee('Insiden yang Sedang Terjadi')
        ->assertSee('Kategori Layanan')
        ->assertSee('pengajuan-map')
        ->assertSee('pengajuan-lat')
        ->assertSee('pengajuan-lng')
        ->assertSee('pengajuan-new-map')
        ->assertSee('Daerah yang Terdampak')
        ->assertSee('id="new-incident-location-input" readonly', false)
        ->assertSee('pengajuan-report-file-preview-btn')
        ->assertSee('pengajuan-report-file-change-btn')
        ->assertSee('pengajuan-report-file-remove-btn')
        ->assertDontSee('Latitude (Opsional)')
        ->assertDontSee('Longitude (Opsional)')
        ->assertSee('pengajuan-preview-modal')
        ->assertSee('pengajuan-preview-map')
        ->assertSee('pengajuan-preview-confirm');

    $this->postJson('/panel/pengajuan/draft', [
        'step' => 2,
        'payload' => ['title' => 'Draf Ruang Aman'],
    ])->assertStatus(200)->assertJson(['ok' => true]);

    $this->assertDatabaseHas('ticket_drafts', ['step' => 2]);

    $this->post('/panel/pengajuan', [
        'title' => 'Ruang aman berfilter udara',
        'location' => 'Gedung Rektorat, Jl. Ganesha No. 10',
        'lat' => -6.890123,
        'lng' => 107.611456,
        'urgency_level' => 'CRITICAL',
        'description' => 'Penambahan 2 ruang aman berfilter HEPA.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    $this->assertDatabaseHas('tickets', [
        'ticket_code' => 'ULIN-2026-0004',
        'location' => 'Gedung Rektorat, Jl. Ganesha No. 10',
        'lat' => -6.890123,
        'lng' => 107.611456,
    ]);
});

test('persetujuan page renders priority queue, triage, and decision actions', function () {
    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');

    $this->get('/panel/persetujuan')
        ->assertStatus(200)
        ->assertSee('Persetujuan Berjenjang')
        ->assertSee('ULIN-2026-0001');

    $this->post('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-0001',
        'action' => 'APPROVE',
        'note' => 'Disetujui untuk segera dilaksanakan.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0001');
});

test('tindak lanjut page renders 5-column kanban board and interactive proof gate', function () {
    loginAsEmail($this, 'arif@ulin.b4its.cloud', 'UlinPetugas2026!');

    $this->get('/panel/tindak-lanjut')
        ->assertStatus(200)
        ->assertSee('Ruang Kerja Tindak Lanjut')
        ->assertSee('Menunggu Penugasan')
        ->assertSee('Perlu Perbaikan')
        ->assertSee('Panel Unggah Bukti Penyelesaian');
});

test('pelacakan and detail permohonan render search results and 7-stage progress tracker', function () {
    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');

    $this->get('/panel/pelacakan')
        ->assertStatus(200)
        ->assertSee('Pelacakan Permohonan')
        ->assertSee('ULIN-2026-0001');

    $this->get('/panel/pelacakan?q=ULIN-2026-0001')
        ->assertStatus(200)
        ->assertSee('Ruang aman berfilter udara');

    $this->get('/panel/pelacakan/ULIN-2026-0001')
        ->assertStatus(200)
        ->assertSee('Diajukan')
        ->assertSee('Diverifikasi')
        ->assertSee('Disetujui')
        ->assertSee('Riwayat Proses')
        ->assertSee('Lampiran &amp; Bukti', false);
});

test('audit trail renders logs and filtered view', function () {
    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');

    $this->get('/panel/audit-trail')
        ->assertStatus(200)
        ->assertSee('Audit Trail')
        ->assertSee('TANGGAL')
        ->assertSee('JAM · WIB')
        ->assertSee('Lihat Selengkapnya')
        ->assertSee('audit-detail-modal')
        ->assertSee('audit-activity-fit')
        ->assertSee('audit-modal-incident-link')
        ->assertSee('Dina Pratiwi');

    $this->get('/panel/audit-trail?filter=keputusan_bukti')
        ->assertStatus(200)
        ->assertSee('Audit Trail Sistem')
        ->assertSee('Arif Wibowo');
});

test('pengaturan page provides submenus, live preview, and saves global design settings', function () {
    loginAsEmail($this, 'admin@ulin.b4its.cloud', 'UlinAdmin2026!');

    $this->get('/panel/pengaturan')
        ->assertStatus(200)
        ->assertSee('Pengaturan Halaman Global')
        ->assertSee('Pratinjau Real-Time')
        ->assertSee('Simpan Desain')
        ->assertDontSee('Matriks Persetujuan &amp; SLA', false)
        ->assertSee('pengaturan-section-tabs')
        ->assertSee('Unit Organisasi')
        ->assertSee('Kategori Layanan')
        ->assertSee('tts_voice_profile')
        ->assertSee('tts_voice_speaker')
        ->assertSee('data-searchable-select')
        ->assertSee('en-US-EmmaMultilingualNeural')
        ->assertSee('ms-MY-YasminNeural')
        ->assertSee('tts_rate')
        ->assertSee('tts-preview-play-btn')
        ->assertSee('data-option-group="font_scale"', false)
        ->assertSee('focus-within:border-orange-500', false)
        ->assertSee('syncOptionHighlights', false)
        ->assertDontSee('Ganti peran demo aktif');

    $this->post('/panel/pengaturan', [
        'font_family' => 'editorial_serif',
        'font_scale' => '110',
        'accent_color' => '#2563EB',
        'border_radius' => '24',
        'default_theme' => 'dark',
        'layout_density' => 'spacious',
        'tts_voice_profile' => 'tegas_resmi',
        'tts_voice_speaker' => 'bima_komandan_id',
        'tts_rate' => '1.15',
    ])->assertRedirect('/panel/pengaturan?tab=tampilan');

    $this->get('/')
        ->assertStatus(200)
        ->assertSee('font-size: 110%', false)
        ->assertSee('#2563EB', false)
        ->assertSee('ULIN_TTS_CONFIG')
        ->assertSee('tegas_resmi')
        ->assertSee('bima_komandan_id');

    expect(EdgeTtsService::resolveVoiceAndProsody(['lang' => 'id-ID', 'gender' => 'female', 'pitch' => 1.2, 'rate' => 1.0])['voice'])
        ->toBe('id-ID-GadisNeural');
    expect(EdgeTtsService::resolveVoiceAndProsody(['lang' => 'id-ID', 'gender' => 'male', 'pitch' => 0.7, 'rate' => 1.0])['voice'])
        ->toBe('id-ID-ArdiNeural');
    expect(EdgeTtsService::resolveVoiceAndProsody(['neural' => 'en-US-EmmaMultilingualNeural', 'lang' => 'en-US', 'gender' => 'female', 'pitch' => 1.0, 'rate' => 1.0])['voice'])
        ->toBe('en-US-EmmaMultilingualNeural');
    $this->getJson('/panel/api/tts')->assertStatus(422);
});

test('peralatan ulin unified launcher with asisten ulin and accessibility renders on all pages', function (string $uri, string $email, string $pass) {
    if ($email !== '') {
        loginAsEmail($this, $email, $pass);
    }

    $this->get($uri)
        ->assertStatus(200)
        ->assertSee('Peralatan Ulin')
        ->assertSee('peralatan-ulin-toggle')
        ->assertSee('peralatan-ulin-menu')
        ->assertSee('Asisten Ulin')
        ->assertSee('asisten-ulin-panel')
        ->assertSee('Halo! Saya Sari yang akan memandu anda, tanyakan tentang pengajuan, insiden aktif, dan apa yang bisa anda lakukan')
        ->assertSee('asisten-quick-toggle')
        ->assertSee('asisten-quick-menu')
        ->assertSee('asisten-quick-close')
        ->assertSee('Pertanyaan Cepat')
        ->assertSee('Tanyakan Sari..')
        ->assertSee('Apa yang bisa saya lakukan?')
        ->assertSee('Tugas yang menunggu saya')
        ->assertSee('asisten-chat-map-clear')
        ->assertSee('asisten-chat-file-preview')
        ->assertSee('asisten-chat-file-change')
        ->assertSee('asisten-chat-file-clear')
        ->assertSee('asisten-chat-file-preview-box')
        ->assertSee('data-chat-mode="modal"', false)
        ->assertSee('asisten-ulin-expand')
        ->assertSee('avatar-stage')
        ->assertSee('avatar-stage-canvas')
        ->assertSee('js/ulin-avatar.js')
        ->assertSee('Lewati ke konten utama')
        ->assertSee('id="main-content"', false)
        ->assertSee('Aksesibilitas')
        ->assertSee('ulin-a11y-panel')
        ->assertSee('ulin-a11y-expand')
        ->assertSee('ULIN_ACCOUNT_SCOPE')
        ->assertSee('data-a11y-toggle="tts_enabled"', false)
        ->assertSee('1. Penglihatan (Visual)')
        ->assertSee('2. Pendengaran (Audio)')
        ->assertSee('4. Kognitif');
})->with([
    ['/', '', ''],
    ['/panel/login', '', ''],
    ['/panel/dashboard', 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!'],
    ['/panel/pengajuan', 'dina@ulin.b4its.cloud', 'UlinPemohon2026!'],
    ['/panel/persetujuan', 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!'],
    ['/panel/peta-respons', 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!'],
    ['/panel/tindak-lanjut', 'arif@ulin.b4its.cloud', 'UlinPetugas2026!'],
    ['/panel/pelacakan', 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!'],
    ['/panel/pelacakan/ULIN-2026-0001', 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!'],
    ['/panel/audit-trail', 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!'],
    ['/panel/pengaturan', 'admin@ulin.b4its.cloud', 'UlinAdmin2026!'],
]);

test('role-based sidebar and access boundaries restrict unauthorized modules', function () {
    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');

    $this->get('/panel/dashboard')
        ->assertStatus(200)
        ->assertSee('Selamat Datang, Dina Pratiwi')
        ->assertDontSee('href="'.route('panel.persetujuan').'"', false)
        ->assertDontSee('href="'.route('panel.tindak-lanjut').'"', false)
        ->assertDontSee('href="'.route('panel.pengaturan').'"', false);

    $this->get('/panel/persetujuan')->assertRedirect('/panel/dashboard');
    $this->get('/panel/pengaturan')->assertRedirect('/panel/dashboard');
    $this->post('/panel/pengaturan', [])->assertStatus(403);
    $this->post('/panel/persetujuan', ['ticket_code' => 'ULIN-2026-0001', 'action' => 'APPROVE'])->assertStatus(403);

    loginAsEmail($this, 'arif@ulin.b4its.cloud', 'UlinPetugas2026!');

    $this->get('/panel/dashboard')
        ->assertStatus(200)
        ->assertSee('Papan Tugas Lapangan')
        ->assertSee('href="'.route('panel.pengajuan').'"', false)
        ->assertDontSee('href="'.route('panel.persetujuan').'"', false);

    $this->get('/panel/persetujuan')->assertRedirect('/panel/dashboard');
    $this->post('/panel/persetujuan', ['ticket_code' => 'ULIN-2026-0001', 'action' => 'APPROVE'])->assertStatus(403);
});

test('end-to-end real accounts workflow transitions request from pemohon to closed with proof guardrail', function () {
    Storage::fake('local');

    // 1. Pemohon logs in and creates emergency request
    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');

    $this->post('/panel/pengajuan', [
        'title' => 'Dispensasi Mahasiswa Kabut Asap',
        'location' => 'Fakultas MIPA',
        'urgency_level' => 'CRITICAL',
        'description' => 'Dispensasi kuliah luring dan distribusi 150 masker N95.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    // 2. Kepala Unit (unit AKD for Dispensasi) approves level 1
    UlinPrdService::ensureSeeded();
    $ticket = Ticket::query()->where('ticket_code', 'ULIN-2026-0004')->firstOrFail();
    $satria = User::query()->where('email', 'satria@ulin.b4its.cloud')->firstOrFail();
    $satria->update(['unit_id' => $ticket->assigned_unit_id]);

    loginAsEmail($this, 'satria@ulin.b4its.cloud', 'UlinKepala2026!');
    $this->post('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-0004',
        'action' => 'APPROVE',
        'note' => 'Dispensasi disetujui unit.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    // 3. Pimpinan approves final decision (L2)
    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');
    $this->post('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-0004',
        'action' => 'APPROVE',
        'note' => 'Disetujui untuk segera dilaksanakan.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    // 4. Petugas Lapangan in matching unit starts execution & uploads real proof file
    $arif = User::query()->where('email', 'arif@ulin.b4its.cloud')->firstOrFail();
    $arif->update(['unit_id' => $ticket->assigned_unit_id]);

    loginAsEmail($this, 'arif@ulin.b4its.cloud', 'UlinPetugas2026!');
    $this->post('/panel/tindak-lanjut/start', [
        'ticket_code' => 'ULIN-2026-0004',
        'note' => 'Memproses surat dispensasi.',
    ])->assertRedirect('/panel/tindak-lanjut?kode=ULIN-2026-0004');

    $proof = UploadedFile::fake()->image('bukti-dispensasi.jpg');
    $this->post('/panel/tindak-lanjut/complete', [
        'ticket_code' => 'ULIN-2026-0004',
        'proof_file' => $proof,
        'notes' => 'Surat dispensasi resmi telah diterbitkan.',
    ])->assertRedirect('/panel/tindak-lanjut?kode=ULIN-2026-0004');

    // 5. Pemohon confirms closure
    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');
    $this->post('/panel/pelacakan/ULIN-2026-0004/confirm', [
        'action' => 'CONFIRM_CLOSE',
        'note' => 'Terima kasih, bantuan sudah diterima.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    $this->get('/panel/pelacakan/ULIN-2026-0004')
        ->assertStatus(200)
        ->assertSee('Selesai')
        ->assertSee('Dispensasi Mahasiswa Kabut Asap');

    $this->get('/panel/audit-trail?q=ULIN-2026-0004')
        ->assertRedirect('/panel/dashboard');

    loginAsEmail($this, 'rina@ulin.b4its.cloud', 'UlinVerifikator2026!');
    $this->get('/panel/audit-trail?q=ULIN-2026-0004')
        ->assertStatus(200)
        ->assertSee('Konfirmasi Selesai oleh Pemohon')
        ->assertSee('Arif Wibowo');
});

test('admin sistem can manage role access permissions and non-admin cannot access it', function () {
    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');
    $this->get('/panel/manajemen-akses')->assertRedirect('/panel/dashboard');
    $this->post('/panel/manajemen-akses', [])->assertStatus(403);

    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');
    $this->get('/panel/manajemen-akses')->assertRedirect('/panel/dashboard');

    loginAsEmail($this, 'admin@ulin.b4its.cloud', 'UlinAdmin2026!');
    $this->get('/panel/manajemen-akses')
        ->assertStatus(200)
        ->assertSee('Matriks Hak Akses Role')
        ->assertDontSee('Dina Pratiwi');

    $this->post('/panel/manajemen-akses', [
        'permissions' => [
            'pemohon' => ['pengajuan', 'pelacakan', 'audit'],
            'verifikator' => ['persetujuan', 'pelacakan', 'notifikasi'],
            'kepala_unit' => ['persetujuan', 'pelacakan'],
            'pimpinan' => ['persetujuan', 'pelacakan', 'laporan'],
            'petugas' => ['tindak_lanjut', 'pelacakan'],
        ],
    ])->assertRedirect('/panel/manajemen-akses');

    expect(UlinAuthService::canAccess('pemohon', 'audit'))->toBeFalse();
});

test('admin sistem can manage users with deactivation and broadcast filtered notifications', function () {
    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');
    $this->get('/panel/users')->assertRedirect('/panel/dashboard');
    $this->get('/panel/notifikasi')->assertRedirect('/panel/dashboard');

    loginAsEmail($this, 'admin@ulin.b4its.cloud', 'UlinAdmin2026!');
    $this->get('/panel/users')
        ->assertStatus(200)
        ->assertSee('Daftar User Sistem')
        ->assertSee('user-search-input')
        ->assertDontSee('admin@ulin.b4its.cloud');

    $this->get('/panel/users?q=Dina')
        ->assertStatus(200)
        ->assertSee('Dina Pratiwi')
        ->assertDontSee('Rina Mahendra');

    $this->post('/panel/users', [
        'name' => 'Budi Santoso',
        'email' => 'budi@ulin.b4its.cloud',
        'unit' => 'Unit Kesehatan Kampus',
        'role_key' => 'petugas',
        'password' => 'BudiPetugas2026!',
    ])->assertRedirect('/panel/users');

    // Duplicate email must fail validation instead of overwriting existing user
    $this->post('/panel/users', [
        'name' => 'Budi Duplikat',
        'email' => 'budi@ulin.b4its.cloud',
        'unit' => 'Unit Lain',
        'role_key' => 'pemohon',
        'password' => 'Rahasia2026!',
    ])->assertSessionHasErrors('email');

    // Deactivate Budi safely (soft delete preserves history)
    $budi = User::query()->where('email', 'budi@ulin.b4its.cloud')->firstOrFail();
    $this->delete("/panel/users/{$budi->id}")->assertRedirect('/panel/users');
    expect(User::query()->find($budi->id))->toBeNull();
    expect(User::withTrashed()->find($budi->id)?->is_active)->toBeFalse();

    // Broadcast notification to pemohon & petugas only
    $this->post('/panel/notifikasi', [
        'title' => 'Siaga Kabut Asap Level Tinggi',
        'detail' => 'Gunakan masker N95 di area terbuka.',
        'target_roles' => ['pemohon', 'petugas'],
    ])->assertRedirect('/panel/notifikasi');

    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');
    $this->get('/panel/dashboard')->assertSee('Siaga Kabut Asap Level Tinggi');

    loginAsEmail($this, 'rina@ulin.b4its.cloud', 'UlinVerifikator2026!');
    $this->get('/panel/dashboard')->assertDontSee('Siaga Kabut Asap Level Tinggi');
});

test('personal notifications cap at 5 records, format relative time, and exclude items older than 2 weeks', function () {
    UlinPrdService::ensureSeeded();
    $dina = User::query()->where('email', 'dina@ulin.b4its.cloud')->firstOrFail();
    UlinNotification::query()->where('user_id', $dina->id)->delete();

    $now = now();
    $rows = [
        ['title' => 'Notif 1', 'message' => 'Baru', 'created_at' => $now->copy()->subSeconds(5)],
        ['title' => 'Notif 2', 'message' => 'Menit', 'created_at' => $now->copy()->subMinutes(2)],
        ['title' => 'Notif 3', 'message' => 'Jam', 'created_at' => $now->copy()->subHour()],
        ['title' => 'Notif 4', 'message' => 'Hari', 'created_at' => $now->copy()->subDays(3)],
        ['title' => 'Notif 5', 'message' => 'Lima', 'created_at' => $now->copy()->subDays(5)],
        ['title' => 'Notif 6 Terpotong', 'message' => 'Enam', 'created_at' => $now->copy()->subDays(6)],
        ['title' => 'Notif Kadaluarsa', 'message' => 'Lewat 2 minggu', 'created_at' => $now->copy()->subDays(15)],
    ];

    foreach ($rows as $row) {
        $n = new UlinNotification([
            'user_id' => $dina->id,
            'type' => 'SYSTEM',
            'scope' => 'PERSONAL',
            'title' => $row['title'],
            'message' => $row['message'],
        ]);
        $n->created_at = $row['created_at'];
        $n->updated_at = $row['created_at'];
        $n->save();
    }

    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');

    $this->get('/panel/dashboard')
        ->assertStatus(200)
        ->assertSee('5 detik yang lalu')
        ->assertSee('2 menit yang lalu')
        ->assertSee('1 jam yang lalu')
        ->assertSee('3 hari yang lalu')
        ->assertSee('Notif 5')
        ->assertDontSee('Notif 6 Terpotong')
        ->assertDontSee('Notif Kadaluarsa');

    $this->getJson('/panel/api/notifications')
        ->assertStatus(200)
        ->assertJsonCount(5, 'notifications')
        ->assertJsonFragment(['title' => 'Notif 1']);
});

test('prd acceptance criteria: strict proof guardrail rejects RESOLVED without proof file (HTTP 422)', function () {
    UlinPrdService::ensureSeeded();
    loginAsEmail($this, 'arif@ulin.b4its.cloud', 'UlinPetugas2026!');

    $this->postJson('/panel/tindak-lanjut/complete', [
        'ticket_code' => 'ULIN-2026-0002',
        'notes' => 'Sudah dikirim tanpa lampiran.',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['proof_file']);
});

test('prd acceptance criteria: requester role isolation blocks viewing another requester ticket (HTTP 403)', function () {
    UlinPrdService::ensureSeeded();

    $otherRequester = User::query()->create([
        'name' => 'Pemohon Lain',
        'email' => 'lain@ulin.b4its.cloud',
        'password' => 'Secret123!',
        'role_key' => 'pemohon',
        'unit' => 'Unit Umum',
        'initials' => 'PL',
    ]);

    loginAsEmail($this, $otherRequester->email, 'Secret123!');
    $this->get('/panel/pelacakan/ULIN-2026-0001')->assertStatus(403);
});

test('prd acceptance criteria: approver L1 cannot approve L2 ticket (HTTP 403)', function () {
    UlinPrdService::ensureSeeded();
    loginAsEmail($this, 'satria@ulin.b4its.cloud', 'UlinKepala2026!');

    $this->post('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-0001',
        'action' => 'APPROVE',
        'note' => 'Mencoba bypass L2.',
    ])->assertStatus(403);
});

test('prd acceptance criteria: reject, revision, and reopen require non-empty reason note', function () {
    UlinPrdService::ensureSeeded();
    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');

    $this->postJson('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-0001',
        'action' => 'REJECT',
        'note' => '',
    ])->assertStatus(422)->assertJsonValidationErrors(['note']);

    $this->postJson('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-0001',
        'action' => 'REQUEST_REVISION',
        'note' => '   ',
    ])->assertStatus(422)->assertJsonValidationErrors(['note']);
});

test('prd acceptance criteria: priority queue sorts CRITICAL first and earliest SLA', function () {
    UlinPrdService::ensureSeeded();

    $incident = Incident::query()->where('status', 'ACTIVE')->first();
    $cat = ServiceCategory::query()->first();
    $pemohon = User::query()->where('role_key', 'pemohon')->first();

    $low = Ticket::query()->create([
        'ticket_code' => 'ULIN-2026-9001',
        'incident_id' => $incident->id,
        'requester_id' => $pemohon->id,
        'service_category_id' => $cat->id,
        'assigned_unit_id' => $cat->default_unit_id,
        'title' => 'Tiket Low Masuk Duluan',
        'description' => 'Low priority',
        'location' => 'Gedung B',
        'urgency_level' => 'LOW',
        'status' => 'IN_APPROVAL',
        'sla_due_at' => now()->addHours(72),
    ]);

    $critical = Ticket::query()->create([
        'ticket_code' => 'ULIN-2026-9002',
        'incident_id' => $incident->id,
        'requester_id' => $pemohon->id,
        'service_category_id' => $cat->id,
        'assigned_unit_id' => $cat->default_unit_id,
        'title' => 'Tiket Critical Masuk Belakangan',
        'description' => 'Critical priority',
        'location' => 'Gedung C',
        'urgency_level' => 'CRITICAL',
        'status' => 'IN_APPROVAL',
        'sla_due_at' => now()->addHours(6),
    ]);

    $sorted = UlinPrdService::sortPriorityQueue(collect([$low, $critical]));
    expect($sorted->first()->ticket_code)->toBe('ULIN-2026-9002');
});

test('prd dispatcher can create incident with broadcast and admin manages users', function () {
    UlinPrdService::ensureSeeded();
    loginAsEmail($this, 'rina@ulin.b4its.cloud', 'UlinVerifikator2026!');

    $this->get('/panel/insiden')->assertStatus(404);

    $dispatcher = UlinAuthService::activeUser();
    $created = IncidentService::createOfficial([
        'title' => 'Banjir Bandang Kampus Selatan',
        'type' => 'Banjir',
        'severity_level' => 'CRITICAL',
        'status' => 'ACTIVE',
        'description' => 'Evakuasi ruang bawah tanah.',
        'broadcast' => true,
    ], $dispatcher);

    expect($created)->not->toBeNull();

    $this->assertDatabaseHas('incidents', ['title' => 'Banjir Bandang Kampus Selatan', 'status' => 'ACTIVE']);

    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');
    $this->get('/panel/users')->assertRedirect('/panel/dashboard');

    loginAsEmail($this, 'admin@ulin.b4its.cloud', 'UlinAdmin2026!');
    $this->get('/panel/users')->assertStatus(200);
    $this->get('/panel/master-data')->assertStatus(404);
});

test('prd dynamic approval matrix: dispensasi LOW skips L2 and goes straight to QUEUED after L1', function () {
    UlinPrdService::ensureSeeded();

    $dispensasi = ServiceCategory::query()->where('name', 'like', '%Dispensasi%')->first();
    $incident = Incident::query()->where('status', 'ACTIVE')->first();

    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');
    $this->post('/panel/pengajuan', [
        'incident_id' => $incident->id,
        'service_category_id' => $dispensasi->id,
        'urgency_level' => 'LOW',
        'title' => 'Dispensasi Ringan',
        'location' => 'Prodi Informatika',
        'description' => 'Izin keterlambatan presensi 1 hari.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    $satria = User::query()->where('email', 'satria@ulin.b4its.cloud')->firstOrFail();
    $satria->update(['unit_id' => $dispensasi->default_unit_id]);

    loginAsEmail($this, 'satria@ulin.b4its.cloud', 'UlinKepala2026!');
    $this->post('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-0004',
        'action' => 'APPROVE',
        'note' => 'Disetujui L1 tanpa perlu L2.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    $this->assertDatabaseHas('tickets', [
        'ticket_code' => 'ULIN-2026-0004',
        'status' => 'QUEUED',
    ]);
});

test('prd requester reopen transitions VERIFICATION to IN_PROGRESS and auto-close closes after 48h', function () {
    UlinPrdService::ensureSeeded();

    $ticket = Ticket::query()->where('ticket_code', 'ULIN-2026-0002')->first();
    $ticket->update([
        'status' => 'VERIFICATION',
        'resolved_at' => now(),
    ]);

    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');

    $this->postJson('/panel/pelacakan/ULIN-2026-0002/confirm', [
        'action' => 'REQUEST_REOPEN',
        'note' => '',
    ])->assertStatus(422)->assertJsonValidationErrors(['note']);

    $this->post('/panel/pelacakan/ULIN-2026-0002/confirm', [
        'action' => 'REQUEST_REOPEN',
        'note' => 'Jumlah masker baru 150 pcs, kurang 150 pcs.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0002');

    $this->assertDatabaseHas('tickets', ['ticket_code' => 'ULIN-2026-0002', 'status' => 'IN_PROGRESS', 'reopened_count' => 1]);
    $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id, 'action' => 'REOPEN', 'to_status' => 'IN_PROGRESS']);

    $ticket->refresh();
    $ticket->update([
        'status' => 'VERIFICATION',
        'resolved_at' => now()->subHours(49),
    ]);

    $closedCount = UlinPrdService::autoCloseStaleResolved();
    expect($closedCount)->toBe(1);
    $this->assertDatabaseHas('tickets', [
        'ticket_code' => 'ULIN-2026-0002',
        'status' => 'CLOSED',
        'confirmation_type' => 'AUTO_CLOSED',
    ]);
});

test('prd sla engine triggers warning notification at >= 75 percent elapsed', function () {
    UlinPrdService::ensureSeeded();

    $ticket = Ticket::query()->where('ticket_code', 'ULIN-2026-0001')->first();
    $ticket->created_at = now()->subHours(5);
    $ticket->sla_due_at = now()->addHour();
    $ticket->sla_warning_sent = false;
    $ticket->save();

    $meta = UlinPrdService::slaMeta($ticket->fresh());
    expect($meta['warning'])->toBeTrue();
    $this->assertDatabaseHas('notifications', [
        'ticket_id' => $ticket->id,
        'type' => 'SLA_WARNING',
    ]);
});

test('prd emergency escalation marks CRITICAL >50% response SLA as ESCALATED and allows L2 ESCALATION_OVERRIDE with mandatory note', function () {
    UlinPrdService::ensureSeeded();

    $incident = Incident::query()->where('status', 'ACTIVE')->first();
    $cat = ServiceCategory::query()->first();
    $pemohon = User::query()->where('role_key', 'pemohon')->first();

    $ticket = Ticket::query()->create([
        'ticket_code' => 'ULIN-2026-9901',
        'incident_id' => $incident->id,
        'requester_id' => $pemohon->id,
        'service_category_id' => $cat->id,
        'assigned_unit_id' => $cat->default_unit_id,
        'title' => 'Darurat Oksigen ICU Kampus',
        'description' => 'Butuh tabung oksigen segera.',
        'location' => 'Klinik Kampus',
        'urgency_level' => 'CRITICAL',
        'status' => 'IN_APPROVAL',
        'approval_step' => 1,
        'sla_response_due_at' => now()->addMinutes(30),
        'sla_due_at' => now()->addHours(4),
    ]);
    $ticket->created_at = now()->subMinutes(90);
    $ticket->save();

    $meta = UlinPrdService::slaMeta($ticket->fresh());
    expect($meta['escalated'])->toBeTrue();
    $this->assertDatabaseHas('tickets', ['ticket_code' => 'ULIN-2026-9901', 'is_escalated' => 1]);
    $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id, 'action' => 'AUTO_ESCALATED']);

    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');

    $this->postJson('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-9901',
        'action' => 'ESCALATION_OVERRIDE',
        'note' => '',
    ])->assertStatus(422)->assertJsonValidationErrors(['note']);

    $this->postJson('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-9901',
        'action' => 'ESCALATION_OVERRIDE',
        'note' => 'Override L2 karena kondisi darurat.',
    ])->assertStatus(200)->assertJsonFragment(['status' => 'QUEUED']);

    $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id, 'action' => 'ESCALATION_OVERRIDE']);
});

test('prd in-place revision keeps approval_step and drawer api enforces requester 403 isolation', function () {
    UlinPrdService::ensureSeeded();
    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');

    $this->postJson('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-0001',
        'action' => 'REQUEST_REVISION',
        'note' => 'Lampirkan denah ruang.',
    ])->assertStatus(200);

    $this->assertDatabaseHas('tickets', [
        'ticket_code' => 'ULIN-2026-0001',
        'status' => 'IN_APPROVAL',
        'approval_step' => 2,
        'needs_revision' => 1,
    ]);

    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');
    $this->getJson('/panel/api/tickets/ULIN-2026-0001')
        ->assertStatus(200)
        ->assertJsonPath('ticket.needs_revision', true);

    $other = User::query()->create([
        'name' => 'Pemohon Lain API',
        'email' => 'lain-api@ulin.b4its.cloud',
        'password' => 'Secret123!',
        'role_key' => 'pemohon',
        'unit' => 'Umum',
        'initials' => 'PL',
    ]);
    loginAsEmail($this, $other->email, 'Secret123!');
    $this->getJson('/panel/api/tickets/ULIN-2026-0001')->assertStatus(403);
});

test('prd document upload allows only pdf or image and stores in private storage', function () {
    Storage::fake('local');
    UlinPrdService::ensureSeeded();

    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');

    $badFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');
    $this->postJson('/panel/pengajuan', [
        'title' => 'Tes Upload Invalid',
        'location' => 'Gedung A',
        'urgency_level' => 'HIGH',
        'description' => 'Mencoba upload txt.',
        'supporting_attachment' => $badFile,
    ])->assertStatus(422)->assertJsonValidationErrors(['supporting_attachment']);

    $pdfFile = UploadedFile::fake()->create('kondisi-asap.pdf', 50, 'application/pdf');
    $this->post('/panel/pengajuan', [
        'title' => 'Tes Upload PDF Valid',
        'location' => 'Gedung A',
        'urgency_level' => 'HIGH',
        'description' => 'Upload PDF valid.',
        'supporting_attachment' => $pdfFile,
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    $ticket = Ticket::query()->where('ticket_code', 'ULIN-2026-0004')->firstOrFail();
    expect($ticket->supporting_attachment)->toStartWith('ulin/attachments/');
    Storage::disk('local')->assertExists($ticket->supporting_attachment);

    $this->get('/panel/pelacakan/ULIN-2026-0004')
        ->assertStatus(200)
        ->assertSee('Pratinjau Dokumen')
        ->assertSee('ulin-doc-preview-modal');

    // Authorized requester can stream private attachment
    $this->get(route('panel.files.ticket-attachment', 'ULIN-2026-0004'))->assertStatus(200);

    loginAsEmail($this, 'arif@ulin.b4its.cloud', 'UlinPetugas2026!');
    $this->postJson('/panel/tindak-lanjut/complete', [
        'ticket_code' => 'ULIN-2026-0002',
        'proof_file' => $badFile,
        'notes' => 'Mencoba upload txt.',
    ])->assertStatus(422)->assertJsonValidationErrors(['proof_file']);
});

test('admin-only crud enforces 403 for non-admin and allows search pagination', function () {
    UlinPrdService::ensureSeeded();

    loginAsEmail($this, 'rina@ulin.b4its.cloud', 'UlinVerifikator2026!');
    $this->put('/panel/pelacakan/ULIN-2026-0001', [
        'title' => 'Coba Edit Non-Admin',
        'location' => 'Lokasi',
        'urgency_level' => 'HIGH',
    ])->assertStatus(403);
    $this->delete('/panel/pelacakan/ULIN-2026-0001')->assertStatus(403);

    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');
    $this->put('/panel/pelacakan/ULIN-2026-0001', [
        'title' => 'Coba Edit Pimpinan',
        'location' => 'Lokasi',
        'urgency_level' => 'HIGH',
    ])->assertStatus(403);

    loginAsEmail($this, 'admin@ulin.b4its.cloud', 'UlinAdmin2026!');
    $this->put('/panel/pelacakan/ULIN-2026-0001', [
        'title' => 'Ruang aman berfilter udara (Diperbarui Admin)',
        'location' => 'Gedung Kuliah A, Lantai 2',
        'urgency_level' => 'CRITICAL',
    ])->assertRedirect('/panel/pelacakan');

    $this->assertDatabaseHas('tickets', [
        'ticket_code' => 'ULIN-2026-0001',
        'title' => 'Ruang aman berfilter udara (Diperbarui Admin)',
    ]);

    $this->get('/panel/dashboard')->assertStatus(200)->assertSee('data-ulin-search="dashboard-pq"', false)->assertSee('data-per-page="4"', false);

    // Separated Pengaturan tabs: Unit Organisasi & Kategori Layanan with CRUD, search, and pagination (> 4)
    $this->get('/panel/pengaturan?tab=unit')
        ->assertStatus(200)
        ->assertSee('data-ulin-search="pengaturan-units"', false)
        ->assertSee('data-ulin-list="pengaturan-units"', false)
        ->assertSee('data-per-page="4"', false);

    $this->post('/panel/pengaturan/unit', [
        'code' => 'LAB',
        'name' => 'Unit Laboratorium Terpadu',
        'description' => 'Pengelolaan lab darurat',
    ])->assertRedirect('/panel/pengaturan?tab=unit');

    $labUnit = Unit::query()->where('code', 'LAB')->firstOrFail();
    $this->put('/panel/pengaturan/unit/'.$labUnit->id, [
        'code' => 'LAB',
        'name' => 'Unit Lab & Riset',
        'description' => 'Diperbarui',
    ])->assertRedirect('/panel/pengaturan?tab=unit');
    $this->assertDatabaseHas('units', ['id' => $labUnit->id, 'name' => 'Unit Lab & Riset']);

    $this->get('/panel/pengaturan?tab=kategori')
        ->assertStatus(200)
        ->assertSee('data-ulin-search="pengaturan-categories"', false)
        ->assertSee('data-ulin-list="pengaturan-categories"', false)
        ->assertSee('data-per-page="4"', false);

    $this->post('/panel/pengaturan/kategori', [
        'name' => 'Dukungan Perangkat Lab',
        'default_unit_id' => $labUnit->id,
        'description' => 'Alat ukur darurat',
    ])->assertRedirect('/panel/pengaturan?tab=kategori');

    $newCat = ServiceCategory::query()->where('name', 'Dukungan Perangkat Lab')->firstOrFail();
    $this->put('/panel/pengaturan/kategori/'.$newCat->id, [
        'name' => 'Dukungan Riset & Lab',
        'default_unit_id' => $labUnit->id,
        'description' => 'Diperbarui',
    ])->assertRedirect('/panel/pengaturan?tab=kategori');
    $this->assertDatabaseHas('service_categories', ['id' => $newCat->id, 'name' => 'Dukungan Riset & Lab']);

    $this->delete('/panel/pengaturan/kategori/'.$newCat->id)->assertRedirect('/panel/pengaturan?tab=kategori');
    $this->assertDatabaseMissing('service_categories', ['id' => $newCat->id]);

    $this->delete('/panel/pengaturan/unit/'.$labUnit->id)->assertRedirect('/panel/pengaturan?tab=unit');
    $this->assertDatabaseMissing('units', ['id' => $labUnit->id]);
});

test('requester reports new incident as PENDING_VERIFICATION which operator verifies and activates', function () {
    UlinPrdService::ensureSeeded();

    // 1. Pemohon reports a new incident -> creates IncidentReport (PENDING_VERIFICATION), does NOT auto-create active Incident!
    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');
    $this->post('/panel/pengajuan', [
        'incident_mode' => 'new',
        'new_incident_title' => 'Banjir Gedung Olahraga',
        'new_incident_type' => 'Banjir',
        'urgency_level' => 'HIGH',
        'title' => 'Penyediaan perahu karet dan posko kering',
        'location' => 'Gedung Olahraga Kampus',
        'description' => 'Air setinggi 60cm menggenangi akses utama.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    $this->assertDatabaseHas('incident_reports', [
        'title' => 'Banjir Gedung Olahraga',
        'status' => 'PENDING_VERIFICATION',
    ]);
    $this->assertDatabaseMissing('incidents', [
        'title' => 'Banjir Gedung Olahraga',
    ]);
    $this->assertDatabaseHas('tickets', [
        'ticket_code' => 'ULIN-2026-0004',
        'status' => 'OPEN',
        'incident_id' => null,
    ]);

    // Also test focused "Laporkan Kejadian Baru" submission (incident-only without service ticket fields)
    $this->post('/panel/pengajuan', [
        'incident_mode' => 'new',
        'new_incident_title' => 'Kebakaran Panel Listrik Sektor Utara',
        'new_incident_type' => 'Kebakaran',
        'new_incident_location' => 'Gedung Sektor Utara',
        'new_incident_description' => 'Terlihat asap dari panel listrik lantai 1.',
    ])->assertRedirect('/panel/pengajuan');

    $this->assertDatabaseHas('incident_reports', [
        'title' => 'Kebakaran Panel Listrik Sektor Utara',
        'status' => 'PENDING_VERIFICATION',
    ]);

    // Check Audit Insiden section renders on pelacakan-detail
    $this->get('/panel/pelacakan/ULIN-2026-0001')
        ->assertStatus(200)
        ->assertSee('Audit Insiden &amp; Verifikasi Kejadian', false);

    // 2. Operator Posko verifies report & activates official incident in Verifikasi & Triase
    loginAsEmail($this, 'rina@ulin.b4its.cloud', 'UlinVerifikator2026!');
    $this->post('/panel/verifikasi-triase/report/RPT-2026-0001', [
        'decision' => 'VALIDATE_NEW_INCIDENT',
        'incident_title' => 'Banjir Gedung Olahraga',
        'severity_level' => 'CRITICAL',
        'verification_method' => 'Pengecekan Lapangan',
        'verification_notes' => 'Terverifikasi banjir 60cm di akses utama GOR.',
    ])->assertRedirect('/panel/verifikasi-triase?report=RPT-2026-0001');

    $this->assertDatabaseHas('incidents', [
        'title' => 'Banjir Gedung Olahraga',
        'status' => 'ACTIVE',
    ]);

    // 3. Operator Posko triages the ticket to IN_APPROVAL
    $ticket = Ticket::query()->where('ticket_code', 'ULIN-2026-0004')->firstOrFail();
    $this->post('/panel/persetujuan/triage', [
        'ticket_code' => 'ULIN-2026-0004',
        'triage_action' => 'APPROVE_TRIAGE',
        'urgency_level' => 'CRITICAL',
        'assigned_unit_id' => $ticket->assigned_unit_id,
        'note' => 'Prioritas kritis untuk evakuasi GOR.',
    ])->assertRedirect('/panel/persetujuan?kode=ULIN-2026-0004');

    $this->assertDatabaseHas('tickets', [
        'ticket_code' => 'ULIN-2026-0004',
        'status' => 'IN_APPROVAL',
        'urgency_level' => 'CRITICAL',
    ]);
});

test('tindak lanjut can audit pemohon incident report as valid so pemohon can submit aid under it', function () {
    UlinPrdService::ensureSeeded(force: true);
    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');

    // 1. Pemohon reports new incident with uploaded evidence file -> unverified, NOT in pengajuan active incidents yet
    $this->post('/panel/pengajuan', [
        'incident_mode' => 'new',
        'new_incident_title' => 'Pohon Tumbang Sungai Pinang',
        'new_incident_type' => 'Angin Kencang / Pohon Tumbang',
        'new_incident_location' => 'Jl. D.I. Panjaitan, Sungai Pinang, Samarinda',
        'impact_scope' => 'Jalan Utama & Sekitar Kampus',
        'estimated_affected_count' => 120,
        'new_incident_description' => 'Pohon besar menutup jalan utama.',
        'lat' => -0.491,
        'lng' => 117.145,
        'report_attachment' => UploadedFile::fake()->image('bukti-pohon.jpg'),
    ])->assertRedirect();

    $this->assertDatabaseMissing('incidents', [
        'title' => 'Pohon Tumbang Sungai Pinang',
    ]);

    $report = IncidentReport::query()->where('title', 'Pohon Tumbang Sungai Pinang')->firstOrFail();

    // 2. Petugas Lapangan audits incident inside /panel/tindak-lanjut?tab=audit_insiden and can view uploaded file
    loginAsEmail($this, 'arif@ulin.b4its.cloud', 'UlinPetugas2026!');
    $this->get('/panel/tindak-lanjut?tab=audit_insiden')
        ->assertStatus(200)
        ->assertSee('Audit Insiden Baru Pemohon')
        ->assertSee($report->report_code)
        ->assertSee('Pohon Tumbang Sungai Pinang')
        ->assertSee('Jalan Utama &amp; Sekitar Kampus', false)
        ->assertSee('120 orang')
        ->assertSee('dina@ulin.b4its.cloud')
        ->assertSee('ta-map-wrap')
        ->assertSee('ta-evidence-preview-btn')
        ->assertSee('ta-evidence-inline')
        ->assertSee('ta-evidence-download-link')
        ->assertSee('bukti-pohon.jpg')
        ->assertSee('ta-prev-audit-wrap');

    $this->get(route('panel.files.report-attachment', $report->report_code))
        ->assertStatus(200);

    $this->post("/panel/tindak-lanjut/audit-incident/{$report->report_code}", [
        'decision' => 'VALIDATE_NEW_INCIDENT',
        'incident_title' => 'Pohon Tumbang Sungai Pinang',
        'severity_level' => 'HIGH',
        'verification_method' => 'Pemeriksaan Lapangan Petugas',
        'verification_notes' => 'Terverifikasi di lapangan dan perlu penanganan.',
        'broadcast_incident' => '1',
    ])->assertRedirect('/panel/tindak-lanjut?tab=audit_insiden');

    $this->assertDatabaseHas('incidents', [
        'title' => 'Pohon Tumbang Sungai Pinang',
        'status' => 'ACTIVE',
    ]);

    // 3. Pemohon now sees the validated active incident + its source in /panel/pengajuan
    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');
    $this->get('/panel/pengajuan')
        ->assertStatus(200)
        ->assertSee('Pohon Tumbang Sungai Pinang')
        ->assertSee("Dilaporkan oleh: Dina Pratiwi ({$report->report_code})")
        ->assertSee('Riwayat Laporan Insiden Anda')
        ->assertSee('Terverifikasi di lapangan dan perlu penanganan.');
});

test('public darurat page allows unregistered guest to submit emergency with only name and auto-creates pemohon account', function () {
    UlinPrdService::ensureSeeded(force: true);

    $this->get('/')
        ->assertStatus(200)
        ->assertSee('Laporkan')
        ->assertSee('data-open-laporkan-modal')
        ->assertSee('public-laporkan-modal')
        ->assertSee('public-laporkan-backdrop')
        ->assertSee('laporkan-preview-modal')
        ->assertSee('laporkan-preview-confirm')
        ->assertSee('laporkan-preview-map')
        ->assertSee('lp-val-file-btn')
        ->assertSee('laporkan-preview-doc-wrap')
        ->assertSee('laporkan-preview-doc-body')
        ->assertSee('darurat-guest-name');

    $this->get('/darurat')
        ->assertStatus(200)
        ->assertSee('darurat-guest-name')
        ->assertSee('darurat-map')
        ->assertSee('name="location" readonly', false)
        ->assertSee('name="new_incident_location" readonly', false)
        ->assertSee('data-searchable-select');

    $incident = Incident::query()->where('status', 'ACTIVE')->firstOrFail();
    $category = ServiceCategory::query()->where('is_active', true)->firstOrFail();

    $response = $this->post('/darurat', [
        'guest_name' => 'Warga Samarinda Uji',
        'incident_mode' => 'existing',
        'incident_id' => $incident->id,
        'service_category_id' => $category->id,
        'title' => 'Butuh Perahu Karet Banjir',
        'description' => 'Air setinggi pinggang di Loa Bakung.',
        'requester_urgency' => 'CRITICAL',
        'location' => 'Loa Bakung, Kec. Sungai Kunjang, Samarinda',
        'lat' => -0.5218,
        'lng' => 117.0885,
    ]);

    $createdUser = User::query()->where('name', 'Warga Samarinda Uji')->first();
    expect($createdUser)->not->toBeNull();
    expect($createdUser->role_key)->toBe('pemohon');
    expect($createdUser->email)->toEndWith('@ulin.b4its.cloud');

    $ticket = Ticket::query()->where('title', 'Butuh Perahu Karet Banjir')->first();
    expect($ticket)->not->toBeNull();
    expect((int) $ticket->requester_id)->toBe((int) $createdUser->id);
    $response->assertRedirect(route('panel.pelacakan.detail', $ticket->ticket_code));
});

test('step-by-step panduan tutorial renders per section on landing page and panel page for all roles', function () {
    UlinPrdService::ensureSeeded(force: true);

    $this->get('/')
        ->assertStatus(200)
        ->assertSee('id="panduan"', false)
        ->assertSee('Panduan &amp; Tutorial Penggunaan Sistem', false)
        ->assertSee('data-panduan-tab="tamu"', false)
        ->assertSee('data-panduan-tab="asisten"', false)
        ->assertDontSee('data-panduan-tab="posko"', false)
        ->assertDontSee('data-panduan-tab="admin"', false)
        ->assertSee('Langkah 1:')
        ->assertSee('Bacakan Bagian Ini')
        ->assertSee('peralatan-open-panduan')
        ->assertSee('panduan-ulin-panel')
        ->assertSee('data-panduan-practice')
        ->assertSee('data-panduan-start-section')
        ->assertSee('data-panduan-sim')
        ->assertSee('data-panduan-progress-text')
        ->assertSee('Budi Santoso (Contoh Praktek)')
        ->assertSee('Panduan Sistem ULin');

    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');

    $this->get('/panel/dashboard')
        ->assertStatus(200)
        ->assertSee('peralatan-open-panduan')
        ->assertSee('panduan-ulin-panel')
        ->assertSee('data-panduan-tab="pemohon"', false)
        ->assertSee('data-panduan-tab="pemohon_pelacakan"', false)
        ->assertSee('data-panduan-tab="operasional_peta"', false)
        ->assertDontSee('data-panduan-tab="pemantauan_audit"', false)
        ->assertSee('data-panduan-tab="pemantauan_notif"', false)
        ->assertDontSee('data-panduan-tab="posko"', false);

    $this->get('/panel/panduan')
        ->assertStatus(200)
        ->assertSee('Panduan Penggunaan Sistem ULin')
        ->assertSee('data-panduan-tab="pemohon"', false)
        ->assertSee('data-panduan-tab="pemohon_pelacakan"', false)
        ->assertSee('data-panduan-tab="operasional_peta"', false)
        ->assertDontSee('data-panduan-tab="pemantauan_audit"', false)
        ->assertSee('data-panduan-tab="pemantauan_notif"', false)
        ->assertSee('data-panduan-tab="asisten"', false)
        ->assertDontSee('data-panduan-tab="tamu"', false)
        ->assertDontSee('data-panduan-tab="admin"', false);

    loginAsEmail($this, 'rina@ulin.b4its.cloud', 'UlinVerifikator2026!');
    $this->get('/panel/panduan')
        ->assertStatus(200)
        ->assertSee('data-panduan-tab="posko"', false)
        ->assertSee('data-panduan-tab="posko_triase"', false)
        ->assertSee('data-panduan-tab="operasional_peta"', false)
        ->assertSee('data-panduan-tab="pemohon_pelacakan"', false)
        ->assertSee('data-panduan-tab="pemantauan_posko"', false)
        ->assertSee('data-panduan-tab="pemantauan_notif"', false)
        ->assertSee('data-panduan-tab="asisten"', false)
        ->assertDontSee('data-panduan-tab="pemohon"', false)
        ->assertDontSee('data-panduan-tab="admin"', false);

    loginAsEmail($this, 'satria@ulin.b4its.cloud', 'UlinKepala2026!');
    $this->get('/panel/panduan')
        ->assertStatus(200)
        ->assertSee('data-panduan-tab="pimpinan"', false)
        ->assertSee('data-panduan-tab="operasional_peta"', false)
        ->assertSee('data-panduan-tab="layanan_pimpinan"', false)
        ->assertSee('data-panduan-tab="pemantauan_laporan"', false)
        ->assertSee('data-panduan-tab="pemantauan_notif"', false)
        ->assertSee('data-panduan-tab="asisten"', false)
        ->assertDontSee('data-panduan-tab="petugas"', false);

    loginAsEmail($this, 'arif@ulin.b4its.cloud', 'UlinPetugas2026!');
    $this->get('/panel/panduan')
        ->assertStatus(200)
        ->assertSee('data-panduan-tab="petugas"', false)
        ->assertSee('data-panduan-tab="petugas_bukti_audit"', false)
        ->assertSee('data-panduan-tab="operasional_peta"', false)
        ->assertSee('data-panduan-tab="layanan_petugas"', false)
        ->assertSee('data-panduan-tab="pemantauan_audit"', false)
        ->assertSee('data-panduan-tab="pemantauan_notif"', false)
        ->assertSee('data-panduan-tab="asisten"', false)
        ->assertDontSee('data-panduan-tab="posko"', false);

    loginAsEmail($this, 'admin@ulin.b4its.cloud', 'UlinAdmin2026!');
    $this->get('/panel/panduan')
        ->assertStatus(200)
        ->assertSee('data-panduan-tab="admin"', false)
        ->assertSee('data-panduan-tab="admin_users"', false)
        ->assertSee('data-panduan-tab="pemantauan_admin"', false)
        ->assertSee('data-panduan-tab="operasional_admin"', false)
        ->assertSee('data-panduan-tab="layanan_admin"', false)
        ->assertSee('data-panduan-tab="asisten"', false)
        ->assertSee('Tolak Semua yang Perlu Pertimbangan')
        ->assertDontSee('data-panduan-tab="tamu"', false);
});

test('all data lists enforce 4-record pagination and unified ulin pagination component', function () {
    UlinPrdService::ensureSeeded(force: true);

    loginAsEmail($this, 'dina@ulin.b4its.cloud', 'UlinPemohon2026!');

    $this->get('/panel/pelacakan')
        ->assertOk()
        ->assertSee('data-ulin-list="pelacakan-grid" data-per-page="4"', false)
        ->assertDontSee('data-per-page="6"', false);

    $this->get('/panel/pelacakan/ULIN-2026-0001')
        ->assertOk()
        ->assertSee('data-ulin-list="detail-logs" data-per-page="4"', false)
        ->assertSee('data-ulin-list="detail-approvals" data-per-page="4"', false)
        ->assertSee('data-ulin-list="detail-evidences" data-per-page="4"', false)
        ->assertSee('data-ulin-list="detail-comms" data-per-page="4"', false)
        ->assertSee('data-ulin-list="drawer-evidences" data-per-page="4"', false)
        ->assertSee('data-ulin-list="drawer-timeline" data-per-page="4"', false);

    // Ensure Dina has >= 5 notifications so server-side Laravel paginator renders unified ULin template
    $dina = User::query()->where('email', 'dina@ulin.b4its.cloud')->firstOrFail();
    for ($i = 1; $i <= 5; $i++) {
        UlinNotification::query()->create([
            'user_id' => $dina->id,
            'role_key' => 'pemohon',
            'scope' => 'PERSONAL',
            'type' => 'STATUS_CHANGED',
            'priority' => 'MEDIUM',
            'title' => "Uji Paginasi Notifikasi #{$i}",
            'message' => "Pesan pengujian paginasi {$i}",
        ]);
    }

    $this->get('/panel/notifikasi/riwayat')
        ->assertOk()
        ->assertSee('ulin-pagination-bar', false)
        ->assertSee('Menampilkan', false)
        ->assertSee('Berikutnya', false);

    loginAsEmail($this, 'ratna@ulin.b4its.cloud', 'UlinPimpinan2026!');

    $this->get('/panel/dashboard')
        ->assertOk()
        ->assertSee('data-ulin-list="dashboard-unit-workload" data-per-page="4"', false)
        ->assertSee('data-ulin-list="dashboard-pq" data-per-page="4"', false);

    $this->get('/panel/persetujuan')
        ->assertOk()
        ->assertSee('data-ulin-list="persetujuan-queue" data-per-page="4"', false);
});
