<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CatatanEvaluasiJadwal;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Jurusan;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class JurusanMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected User $userJtei;

    protected User $userProdiTi;

    protected User $userProdiTe;

    protected Jurusan $jtei;

    protected Jurusan $jtim;

    protected Prodi $prodiTi;

    protected Prodi $prodiTe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->jtei = Jurusan::where('id', 1)->first() ?? Jurusan::firstOrCreate(
            ['kode' => 'TEI'],
            ['nama' => 'Teknik Elektro dan Teknik Informatika', 'fakultas_id' => 1]
        );

        $this->jtim = Jurusan::where('id', 2)->first() ?? Jurusan::firstOrCreate(
            ['kode' => 'TIM'],
            ['nama' => 'Teknik Industri Maritim', 'fakultas_id' => 1]
        );

        $this->prodiTi = Prodi::where('id', 1)->first() ?? Prodi::firstOrCreate(
            ['kode' => 'TI'],
            ['nama' => 'S1 Teknik Informatika', 'jurusan_id' => $this->jtei->id, 'fakultas_id' => 1]
        );

        $this->prodiTe = Prodi::where('id', 2)->first() ?? Prodi::firstOrCreate(
            ['kode' => 'TE'],
            ['nama' => 'S1 Teknik Elektro', 'jurusan_id' => $this->jtei->id, 'fakultas_id' => 1]
        );

        $this->userJtei = User::where('email', 'rizal@fttk.ac.id')->first()
            ?? User::where('role', UserRole::JURUSAN)->first()
            ?? User::create([
                'nama' => 'Rizal Ferdi',
                'email' => 'rizal@fttk.ac.id',
                'password' => bcrypt('password123'),
                'role' => UserRole::JURUSAN,
                'jabatan' => 'Ketua Jurusan',
                'fakultas_id' => 1,
                'jurusan_id' => $this->jtei->id,
                'prodi_id' => null,
                'status' => 'ACTIVE',
            ]);

        $this->userProdiTi = User::where('email', 'adminP@apjad.com')->first()
            ?? User::create([
                'nama' => 'Admin Prodi TI',
                'email' => 'adminP@apjad.com',
                'password' => bcrypt('password123'),
                'role' => UserRole::PRODI,
                'jabatan' => 'Ketua Program Studi',
                'fakultas_id' => 1,
                'jurusan_id' => $this->jtei->id,
                'prodi_id' => $this->prodiTi->id,
                'status' => 'ACTIVE',
            ]);

        $this->userProdiTe = User::where('email', 'holland@fttk.ac.id')->first()
            ?? User::create([
                'nama' => 'Holland Budi',
                'email' => 'holland@fttk.ac.id',
                'password' => bcrypt('password123'),
                'role' => UserRole::PRODI,
                'jabatan' => 'Ketua Program Studi',
                'fakultas_id' => 1,
                'jurusan_id' => $this->jtei->id,
                'prodi_id' => $this->prodiTe->id,
                'status' => 'ACTIVE',
            ]);
    }

    public function test_admin_jurusan_jtei_can_access_dashboard_and_views_jtei_prodis(): void
    {
        $response = $this->actingAs($this->userJtei)->get(route('jurusan.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Teknik Elektro dan Teknik Informatika');
        $response->assertSee($this->prodiTi->nama);
        $response->assertSee($this->prodiTe->nama);
        $response->assertDontSee($this->jtim->nama);
    }

    public function test_admin_jurusan_jtim_shows_empty_state_safely_without_errors(): void
    {
        $jurusanKosong = Jurusan::create([
            'nama' => 'Jurusan Tanpa Prodi',
            'kode' => 'JTP',
            'fakultas_id' => 1,
            'status' => 'ACTIVE',
        ]);

        $userKosong = User::create([
            'nama' => 'Kajur Kosong',
            'email' => 'kajur_kosong@fttk.ac.id',
            'password' => bcrypt('password123'),
            'role' => UserRole::JURUSAN,
            'jabatan' => 'Ketua Jurusan',
            'fakultas_id' => 1,
            'jurusan_id' => $jurusanKosong->id,
            'prodi_id' => null,
            'status' => 'ACTIVE',
        ]);

        $response = $this->actingAs($userKosong)->get(route('jurusan.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Belum Ada Program Studi Terdaftar');
    }

    public function test_admin_jurusan_can_view_jadwal_monitoring_with_filters(): void
    {
        $response = $this->actingAs($this->userJtei)->get(route('jurusan.jadwal', [
            'prodi_id' => $this->prodiTi->id,
            'hari' => 'Senin',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Monitoring Jadwal Kuliah Jurusan');
    }

    public function test_admin_jurusan_can_create_evaluation_note_for_child_prodi(): void
    {
        $payload = [
            'prodi_id' => $this->prodiTi->id,
            'kategori' => CatatanEvaluasiJadwal::KATEGORI_BENTROK_DOSEN,
            'judul' => 'Dugaan Bentrok Jadwal Dosen Informatika',
            'catatan_rekomendasi' => 'Mohon periksa kembali jadwal mata kuliah Pemrograman Web.',
        ];

        $response = $this->actingAs($this->userJtei)->post(route('jurusan.evaluasi.store'), $payload);

        $response->assertSessionHas('flash_success');
        $this->assertDatabaseHas('catatan_evaluasi_jadwals', [
            'jurusan_id' => $this->jtei->id,
            'prodi_id' => $this->prodiTi->id,
            'judul' => 'Dugaan Bentrok Jadwal Dosen Informatika',
            'status' => CatatanEvaluasiJadwal::STATUS_MENUNGGU,
        ]);
    }

    public function test_admin_jurusan_cannot_create_evaluation_note_for_other_jurusan_prodi(): void
    {
        // Cari atau buat prodi di bawah jurusan lain (JTIM)
        $prodiJtim = Prodi::where('jurusan_id', $this->jtim->id)->first() ?? Prodi::create([
            'nama' => 'S1 Teknik Perkapalan',
            'kode' => 'TP',
            'jurusan_id' => $this->jtim->id,
            'fakultas_id' => 1,
            'status' => 'ACTIVE',
        ]);

        $payload = [
            'prodi_id' => $prodiJtim->id,
            'kategori' => CatatanEvaluasiJadwal::KATEGORI_KETIDAKSESUAIAN_RUANGAN,
            'judul' => 'Uji Coba Lintas Jurusan',
            'catatan_rekomendasi' => 'Catatan ini tidak boleh diterima.',
        ];

        $response = $this->actingAs($this->userJtei)->post(route('jurusan.evaluasi.store'), $payload);

        $response->assertSessionHasErrors(['prodi_id']);
    }

    public function test_admin_prodi_can_respond_to_evaluation_note_addressed_to_their_prodi(): void
    {
        $catatan = CatatanEvaluasiJadwal::create([
            'jurusan_id' => $this->jtei->id,
            'prodi_id' => $this->prodiTi->id,
            'user_id_pengirim' => $this->userJtei->id,
            'kategori' => CatatanEvaluasiJadwal::KATEGORI_KETIDAKSESUAIAN_RUANGAN,
            'judul' => 'Kapasitas Ruangan Kelas A',
            'catatan_rekomendasi' => 'Kapasitas ruang kuliah kurang mencukupi.',
            'status' => CatatanEvaluasiJadwal::STATUS_MENUNGGU,
        ]);

        $response = $this->actingAs($this->userProdiTi)->post(route('prodi.evaluasi.tanggapi', ['catatan' => $catatan->id]), [
            'status' => CatatanEvaluasiJadwal::STATUS_SELESAI,
            'tanggapan_prodi' => 'Ruangan telah kami pindahkan ke Lab Rekayasa Perangkat Lunak.',
        ]);

        $response->assertSessionHas('flash_success');

        $catatan->refresh();
        $this->assertEquals(CatatanEvaluasiJadwal::STATUS_SELESAI, $catatan->status);
        $this->assertEquals('Ruangan telah kami pindahkan ke Lab Rekayasa Perangkat Lunak.', $catatan->tanggapan_prodi);
        $this->assertEquals($this->userProdiTi->id, $catatan->user_id_penanggap);
    }

    public function test_admin_prodi_cannot_respond_to_evaluation_note_of_another_prodi(): void
    {
        $catatanTe = CatatanEvaluasiJadwal::create([
            'jurusan_id' => $this->jtei->id,
            'prodi_id' => $this->prodiTe->id,
            'user_id_pengirim' => $this->userJtei->id,
            'kategori' => CatatanEvaluasiJadwal::KATEGORI_PERMINTAAN_PEMERIKSAAN,
            'judul' => 'Pemeriksaan Kelas Elektro',
            'catatan_rekomendasi' => 'Mohon cek jam praktikum rangkaian listrik.',
            'status' => CatatanEvaluasiJadwal::STATUS_MENUNGGU,
        ]);

        // User Prodi TI mencoba menanggapi catatan milik Prodi TE
        $response = $this->actingAs($this->userProdiTi)->post(route('prodi.evaluasi.tanggapi', ['catatan' => $catatanTe->id]), [
            'status' => CatatanEvaluasiJadwal::STATUS_SELESAI,
            'tanggapan_prodi' => 'Tanggapan tidak sah oleh prodi lain.',
        ]);

        $response->assertStatus(403);
    }

    public function test_admin_jurusan_cannot_modify_or_create_schedule_directly(): void
    {
        // Admin Jurusan mencoba memanggil route tambah jadwal milik Prodi
        $response = $this->actingAs($this->userJtei)->post(route('prodi.penjadwalan.manual.store'), [
            'mata_kuliah_detail_id' => 1,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
        ]);

        $response->assertStatus(403);
    }

    public function test_jurusan_laporan_route_is_removed_and_sidebar_is_streamlined(): void
    {
        $this->assertFalse(Route::has('jurusan.laporan'));

        $laporanRes = $this->actingAs($this->userJtei)->get('/jurusan/laporan');
        $this->assertTrue(in_array($laporanRes->getStatusCode(), [404, 405], true));

        $dashboard = $this->actingAs($this->userJtei)->get(route('jurusan.dashboard'));
        $dashboard->assertStatus(200);
        $dashboard->assertDontSee('Laporan Jurusan');
        $dashboard->assertDontSee('Data Dosen');
        $dashboard->assertSee('Monitoring Jadwal');
        $dashboard->assertSee('Evaluasi &amp; Catatan', false);
    }

    public function test_admin_jurusan_can_view_both_prodi_and_fakultas_schedules_in_two_tabs(): void
    {
        $ruang = Ruangan::create([
            'kode' => 'R-JTEI-01',
            'nama' => 'Ruang Kuliah Terpadu 01',
            'kapasitas' => 45,
            'tipe' => 'Ruang Kelas',
            'is_active' => true,
        ]);

        $dosen = Dosen::create([
            'nama' => 'Dr. Budi Santoso',
            'inisial' => 'BDS',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        // 1. Jadwal hasil generate Prodi TI
        $mkProdi = MataKuliahDetail::create([
            'faculty_id' => 1,
            'kode_mk' => 'INF401',
            'nama_mk' => 'Pemrograman Paralel',
            'sks' => 3,
            'semester' => 5,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi',
            'prodi' => 'Teknik Informatika',
            'dosen_ketua_id' => $dosen->id,
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'is_active' => true,
            'status_tawar' => true,
        ]);
        $rombelProdi = Rombel::create([
            'mata_kuliah_detail_id' => $mkProdi->id,
            'kode_rombel' => 'INF401-A',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 40,
            'ruangan_id' => $ruang->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'dosen_pengampu_id' => $dosen->id,
            'is_active' => true,
            'is_manual' => false,
        ]);
        Jadwal::create([
            'rombel_id' => $rombelProdi->id,
            'ruangan_id' => $ruang->id,
            'dosen_id' => $dosen->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'is_active' => true,
            'is_manual' => false,
        ]);

        // 2. Jadwal hasil generate Fakultas (MKWU Universitas)
        $mkFakultas = MataKuliahDetail::create([
            'faculty_id' => 1,
            'kode_mk' => 'UNV101',
            'nama_mk' => 'Pendidikan Kewarganegaraan',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'dosen_ketua_id' => $dosen->id,
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'is_active' => true,
            'status_tawar' => true,
        ]);
        $rombelFakultas = Rombel::create([
            'mata_kuliah_detail_id' => $mkFakultas->id,
            'kode_rombel' => 'UNV101-A',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 40,
            'ruangan_id' => $ruang->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:40',
            'dosen_pengampu_id' => $dosen->id,
            'is_active' => true,
            'is_manual' => false,
        ]);
        Jadwal::create([
            'rombel_id' => $rombelFakultas->id,
            'ruangan_id' => $ruang->id,
            'dosen_id' => $dosen->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:40',
            'is_active' => true,
            'is_manual' => false,
        ]);

        $resProdiTab = $this->actingAs($this->userJtei)->get(route('jurusan.jadwal'));
        $resProdiTab->assertOk();
        $resProdiTab->assertSee('id="tabBtnProdi"', false);
        $resProdiTab->assertSee('id="tabBtnFakultas"', false);
        $resProdiTab->assertSee('Halaman Semester:');
        $resProdiTab->assertSee('Pemrograman Paralel');
        $resProdiTab->assertSee('Pendidikan Kewarganegaraan');

        $resFakTab = $this->actingAs($this->userJtei)->get(route('jurusan.jadwal', ['tab' => 'fakultas']));
        $resFakTab->assertOk();
        $resFakTab->assertSee('id="panel-jadwal-fakultas" style="display:block;"', false);
        $resFakTab->assertSee('Pendidikan Kewarganegaraan');
    }

    public function test_jurusan_monitoring_groups_parallel_classes_in_both_prodi_and_fakultas_tabs(): void
    {
        $ruang1 = Ruangan::create(['kode' => 'R-JTEI-1', 'nama' => 'Ruang JTEI 1', 'tipe' => 'Ruang Kelas', 'kapasitas' => 45, 'is_active' => true]);
        $ruang2 = Ruangan::create(['kode' => 'R-JTEI-2', 'nama' => 'Ruang JTEI 2', 'tipe' => 'Ruang Kelas', 'kapasitas' => 45, 'is_active' => true]);
        $dosen1 = Dosen::create(['inisial' => 'JD1', 'nama' => 'Dr. JTEI Satu', 'jabatan' => 'Ketua', 'prodi' => 'Teknik Informatika', 'is_active' => true]);
        $dosen2 = Dosen::create(['inisial' => 'JD2', 'nama' => 'Dr. JTEI Dua', 'jabatan' => 'Ketua', 'prodi' => 'Teknik Informatika', 'is_active' => true]);

        $mkProdi = MataKuliahDetail::create([
            'kode_mk' => 'INF450',
            'nama_mk' => 'Sistem Terdistribusi',
            'sks' => 3,
            'semester' => 5,
            'kelas' => 'A,B',
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 2,
            'kapasitas_per_kelas' => 40,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        foreach (['A', 'B'] as $i => $k) {
            $rombel = Rombel::create([
                'mata_kuliah_detail_id' => $mkProdi->id,
                'kode_rombel' => "INF450-{$k}",
                'nomor_rombel' => $i + 1,
                'kelas' => $k,
                'kapasitas' => 40,
                'ruangan_id' => $i === 0 ? $ruang1->id : $ruang2->id,
                'hari' => 'Rabu',
                'jam_mulai' => '07:30',
                'jam_selesai' => '10:00',
                'dosen_pengampu_id' => $i === 0 ? $dosen1->id : $dosen2->id,
                'is_active' => true,
                'is_manual' => false,
            ]);
            Jadwal::create([
                'rombel_id' => $rombel->id,
                'ruangan_id' => $i === 0 ? $ruang1->id : $ruang2->id,
                'dosen_id' => $i === 0 ? $dosen1->id : $dosen2->id,
                'hari' => 'Rabu',
                'jam_mulai' => '07:30',
                'jam_selesai' => '10:00',
                'is_active' => true,
                'is_manual' => false,
            ]);
        }

        $mkFak = MataKuliahDetail::create([
            'faculty_id' => 1,
            'kode_mk' => 'UNV102',
            'nama_mk' => 'Pendidikan Agama',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A,B,C,D',
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'jumlah_kelas' => 4,
            'kapasitas_per_kelas' => 40,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        foreach (['A', 'B', 'C', 'D'] as $i => $k) {
            $rombel = Rombel::create([
                'mata_kuliah_detail_id' => $mkFak->id,
                'kode_rombel' => "UNV102-{$k}",
                'nomor_rombel' => $i + 1,
                'kelas' => $k,
                'kapasitas' => 40,
                'ruangan_id' => $i % 2 === 0 ? $ruang1->id : $ruang2->id,
                'hari' => 'Kamis',
                'jam_mulai' => $i < 2 ? '07:30' : '10:00',
                'jam_selesai' => $i < 2 ? '09:10' : '11:40',
                'dosen_pengampu_id' => $i % 2 === 0 ? $dosen1->id : $dosen2->id,
                'is_active' => true,
                'is_manual' => false,
            ]);
            Jadwal::create([
                'rombel_id' => $rombel->id,
                'ruangan_id' => $i % 2 === 0 ? $ruang1->id : $ruang2->id,
                'dosen_id' => $i % 2 === 0 ? $dosen1->id : $dosen2->id,
                'hari' => 'Kamis',
                'jam_mulai' => $i < 2 ? '07:30' : '10:00',
                'jam_selesai' => $i < 2 ? '09:10' : '11:40',
                'is_active' => true,
                'is_manual' => false,
            ]);
        }

        $resProdi = $this->actingAs($this->userJtei)
            ->get(route('jurusan.jadwal', ['tab' => 'prodi', 'sem' => 5]))
            ->assertOk();
        $this->assertSame(1, substr_count($resProdi->getContent(), 'Sistem Terdistribusi - 3 SKS'));
        $resProdi->assertSee('2 Kelas (A, B)');
        $resProdi->assertSee('modalGroupedClass');

        $resFak = $this->actingAs($this->userJtei)
            ->get(route('jurusan.jadwal', ['tab' => 'fakultas', 'sem' => 1]))
            ->assertOk();
        $this->assertSame(1, substr_count($resFak->getContent(), 'Pendidikan Agama - 2 SKS'));
        $resFak->assertSee('4 Kelas (A, B, C, D)');
        $resFak->assertSee('groupedDiffSummary');

        // Pastikan Mode Tabel pada Jurusan (tab Prodi & tab Fakultas) tersedia dan detail hanya melalui tombol Detail
        $this->actingAs($this->userJtei)
            ->get(route('jurusan.jadwal', ['tab' => 'prodi', 'sem' => 5, 'view' => 'table']))
            ->assertOk()
            ->assertSee('btnViewModeCardProdi')
            ->assertSee('btnViewModeTableProdi')
            ->assertSee('Mode Tabel')
            ->assertSee('schedule-day-table-card')
            ->assertDontSee('<tr class="schedule-table-row" onclick=', false);

        $this->actingAs($this->userJtei)
            ->get(route('jurusan.jadwal', ['tab' => 'fakultas', 'sem' => 1, 'view' => 'table']))
            ->assertOk()
            ->assertSee('btnViewModeCardFakultas')
            ->assertSee('btnViewModeTableFakultas')
            ->assertSee('Mode Tabel')
            ->assertSee('schedule-day-table-card')
            ->assertDontSee('<tr class="schedule-table-row" onclick=', false);

        // Filter kelas dropdown pada Jurusan (tab Prodi & tab Fakultas)
        $this->assertSame(['A', 'B'], $resProdi->viewData('availableKelasProdi')->all());
        $this->assertSame(['A', 'B', 'C', 'D'], $resFak->viewData('availableKelasFakultas')->all());

        $filteredJurusanProdi = $this->actingAs($this->userJtei)
            ->get(route('jurusan.jadwal', ['tab' => 'prodi', 'kelas' => 'B']))
            ->assertOk();
        $this->assertCount(1, $filteredJurusanProdi->viewData('jadwalsProdi'));
        $this->assertSame('B', $filteredJurusanProdi->viewData('jadwalsProdi')->first()->kelas_label);
    }
}
