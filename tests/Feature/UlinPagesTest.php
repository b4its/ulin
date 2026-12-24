<?php

use App\Models\Incident;
use App\Models\RoleNotification;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\User;
use App\Support\EdgeTtsService;
use App\Support\UlinPrdService;
use App\Support\UlinWorkflowStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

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
        ->assertSee('/panel/login');

    // When already logged in, Get Started switches to Panel and /panel/login redirects to dashboard
    $this->withSession(['ulin_authenticated' => true, 'ulin_role' => 'pemohon'])
        ->get('/')
        ->assertStatus(200)
        ->assertSee('Panel')
        ->assertSee('/panel/dashboard')
        ->assertDontSee('href="'.route('panel.login').'"', false);

    $this->withSession(['ulin_authenticated' => true, 'ulin_role' => 'pemohon'])
        ->get('/panel/login')
        ->assertRedirect('/panel/dashboard');
});

test('login page renders with password eye toggle and real role account cards', function () {
    $response = $this->get('/panel/login');

    $response->assertStatus(200)
        ->assertSee('Selamat Datang Kembali')
        ->assertSee('data-password-toggle="password"', false)
        ->assertSee('data-password-icon', false)
        ->assertDontSee('data-eye-closed', false)
        ->assertSee('Akun Riil Simulasi Alur Nyata')
        ->assertSee('dina@ulin.b4its.cloud')
        ->assertSee('ratna@ulin.b4its.cloud');
});

