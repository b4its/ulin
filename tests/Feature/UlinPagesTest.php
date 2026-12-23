<?php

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
        ->assertSee('assets/logo/no_bg/logo_no_bckg.png')
        ->assertSee('/panel/login');
});

test('login page renders with password eye toggle and demo fill button', function () {
    $response = $this->get('/panel/login');

    $response->assertStatus(200)
        ->assertSee('Selamat Datang Kembali')
        ->assertSee('data-password-toggle="password"', false)
        ->assertSee('data-eye-open', false)
        ->assertSee('data-eye-closed', false)
        ->assertSee('Isi akun demo');
});

test('login and logout flow redirects properly', function () {
    $this->post('/panel/login', [
        'email' => 'ratna@kampus.ac.id',
        'password' => 'ulin-demo-2026',
    ])->assertRedirect('/panel/dashboard');

    $this->post('/panel/logout')
        ->assertRedirect('/panel/login');
});

test('panel dashboard renders kpis, free osm leaflet map, light sidebar logo, sidebar toggle, and toast container', function () {
    $response = $this->get('/panel/dashboard');

    $response->assertStatus(200)
        ->assertSee('3 keputusan menunggu Anda')
        ->assertSee('126')
        ->assertSee('dashboard-leaflet-map')
        ->assertSee('tile.openstreetmap.org')
        ->assertSee('assets/logo/no_bg/logo_no_bckg.png')
        ->assertSee('desktop-sidebar-toggle')
        ->assertSee('ulin-toast-container')
        ->assertSee('data-theme-toggle', false)
        ->assertSee('Ruang aman berfilter udara')
        ->assertSee('Antrean prioritas');
});

test('peta respons page renders leaflet map and priority filter', function () {
    $this->get('/panel/peta-respons')
        ->assertStatus(200)
        ->assertSee('Peta Respons Kampus')
        ->assertSee('full-response-leaflet-map');

    $this->get('/panel/peta-respons?prioritas=Kritis')
        ->assertStatus(200)
        ->assertSee('Menampilkan 1 titik lokasi aktif');
});

test('pengajuan page renders form, review mode, and handles submission', function () {
    $this->get('/panel/pengajuan')
        ->assertStatus(200)
        ->assertSee('Permohonan darurat')
        ->assertSee('Isi data contoh');

    $this->get('/panel/pengajuan?mode=tinjau')
        ->assertStatus(200)
        ->assertSee('Tinjau pengajuan')
        ->assertSee('Kirim permohonan');

    $this->post('/panel/pengajuan', [
        'title' => 'Ruang aman berfilter udara',
        'unit' => 'Unit Sarana dan Prasarana',
        'location' => 'Gedung Rektorat',
        'priority' => 'Kritis · Tanggap darurat',
        'deadline' => '15 Desember 2026 · 13.30 WIB',
        'description' => 'Penambahan 2 ruang aman berfilter HEPA.',
    ])->assertRedirect('/panel/pelacakan?q=UL-0151');
});

test('persetujuan page renders all stages and decision actions', function () {
    $this->get('/panel/persetujuan?tahap=verifikasi')
        ->assertStatus(200)
        ->assertSee('Verifikasi pengajuan')
        ->assertSee('Daftar periksa verifikasi');

    $this->get('/panel/persetujuan?tahap=tingkat1')
        ->assertStatus(200)
        ->assertSee('Persetujuan tingkat 1')
        ->assertSee('Pertimbangan Kepala Unit');

    $this->get('/panel/persetujuan?tahap=keputusan')
        ->assertStatus(200)
        ->assertSee('Keputusan pimpinan');

    $this->get('/panel/persetujuan?tahap=keputusan&aksi=setujui')
        ->assertStatus(200)
        ->assertSee('Catatan persetujuan');

    $this->get('/panel/persetujuan?tahap=keputusan&aksi=revisi')
        ->assertStatus(200)
        ->assertSee('Catatan revisi');

    $this->get('/panel/persetujuan?tahap=keputusan&aksi=tolak')
        ->assertStatus(200)
        ->assertSee('Alasan penolakan');

    $this->post('/panel/persetujuan', [
        'code' => 'UL-0151',
        'decision' => 'setujui',
        'note' => 'Disetujui untuk segera dilaksanakan.',
    ])->assertRedirect('/panel/pelacakan/UL-0151');
});

test('tindak lanjut page renders all workflow states', function () {
    foreach ([
        'pelaksanaan' => 'Pelaksanaan di lapangan',
        'unggah' => 'Unggah bukti pemenuhan',
        'tinjau' => 'Tinjau bukti pemenuhan',
        'tersimpan' => 'Bukti tersimpan',
        'selesai' => 'Pemenuhan selesai',
        'menunggu' => 'Permohonan belum dapat diproses',
    ] as $tahap => $expectedText) {
        $this->get("/panel/tindak-lanjut?tahap={$tahap}")
            ->assertStatus(200)
            ->assertSee($expectedText);
    }
});

test('pelacakan and detail permohonan render search results and progress', function () {
    $this->get('/panel/pelacakan')
        ->assertStatus(200)
        ->assertSee('Pelacakan Permohonan')
        ->assertSee('Progres UL-0151');

    $this->get('/panel/pelacakan?q=UL-0151')
        ->assertStatus(200)
        ->assertSee('Hasil pelacakan')
        ->assertSee('Ruang aman berfilter udara');

    $this->get('/panel/pelacakan/UL-0151')
        ->assertStatus(200)
        ->assertSee('Detail permohonan')
        ->assertSee('Kebutuhan darurat');
});

test('audit trail renders logs and filtered view', function () {
    $this->get('/panel/audit-trail')
        ->assertStatus(200)
        ->assertSee('Audit Trail')
        ->assertSee('Dina Pratiwi');

    $this->get('/panel/audit-trail?filter=keputusan_bukti')
        ->assertStatus(200)
        ->assertSee('Audit Trail · UL-0151')
        ->assertSee('Ibu Ratna');
});

test('pengaturan page renders and switches active demo role', function () {
    $this->get('/panel/pengaturan')
        ->assertStatus(200)
        ->assertSee('Ganti peran demo aktif');

    $this->post('/panel/pengaturan/role', ['role' => 'petugas'])
        ->assertRedirect('/panel/pengaturan');
});

test('asisten ulin chat widget renders on all public and panel pages', function (string $uri) {
    $this->get($uri)
        ->assertStatus(200)
        ->assertSee('Asisten Ulin')
        ->assertSee('asisten-ulin-toggle')
        ->assertSee('asisten-ulin-panel');
})->with([
    '/',
    '/panel/login',
    '/panel/dashboard',
    '/panel/pengajuan',
    '/panel/persetujuan',
    '/panel/peta-respons',
    '/panel/tindak-lanjut',
    '/panel/pelacakan',
    '/panel/pelacakan/UL-0151',
    '/panel/audit-trail',
    '/panel/pengaturan',
]);