test('login validates real credentials and logout redirects properly', function () {
    $this->post('/panel/login', [
        'email' => 'ratna@ulin.b4its.cloud',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->post('/panel/login', [
        'email' => 'ratna@ulin.b4its.cloud',
        'password' => 'UlinPimpinan2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->post('/panel/logout')
        ->assertRedirect('/panel/login');
});

test('panel dashboard renders command center kpis, incident filter, csv export, and sidebar', function () {
    $response = $this->get('/panel/dashboard');

    $response->assertStatus(200)
        ->assertSee('Pusat Kendali Darurat')
        ->assertSee('Total Permohonan')
        ->assertSee('Permohonan Kritis Aktif')
        ->assertSee('Tingkat Kepatuhan Batas Waktu')
        ->assertSee('Ekspor Laporan CSV')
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
    $this->get('/panel/peta-respons')
        ->assertStatus(200)
        ->assertSee('Peta Respons Kampus')
        ->assertSee('ulin-response-map')
        ->assertSee('ulin-full-map-modal')
        ->assertSee('Legenda Peta');

    $this->get('/panel/peta-respons?prioritas=CRITICAL')
        ->assertStatus(200)
        ->assertSee('ULIN-2026-0001');
});

test('pengajuan page renders form, draft saving, and handles submission for pemohon', function () {
    $this->post('/panel/login', [
        'email' => 'dina@ulin.b4its.cloud',
        'password' => 'UlinPemohon2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->get('/panel/pengajuan')
        ->assertStatus(200)
        ->assertSee('Ajukan Layanan Darurat')
        ->assertSee('Event Insiden Aktif')
        ->assertSee('Kategori Layanan')
        ->assertSee('pengajuan-map')
        ->assertSee('pengajuan-lat')
        ->assertSee('pengajuan-lng');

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
    $this->get('/panel/persetujuan')
        ->assertStatus(200)
        ->assertSee('Triase & Persetujuan Berjenjang')
        ->assertSee('ULIN-2026-0001');

    $this->post('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-0001',
        'action' => 'APPROVE',
        'note' => 'Disetujui untuk segera dilaksanakan.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0001');
});

test('tindak lanjut page renders kanban board and interactive proof gate', function () {
    $this->withSession(['ulin_role' => 'petugas'])
        ->get('/panel/tindak-lanjut')
        ->assertStatus(200)
        ->assertSee('Papan Eksekusi Unit Pelaksana')
        ->assertSee('Panel Unggah Bukti Penyelesaian');
});

test('pelacakan and detail permohonan render search results and progress', function () {
    $this->get('/panel/pelacakan')
        ->assertStatus(200)
        ->assertSee('Pelacakan Permohonan')
        ->assertSee('ULIN-2026-0001');

    $this->get('/panel/pelacakan?q=ULIN-2026-0001')
        ->assertStatus(200)
        ->assertSee('Ruang aman berfilter udara');

    $this->get('/panel/pelacakan/ULIN-2026-0001')
        ->assertStatus(200)
        ->assertSee('Linimasa Riwayat')
        ->assertSee('timeline-skeleton')
        ->assertSee('timeline-stage-notice')
        ->assertSee('timeline-empty-stage')
        ->assertSee('Bukti Penyelesaian');
});

test('audit trail renders logs and filtered view', function () {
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
        ->assertSee('Ibu Ratna');
});

test('pengaturan page removes demo role switcher, provides live preview, and saves global design settings', function () {
    $this->get('/panel/pengaturan')
        ->assertStatus(200)
        ->assertSee('Pengaturan Halaman Global')
        ->assertSee('Pratinjau Real-Time')
        ->assertSee('Simpan Desain')
        ->assertSee('border-emerald-600')
        ->assertSee('accent-wheel-modal')
        ->assertSee('accent-prev-btn')
        ->assertSee('tts_voice_profile')
        ->assertSee('tts_voice_speaker')
        ->assertSee('data-searchable-select')
        ->assertSee('en-US-EmmaMultilingualNeural')
        ->assertSee('ms-MY-YasminNeural')
        ->assertSee('tts_rate')
        ->assertSee('tts-preview-play-btn')
        ->assertDontSee('Simpan Desain Global')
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
    ])->assertRedirect('/panel/pengaturan');

    // Global design + TTS voice changes are visible on public home "/" for all visitors
    $this->get('/')
        ->assertStatus(200)
        ->assertSee('font-size: 110%', false)
        ->assertSee('#2563EB', false)
        ->assertSee('ULIN_TTS_CONFIG')
        ->assertSee('tegas_resmi')
        ->assertSee('bima_komandan_id');

    // Edge TTS voice resolution & validation
    expect(EdgeTtsService::resolveVoiceAndProsody(['lang' => 'id-ID', 'gender' => 'female', 'pitch' => 1.2, 'rate' => 1.0])['voice'])
        ->toBe('id-ID-GadisNeural');
    expect(EdgeTtsService::resolveVoiceAndProsody(['lang' => 'id-ID', 'gender' => 'male', 'pitch' => 0.7, 'rate' => 1.0])['voice'])
        ->toBe('id-ID-ArdiNeural');
    expect(EdgeTtsService::resolveVoiceAndProsody(['neural' => 'en-US-EmmaMultilingualNeural', 'lang' => 'en-US', 'gender' => 'female', 'pitch' => 1.0, 'rate' => 1.0])['voice'])
        ->toBe('en-US-EmmaMultilingualNeural');
    $this->getJson('/panel/api/tts')->assertStatus(422);
});

test('peralatan ulin unified launcher with asisten ulin and accessibility renders on all pages', function (string $uri, string $role) {
    $this->withSession(['ulin_role' => $role])
        ->get($uri)
        ->assertStatus(200)
        ->assertSee('Peralatan Ulin')
        ->assertSee('peralatan-ulin-toggle')
        ->assertSee('peralatan-ulin-menu')
        ->assertSee('Asisten Ulin')
        ->assertSee('asisten-ulin-panel')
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
        ->assertSee('data-a11y-toggle="tts_enabled"', false)
        ->assertSee('1. Penglihatan (Visual)')
        ->assertSee('2. Pendengaran (Audio)')
        ->assertSee('4. Kognitif');
})->with([
    ['/', 'pimpinan'],
    ['/panel/login', 'pimpinan'],
    ['/panel/dashboard', 'pimpinan'],
    ['/panel/pengajuan', 'pemohon'],
    ['/panel/persetujuan', 'pimpinan'],
    ['/panel/peta-respons', 'pimpinan'],
    ['/panel/tindak-lanjut', 'petugas'],
    ['/panel/pelacakan', 'pimpinan'],
    ['/panel/pelacakan/UL-0151', 'pimpinan'],
    ['/panel/audit-trail', 'pimpinan'],
    ['/panel/pengaturan', 'super_admin'],
]);

test('role-based sidebar and access boundaries restrict unauthorized modules', function () {
    // Pemohon: sees Pengajuan, does NOT see Persetujuan or Tindak Lanjut, blocked from Persetujuan
    $this->post('/panel/login', [
        'email' => 'dina@ulin.b4its.cloud',
        'password' => 'UlinPemohon2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->get('/panel/dashboard')
        ->assertStatus(200)
        ->assertSee('Pusat Kendali Darurat')
        ->assertDontSee('href="'.route('panel.persetujuan').'"', false)
        ->assertDontSee('href="'.route('panel.tindak-lanjut').'"', false)
        ->assertDontSee('href="'.route('panel.pengaturan').'"', false);

    $this->get('/panel/persetujuan')->assertRedirect('/panel/dashboard');
    $this->get('/panel/pengaturan')->assertRedirect('/panel/dashboard');
    $this->post('/panel/pengaturan', [])->assertStatus(403);
    $this->post('/panel/persetujuan', ['ticket_code' => 'ULIN-2026-0001', 'action' => 'APPROVE'])->assertStatus(403);

    // Petugas (operational unit): sees Tindak Lanjut AND Pengajuan (can submit requests), does NOT see Persetujuan
    $this->post('/panel/login', [
        'email' => 'arif@ulin.b4its.cloud',
        'password' => 'UlinPetugas2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->get('/panel/dashboard')
        ->assertStatus(200)
        ->assertSee('Pusat Kendali Darurat')
        ->assertSee('href="'.route('panel.pengajuan').'"', false)
        ->assertDontSee('href="'.route('panel.persetujuan').'"', false);

    $this->get('/panel/persetujuan')->assertRedirect('/panel/dashboard');
    $this->post('/panel/persetujuan', ['ticket_code' => 'ULIN-2026-0001', 'action' => 'APPROVE'])->assertStatus(403);
});

test('end-to-end real accounts workflow transitions request from pemohon to closed with proof guardrail', function () {
    // 1. Pemohon logs in and creates emergency request
    $this->post('/panel/login', [
        'email' => 'dina@ulin.b4its.cloud',
        'password' => 'UlinPemohon2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->post('/panel/pengajuan', [
        'title' => 'Dispensasi Mahasiswa Kabut Asap',
        'location' => 'Fakultas MIPA',
        'urgency_level' => 'CRITICAL',
        'description' => 'Dispensasi kuliah luring dan distribusi 150 masker N95.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    // 2. Kepala Unit approves level 1
    $this->post('/panel/login', [
        'email' => 'satria@ulin.b4its.cloud',
        'password' => 'UlinKepala2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->post('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-0004',
        'action' => 'APPROVE',
        'note' => 'Stok masker tersedia.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    // 3. Pimpinan approves final decision (L2)
    $this->post('/panel/login', [
        'email' => 'ratna@ulin.b4its.cloud',
        'password' => 'UlinPimpinan2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->post('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-0004',
        'action' => 'APPROVE',
        'note' => 'Disetujui untuk segera dilaksanakan.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    // 4. Petugas Lapangan starts execution & uploads real proof file
    $this->post('/panel/login', [
        'email' => 'arif@ulin.b4its.cloud',
        'password' => 'UlinPetugas2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->post('/panel/tindak-lanjut/start', [
        'ticket_code' => 'ULIN-2026-0004',
        'note' => 'Menuju Fakultas MIPA.',
    ])->assertRedirect('/panel/tindak-lanjut?kode=ULIN-2026-0004');

    $proof = UploadedFile::fake()->image('bukti-masker.jpg');
    $this->post('/panel/tindak-lanjut/complete', [
        'ticket_code' => 'ULIN-2026-0004',
        'proof_file' => $proof,
        'notes' => '150 masker N95 telah diterima Dekanat FMIPA.',
    ])->assertRedirect('/panel/tindak-lanjut?kode=ULIN-2026-0004');

    // 5. Pemohon confirms closure
    $this->post('/panel/login', [
        'email' => 'dina@ulin.b4its.cloud',
        'password' => 'UlinPemohon2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->post('/panel/pelacakan/ULIN-2026-0004/confirm', [
        'action' => 'CONFIRM_CLOSE',
        'note' => 'Terima kasih, bantuan sudah diterima.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    $this->get('/panel/pelacakan/ULIN-2026-0004')
        ->assertStatus(200)
        ->assertSee('Selesai')
        ->assertSee('Dispensasi Mahasiswa Kabut Asap');

    $this->get('/panel/audit-trail?q=ULIN-2026-0004')
        ->assertStatus(200)
        ->assertSee('Dikonfirmasi Selesai')
        ->assertSee('Arif Wibowo');
});

test('role-specific notifications render informational alerts per role', function () {
    $this->withSession(['ulin_role' => 'pemohon'])
        ->get('/panel/dashboard')
        ->assertStatus(200)
        ->assertSee('Notifikasi Pemohon')
        ->assertSee('UL-0151 diteruskan ke Pimpinan');

    $this->withSession(['ulin_role' => 'petugas'])
        ->get('/panel/dashboard')
        ->assertStatus(200)
        ->assertSee('Notifikasi Petugas Lapangan')
        ->assertSee('UL-0150 siap dilaksanakan');
});

test('pimpinan can manage role access permissions and non-pimpinan cannot access it', function () {
    // Pemohon cannot access Manajemen Akses
    $this->withSession(['ulin_role' => 'pemohon'])
        ->get('/panel/manajemen-akses')
        ->assertRedirect('/panel/dashboard');

    $this->withSession(['ulin_role' => 'pemohon'])
        ->post('/panel/manajemen-akses', [])
        ->assertStatus(403);

    // Pimpinan is focused on Tahap 2 approvals and cannot access Admin Manajemen Akses
    $this->withSession(['ulin_role' => 'pimpinan'])
        ->get('/panel/manajemen-akses')
        ->assertRedirect('/panel/dashboard');

    // Admin Sistem can view and update Manajemen Akses (role-only matrix, no personal names)
    $this->withSession(['ulin_role' => 'super_admin'])
        ->get('/panel/manajemen-akses')
        ->assertStatus(200)
        ->assertSee('Matriks Hak Akses Role')
        ->assertDontSee('Dina Pratiwi');

    $this->withSession(['ulin_role' => 'super_admin'])
        ->post('/panel/manajemen-akses', [
            'permissions' => [
                'pemohon' => ['pengajuan', 'pelacakan'],
                'verifikator' => ['persetujuan', 'pelacakan', 'notifikasi'],
                'kepala_unit' => ['persetujuan', 'pelacakan'],
                'petugas' => ['tindak_lanjut', 'pelacakan'],
            ],
        ])
        ->assertRedirect('/panel/manajemen-akses');
});

test('pimpinan can manage users and broadcast filtered notifications to selected roles', function () {
    // Pemohon cannot access Manajemen User or Buat Notifikasi by default
    $this->withSession(['ulin_role' => 'pemohon'])
        ->get('/panel/users')
        ->assertRedirect('/panel/dashboard');

    $this->withSession(['ulin_role' => 'pemohon'])
        ->get('/panel/notifikasi')
        ->assertRedirect('/panel/dashboard');

    // Admin adds a new user (and does NOT see themselves in Manajemen User list)
    $this->withSession(['ulin_role' => 'super_admin'])
        ->get('/panel/users')
        ->assertStatus(200)
        ->assertSee('Daftar User Sistem')
        ->assertSee('user-search-input')
        ->assertDontSee('admin@ulin.b4its.cloud');

    // Search user by name
    $this->withSession(['ulin_role' => 'super_admin'])
        ->get('/panel/users?q=Dina')
        ->assertStatus(200)
        ->assertSee('Dina Pratiwi')
        ->assertDontSee('Rina Mahendra');

    // Sidebar profile dropdown shows Edit Profil, Logout, and Kembali
    $this->withSession(['ulin_role' => 'pimpinan'])
        ->get('/panel/dashboard')
        ->assertSee('Edit Profil')
        ->assertSee('Logout')
        ->assertSee('Kembali');

    // Any logged-in user can edit their own profile
    $this->withSession(['ulin_role' => 'pemohon'])
        ->get('/panel/profil')
        ->assertStatus(200)
        ->assertSee('Edit Profil');

    $this->withSession(['ulin_role' => 'pemohon'])
        ->post('/panel/profil', [
            'name' => 'Dina Pratiwi Updated',
            'email' => 'dina@ulin.b4its.cloud',
            'unit' => 'Unit Sarana Kampus',
        ])
        ->assertRedirect('/panel/profil');

    $this->withSession(['ulin_role' => 'super_admin'])
        ->post('/panel/users', [
            'name' => 'Budi Santoso',
            'email' => 'budi@ulin.b4its.cloud',
            'unit' => 'Unit Kesehatan Kampus',
            'role_key' => 'petugas',
            'password' => 'BudiPetugas2026!',
        ])
        ->assertRedirect('/panel/users');

    // New user can log in with real credentials
    $this->post('/panel/login', [
        'email' => 'budi@ulin.b4its.cloud',
        'password' => 'BudiPetugas2026!',
    ])->assertRedirect('/panel/dashboard');

    // Admin edits user's name, email, and password, then deletes the user
    $budi = User::query()->where('email', 'budi@ulin.b4its.cloud')->firstOrFail();

    $this->withSession(['ulin_role' => 'super_admin', 'ulin_user_id' => null])
        ->put("/panel/users/{$budi->id}", [
            'name' => 'Budi Edited',
            'email' => 'budi.edited@ulin.b4its.cloud',
            'unit' => 'Unit Kesehatan Kampus',
            'role_key' => 'verifikator',
            'password' => 'BudiBaru2026!',
        ])
        ->assertRedirect('/panel/users');

    $this->post('/panel/login', [
        'email' => 'budi.edited@ulin.b4its.cloud',
        'password' => 'BudiBaru2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->withSession(['ulin_role' => 'super_admin', 'ulin_user_id' => null])
        ->delete("/panel/users/{$budi->id}")
        ->assertRedirect('/panel/users');

    expect(User::query()->find($budi->id))->toBeNull();

    // Admin broadcasts a role-filtered notification
    $this->post('/panel/login', [
        'email' => 'admin@ulin.b4its.cloud',
        'password' => 'UlinAdmin2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->post('/panel/notifikasi', [
        'title' => 'Siaga Kabut Asap Level Tinggi',
        'detail' => 'Gunakan masker N95 di area terbuka.',
        'target_roles' => ['pemohon', 'petugas'],
    ])
        ->assertRedirect('/panel/notifikasi');

    // Pemohon & Petugas receive it; Verifikator does not
    $this->withSession(['ulin_role' => 'pemohon', 'ulin_user_id' => null])
        ->get('/panel/dashboard')
        ->assertSee('Siaga Kabut Asap Level Tinggi');

    $this->withSession(['ulin_role' => 'verifikator', 'ulin_user_id' => null])
        ->get('/panel/dashboard')
        ->assertDontSee('Siaga Kabut Asap Level Tinggi');
});

test('notifications cap at 5 records, format relative time, and exclude items older than 2 weeks', function () {
    UlinWorkflowStore::ensureSeeded();
    RoleNotification::query()->where('role_key', 'pemohon')->delete();

    $now = now();
    $rows = [
        ['title' => 'Notif 1', 'detail' => 'Baru', 'created_at' => $now->copy()->subSeconds(5)],
        ['title' => 'Notif 2', 'detail' => 'Menit', 'created_at' => $now->copy()->subMinutes(2)],
        ['title' => 'Notif 3', 'detail' => 'Jam', 'created_at' => $now->copy()->subHour()],
        ['title' => 'Notif 4', 'detail' => 'Hari', 'created_at' => $now->copy()->subDays(3)],
        ['title' => 'Notif 5', 'detail' => 'Lima', 'created_at' => $now->copy()->subDays(5)],
        ['title' => 'Notif 6 Terpotong', 'detail' => 'Enam', 'created_at' => $now->copy()->subDays(6)],
        ['title' => 'Notif Kadaluarsa', 'detail' => 'Lewat 2 minggu', 'created_at' => $now->copy()->subDays(15)],
    ];

    foreach ($rows as $row) {
        $n = new RoleNotification([
            'role_key' => 'pemohon',
            'title' => $row['title'],
            'detail' => $row['detail'],
        ]);
        $n->created_at = $row['created_at'];
        $n->updated_at = $row['created_at'];
        $n->save();
    }

    $this->withSession(['ulin_role' => 'pemohon'])
        ->get('/panel/dashboard')
        ->assertStatus(200)
        ->assertSee('5 detik yang lalu')
        ->assertSee('2 menit yang lalu')
        ->assertSee('1 jam yang lalu')
        ->assertSee('3 hari yang lalu')
        ->assertSee('Notif 5')
        ->assertDontSee('Notif 6 Terpotong')
        ->assertDontSee('Notif Kadaluarsa');

    $this->withSession(['ulin_role' => 'pemohon'])
        ->getJson('/panel/api/notifications')
        ->assertStatus(200)
        ->assertJsonCount(5, 'notifications')
        ->assertJsonFragment(['title' => 'Notif 1']);
});

test('prd acceptance criteria: strict proof guardrail rejects RESOLVED without proof file (HTTP 422)', function () {
    UlinPrdService::ensureSeeded();

    $this->post('/panel/login', [
        'email' => 'arif@ulin.b4its.cloud',
        'password' => 'UlinPetugas2026!',
    ])->assertRedirect('/panel/dashboard');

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

    $this->post('/panel/login', [
        'email' => $otherRequester->email,
        'password' => 'Secret123!',
    ])->assertRedirect('/panel/dashboard');

    $this->get('/panel/pelacakan/ULIN-2026-0001')->assertStatus(403);
});

test('prd acceptance criteria: approver L1 cannot approve L2 ticket (HTTP 403)', function () {
    UlinPrdService::ensureSeeded();

    $this->post('/panel/login', [
        'email' => 'satria@ulin.b4its.cloud',
        'password' => 'UlinKepala2026!',
    ])->assertRedirect('/panel/dashboard');

    // ULIN-2026-0001 is at PENDING_APPROVAL_L2
    $this->post('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-0001',
        'action' => 'APPROVE',
        'note' => 'Mencoba bypass L2.',
    ])->assertStatus(403);
});

test('prd acceptance criteria: reject, revision, and reopen require non-empty reason note', function () {
    UlinPrdService::ensureSeeded();

    $this->post('/panel/login', [
        'email' => 'ratna@ulin.b4its.cloud',
        'password' => 'UlinPimpinan2026!',
    ])->assertRedirect('/panel/dashboard');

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
        'status' => 'PENDING_APPROVAL_L1',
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
        'status' => 'PENDING_APPROVAL_L1',
        'sla_due_at' => now()->addHours(6),
    ]);

    $sorted = UlinPrdService::sortPriorityQueue(collect([$low, $critical]));
    expect($sorted->first()->ticket_code)->toBe('ULIN-2026-9002');
});

test('prd dispatcher can create incident with broadcast and master data can be managed by pimpinan', function () {
    UlinPrdService::ensureSeeded();

    $this->post('/panel/login', [
        'email' => 'rina@ulin.b4its.cloud',
        'password' => 'UlinVerifikator2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->get('/panel/insiden')->assertStatus(200)->assertSee('Manajemen Event Insiden');

    $this->post('/panel/insiden', [
        'title' => 'Banjir Bandang Kampus Selatan',
        'type' => 'Banjir',
        'severity_level' => 'CRITICAL',
        'status' => 'ACTIVE',
        'description' => 'Evakuasi ruang bawah tanah.',
        'broadcast' => '1',
    ])->assertRedirect('/panel/insiden');

    $this->assertDatabaseHas('incidents', ['title' => 'Banjir Bandang Kampus Selatan', 'status' => 'ACTIVE']);

    // Pimpinan is focused on Tahap 2 and redirected away from Admin Users
    $this->post('/panel/login', [
        'email' => 'ratna@ulin.b4its.cloud',
        'password' => 'UlinPimpinan2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->get('/panel/users')->assertRedirect('/panel/dashboard');

    // Admin Sistem can access Manajemen User & Master Data route is removed
    $this->post('/panel/login', [
        'email' => 'admin@ulin.b4its.cloud',
        'password' => 'UlinAdmin2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->get('/panel/users')->assertStatus(200);
    $this->get('/panel/master-data')->assertStatus(404);
});

test('prd dynamic approval matrix: dispensasi LOW skips L2 and goes straight to QUEUED after L1', function () {
    UlinPrdService::ensureSeeded();

    $dispensasi = ServiceCategory::query()->where('name', 'like', '%Dispensasi%')->first();
    $incident = Incident::query()->where('status', 'ACTIVE')->first();

    $this->post('/panel/login', [
        'email' => 'dina@ulin.b4its.cloud',
        'password' => 'UlinPemohon2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->post('/panel/pengajuan', [
        'incident_id' => $incident->id,
        'service_category_id' => $dispensasi->id,
        'urgency_level' => 'LOW',
        'title' => 'Dispensasi Ringan',
        'location' => 'Prodi Informatika',
        'description' => 'Izin keterlambatan presensi 1 hari.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    $this->post('/panel/login', [
        'email' => 'satria@ulin.b4its.cloud',
        'password' => 'UlinKepala2026!',
    ])->assertRedirect('/panel/dashboard');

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

    $this->post('/panel/login', [
        'email' => 'dina@ulin.b4its.cloud',
        'password' => 'UlinPemohon2026!',
    ])->assertRedirect('/panel/dashboard');

    // Empty note fails validation
    $this->postJson('/panel/pelacakan/ULIN-2026-0002/confirm', [
        'action' => 'REQUEST_REOPEN',
        'note' => '',
    ])->assertStatus(422)->assertJsonValidationErrors(['note']);

    // Valid reason reopens and returns to IN_PROGRESS
    $this->post('/panel/pelacakan/ULIN-2026-0002/confirm', [
        'action' => 'REQUEST_REOPEN',
        'note' => 'Jumlah masker baru 150 pcs, kurang 150 pcs.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0002');

    $this->assertDatabaseHas('tickets', ['ticket_code' => 'ULIN-2026-0002', 'status' => 'IN_PROGRESS']);
    $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id, 'action' => 'REOPEN', 'to_status' => 'IN_PROGRESS']);

    // Simulate VERIFICATION > 48h ago -> auto-close
    $ticket->refresh();
    $ticket->update([
        'status' => 'VERIFICATION',
        'resolved_at' => now()->subHours(49),
    ]);

    $closedCount = UlinPrdService::autoCloseStaleResolved();
    expect($closedCount)->toBe(1);
    $this->assertDatabaseHas('tickets', ['ticket_code' => 'ULIN-2026-0002', 'status' => 'CLOSED']);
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
    $ticket->created_at = now()->subMinutes(90); // > 50% of 2h response SLA
    $ticket->save();

    $meta = UlinPrdService::slaMeta($ticket->fresh());
    expect($meta['escalated'])->toBeTrue();
    $this->assertDatabaseHas('tickets', ['ticket_code' => 'ULIN-2026-9901', 'is_escalated' => 1]);
    $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id, 'action' => 'AUTO_ESCALATED']);

    $this->post('/panel/login', [
        'email' => 'ratna@ulin.b4its.cloud',
        'password' => 'UlinPimpinan2026!',
    ])->assertRedirect('/panel/dashboard');

    // Empty note must fail validation (HTTP 422)
    $this->postJson('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-9901',
        'action' => 'ESCALATION_OVERRIDE',
        'note' => '',
    ])->assertStatus(422)->assertJsonValidationErrors(['note']);

    // Valid note overrides directly to QUEUED
    $this->postJson('/panel/persetujuan', [
        'ticket_code' => 'ULIN-2026-9901',
        'action' => 'ESCALATION_OVERRIDE',
        'note' => 'Override L2 karena kondisi darurat.',
    ])->assertStatus(200)->assertJsonFragment(['status' => 'QUEUED']);

    $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id, 'action' => 'ESCALATION_OVERRIDE']);
});

test('prd in-place revision keeps approval_step and drawer api enforces requester 403 isolation', function () {
    UlinPrdService::ensureSeeded();

    // ULIN-2026-0001 is at IN_APPROVAL step L2
    $this->post('/panel/login', [
        'email' => 'ratna@ulin.b4its.cloud',
        'password' => 'UlinPimpinan2026!',
    ])->assertRedirect('/panel/dashboard');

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

    // Requester can inspect own ticket via Drawer API
    $this->post('/panel/login', [
        'email' => 'dina@ulin.b4its.cloud',
        'password' => 'UlinPemohon2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->getJson('/panel/api/tickets/ULIN-2026-0001')
        ->assertStatus(200)
        ->assertJsonPath('ticket.needs_revision', true);

    // Another requester gets HTTP 403 on Drawer API
    $other = User::query()->create([
        'name' => 'Pemohon Lain API',
        'email' => 'lain-api@ulin.b4its.cloud',
        'password' => 'Secret123!',
        'role_key' => 'pemohon',
        'unit' => 'Umum',
        'initials' => 'PL',
    ]);
    $this->post('/panel/login', ['email' => $other->email, 'password' => 'Secret123!']);
    $this->getJson('/panel/api/tickets/ULIN-2026-0001')->assertStatus(403);
});

test('prd document upload allows only pdf or image and supports universal document preview', function () {
    UlinPrdService::ensureSeeded();

    // 1. Pemohon cannot upload non-image/non-pdf attachment (.txt) -> HTTP 422
    $this->post('/panel/login', [
        'email' => 'dina@ulin.b4its.cloud',
        'password' => 'UlinPemohon2026!',
    ])->assertRedirect('/panel/dashboard');

    $badFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');
    $this->postJson('/panel/pengajuan', [
        'title' => 'Tes Upload Invalid',
        'location' => 'Gedung A',
        'urgency_level' => 'HIGH',
        'description' => 'Mencoba upload txt.',
        'supporting_attachment' => $badFile,
    ])->assertStatus(422)->assertJsonValidationErrors(['supporting_attachment']);

    // 2. Pemohon can upload PDF attachment -> stored and previewable
    $pdfFile = UploadedFile::fake()->create('kondisi-asap.pdf', 50, 'application/pdf');
    $this->post('/panel/pengajuan', [
        'title' => 'Tes Upload PDF Valid',
        'location' => 'Gedung A',
        'urgency_level' => 'HIGH',
        'description' => 'Upload PDF valid.',
        'supporting_attachment' => $pdfFile,
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    $this->get('/panel/pelacakan/ULIN-2026-0004')
        ->assertStatus(200)
        ->assertSee('Pratinjau Dokumen')
        ->assertSee('ulin-doc-preview-modal');

    // 3. Executor cannot upload non-image/non-pdf proof (.txt) -> HTTP 422
    $this->post('/panel/login', [
        'email' => 'arif@ulin.b4its.cloud',
        'password' => 'UlinPetugas2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->postJson('/panel/tindak-lanjut/complete', [
        'ticket_code' => 'ULIN-2026-0002',
        'proof_file' => $badFile,
        'notes' => 'Mencoba upload txt.',
    ])->assertStatus(422)->assertJsonValidationErrors(['proof_file']);
});

test('pimpinan-only crud enforces 403 for non-pimpinan and allows search with pagination > 4', function () {
    UlinPrdService::ensureSeeded();

    // Non-pimpinan (Verifikator/Dispatcher) gets 403 on Pimpinan-only CRUD
    $this->post('/panel/login', [
        'email' => 'rina@ulin.b4its.cloud',
        'password' => 'UlinVerifikator2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->put('/panel/pelacakan/ULIN-2026-0001', [
        'title' => 'Coba Edit Non-Pimpinan',
        'location' => 'Lokasi',
        'urgency_level' => 'HIGH',
    ])->assertStatus(403);

    $this->delete('/panel/pelacakan/ULIN-2026-0001')->assertStatus(403);

    // Pimpinan (focused on Tahap 2) also gets 403 on Admin-only CRUD
    $this->post('/panel/login', [
        'email' => 'ratna@ulin.b4its.cloud',
        'password' => 'UlinPimpinan2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->put('/panel/pelacakan/ULIN-2026-0001', [
        'title' => 'Coba Edit Pimpinan',
        'location' => 'Lokasi',
        'urgency_level' => 'HIGH',
    ])->assertStatus(403);

    // Admin Sistem can update ticket via Pelacakan CRUD
    $this->post('/panel/login', [
        'email' => 'admin@ulin.b4its.cloud',
        'password' => 'UlinAdmin2026!',
    ])->assertRedirect('/panel/dashboard');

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
    $this->get('/panel/insiden')->assertStatus(200)->assertSee('data-ulin-search="insiden-list"', false)->assertSee('data-per-page="4"', false);
});

test('requester can propose new incident which dispatcher activates during triage', function () {
    UlinPrdService::ensureSeeded();

    // 1. Pemohon reports a new incident with service request
    $this->post('/panel/login', [
        'email' => 'dina@ulin.b4its.cloud',
        'password' => 'UlinPemohon2026!',
    ])->assertRedirect('/panel/dashboard');

    $this->post('/panel/pengajuan', [
        'incident_mode' => 'new',
        'new_incident_title' => 'Banjir Gedung Olahraga',
        'new_incident_type' => 'Banjir',
        'urgency_level' => 'HIGH',
        'title' => 'Penyediaan perahu karet dan posko kering',
        'location' => 'Gedung Olahraga Kampus',
        'description' => 'Air setinggi 60cm menggenangi akses utama.',
    ])->assertRedirect('/panel/pelacakan/ULIN-2026-0004');

    $this->assertDatabaseHas('incidents', [
        'title' => 'Banjir Gedung Olahraga',
        'status' => 'MONITORING',
    ]);
    $this->assertDatabaseHas('tickets', [
        'ticket_code' => 'ULIN-2026-0004',
        'status' => 'OPEN',
    ]);

    // 2. Operator Posko validates & activates the incident during triage
    $this->post('/panel/login', [
        'email' => 'rina@ulin.b4its.cloud',
        'password' => 'UlinVerifikator2026!',
    ])->assertRedirect('/panel/dashboard');

    $ticket = Ticket::query()->where('ticket_code', 'ULIN-2026-0004')->firstOrFail();

    $this->post('/panel/persetujuan/triage', [
        'ticket_code' => 'ULIN-2026-0004',
        'triage_action' => 'APPROVE_TRIAGE',
        'urgency_level' => 'CRITICAL',
        'assigned_unit_id' => $ticket->assigned_unit_id,
        'note' => 'Insiden banjir diverifikasi dan ditetapkan aktif.',
    ])->assertRedirect('/panel/persetujuan?kode=ULIN-2026-0004');

    $this->assertDatabaseHas('incidents', [
        'title' => 'Banjir Gedung Olahraga',
        'status' => 'ACTIVE',
    ]);
    $this->assertDatabaseHas('tickets', [
        'ticket_code' => 'ULIN-2026-0004',
        'status' => 'IN_APPROVAL',
        'urgency_level' => 'CRITICAL',
    ]);
});
