<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AppSetting;
use App\Models\CatatanEvaluasiJadwal;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Jurusan;
use App\Models\Laboratory;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        AppSetting::setAllAdminRoleAccess(true);
    }

    public function test_admin_dashboard_kpi_links_respect_emergency_access_and_legacy_routes_are_removed(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->firstOrFail();

        // Saat Emergency Access OFF, 4 KPI Akademik di Dashboard Admin tidak menjadi link yang memicu error redirect
        AppSetting::setAllAdminRoleAccess(false);
        $dashOff = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $dashOff->assertDontSee('href="'.route('fakultas.mkwu').'"', false);
        $dashOff->assertDontSee('href="'.route('admin.dosen.index').'"', false);
        $dashOff->assertDontSee('href="'.route('prodi.resources.index').'"', false);

        // Saat Emergency Access ON, link KPI Akademik aktif & Data Dosen juga tersedia di grup Prodi sidebar
        AppSetting::setAllAdminRoleAccess(true);
        $dashOn = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $dashOn->assertSee('href="'.route('fakultas.mkwu').'"', false);
        $dashOn->assertSee('href="'.route('admin.dosen.index').'"', false);
        $dashOn->assertSee('href="'.route('prodi.resources.index').'"', false);

        // GET /logout tidak lagi diizinkan (hanya POST /logout)
        $this->actingAs($admin)->get('/logout')->assertStatus(405);

        // Route legacy/duplikat sudah dihapus
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('prodi.jadwal.store'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('jadwal-kuliah.index'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('password.change'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('fakultas.index'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('jurusan.index'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('prodi.index'));
    }

    public function test_super_admin_readonly_account_list_hides_create_buttons(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->firstOrFail();

        $response = $this->actingAs($admin)->get(route('manajemen-akun.super-admin'));
        $response->assertOk();
        $response->assertSee('Akun Super Admin');
        $response->assertDontSee('Tambah Akun Manual');
        $response->assertDontSee('Generate Akun Excel');
    }

    public function test_fakultas_cannot_modify_or_delete_prodi_schedule_and_auditorium_is_scoped(): void
    {
        $fakultas = User::where('role', UserRole::FAKULTAS)->firstOrFail();

        $ruangKelas = Ruangan::create([
            'faculty_id' => $fakultas->fakultas_id,
            'kode' => 'R-AUDIT-TEST',
            'nama' => 'Ruang Kelas Biasa',
            'kapasitas' => 40,
            'tipe' => 'Ruang Kelas',
            'is_active' => true,
        ]);

        // Fakultas tidak boleh hapus Ruang Kelas melalui endpoint Auditorium
        $this->actingAs($fakultas)
            ->delete(route('fakultas.auditoriums.destroy', $ruangKelas))
            ->assertStatus(403);

        // Tambah Auditorium harus mengisi faculty_id
        $this->actingAs($fakultas)
            ->post(route('fakultas.auditoriums.store'), [
                'kode' => 'AUD-NEW-01',
                'nama' => 'Auditorium Baru FTTK',
                'kapasitas' => 250,
            ])
            ->assertRedirect(route('fakultas.auditoriums.index'));

        $this->assertDatabaseHas('ruangan', [
            'kode' => 'AUD-NEW-01',
            'faculty_id' => $fakultas->fakultas_id,
            'tipe' => 'Aula',
        ]);

        // Buat jadwal milik Prodi TI lalu uji Fakultas mencoba update/delete
        $dosen = Dosen::create([
            'inisial' => 'DT1',
            'nama' => 'Dosen Uji Prodi',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => null,
            'is_active' => true,
        ]);

        $mkProdi = MataKuliahDetail::create([
            'faculty_id' => $fakultas->fakultas_id,
            'kode_mk' => 'INF-SEC-101',
            'nama_mk' => 'Keamanan Sistem Prodi',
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
        ]);

        $rombel = Rombel::create([
            'mata_kuliah_detail_id' => $mkProdi->id,
            'kode_rombel' => 'INF-SEC-101-A',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 40,
            'ruangan_id' => $ruangKelas->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'dosen_pengampu_id' => $dosen->id,
            'is_active' => true,
        ]);

        $jadwalProdi = Jadwal::create([
            'rombel_id' => $rombel->id,
            'ruangan_id' => $ruangKelas->id,
            'dosen_id' => $dosen->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'is_active' => true,
        ]);

        $this->actingAs($fakultas)
            ->put(route('fakultas.penjadwalan.update', $jadwalProdi), [
                'hari' => 'Selasa',
                'jam_mulai' => '10:00',
                'jam_selesai' => '12:30',
                'ruangan_id' => $ruangKelas->id,
            ])
            ->assertStatus(403);

        $this->actingAs($fakultas)
            ->delete(route('fakultas.penjadwalan.destroy-single', $jadwalProdi))
            ->assertStatus(403);

        $this->assertDatabaseHas('jadwals', ['id' => $jadwalProdi->id]);
    }

    public function test_jurusan_and_prodi_detect_global_dosens_assigned_to_courses_and_evaluasi_validates_mismatched_jadwal(): void
    {
        $jurusanUser = User::where('role', UserRole::JURUSAN)->firstOrFail();
        $prodiTiUser = User::where('role', UserRole::PRODI)->whereHas('prodi', fn ($q) => $q->where('kode', 'TI'))->firstOrFail();
        $prodiTe = Prodi::where('kode', 'TE')->firstOrFail();

        $globalDosen = Dosen::create([
            'inisial' => 'GLB',
            'nama' => 'Dr. Global Pengampu',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => null,
            'is_active' => true,
        ]);

        $mkTi = MataKuliahDetail::create([
            'faculty_id' => 1,
            'kode_mk' => 'INF-GLB-01',
            'nama_mk' => 'Rekayasa Perangkat Lunak',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'A, B',
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi',
            'prodi' => 'Teknik Informatika',
            'dosen_ketua_id' => $globalDosen->id,
            'jumlah_kelas' => 2,
            'kapasitas_per_kelas' => 40,
            'is_active' => true,
        ]);

        // Jurusan jadwal Filter Dosen harus memuat Dr. Global Pengampu
        $resJurusan = $this->actingAs($jurusanUser)->get(route('jurusan.jadwal'));
        $resJurusan->assertOk();
        $resJurusan->assertSee('Dr. Global Pengampu');

        // Prodi TI dashboard menghitung Dr. Global Pengampu pada statistik total_dosen dan halaman Data Dosen menampilkannya
        $resProdi = $this->actingAs($prodiTiUser)->get(route('prodi.dashboard'));
        $resProdi->assertOk();
        $this->assertGreaterThan(0, $resProdi->viewData('stats')['total_dosen']);

        $resProdiDosen = $this->actingAs($prodiTiUser)->get(route('admin.dosen.index'));
        $resProdiDosen->assertOk();
        $resProdiDosen->assertSee('Dr. Global Pengampu');

        // Buat jadwal milik TI (kelas A saja) lalu cek:
        // 1) MK paralel (A, B) masih muncul di availableCourses input manual Prodi TI karena Kelas B belum terjadwal
        // 2) Jurusan mengirim catatan untuk Prodi TE dengan jadwal milik TI -> redirect error validasi pada jadwal_id (bukan abort 422 mentah)
        $ruang = Ruangan::create([
            'faculty_id' => 1,
            'kode' => 'R-GLB-1',
            'nama' => 'Ruang Global 1',
            'kapasitas' => 45,
            'tipe' => 'Ruang Kelas',
            'is_active' => true,
        ]);

        $rombelA = Rombel::create([
            'mata_kuliah_detail_id' => $mkTi->id,
            'kode_rombel' => 'INF-GLB-01-A',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 40,
            'ruangan_id' => $ruang->id,
            'hari' => 'Rabu',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'dosen_pengampu_id' => $globalDosen->id,
            'is_active' => true,
        ]);

        $jadwalTi = Jadwal::create([
            'rombel_id' => $rombelA->id,
            'ruangan_id' => $ruang->id,
            'dosen_id' => $globalDosen->id,
            'hari' => 'Rabu',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'is_active' => true,
        ]);

        $resPenjadwalan = $this->actingAs($prodiTiUser)->get(route('prodi.penjadwalan'));
        $resPenjadwalan->assertOk();
        $resPenjadwalan->assertSee('Rekayasa Perangkat Lunak');

        $resMismatch = $this->actingAs($jurusanUser)->post(route('jurusan.evaluasi.store'), [
            'prodi_id' => $prodiTe->id,
            'jadwal_id' => $jadwalTi->id,
            'kategori' => CatatanEvaluasiJadwal::KATEGORI_LAINNYA,
            'judul' => 'Uji Jadwal Tidak Cocok',
            'catatan_rekomendasi' => 'Seharusnya tertolak dengan pesan validasi jadwal_id.',
        ]);
        $resMismatch->assertSessionHasErrors(['jadwal_id']);

        // Dosen yang sedang dipakai di jadwal aktif tidak boleh bisa dihapus
        $resDelDosen = $this->actingAs($prodiTiUser)->delete(route('admin.dosen.destroy', $globalDosen));
        $resDelDosen->assertRedirect(route('admin.dosen.index'));
        $resDelDosen->assertSessionHas('flash_error');
        $this->assertDatabaseHas('dosens', ['id' => $globalDosen->id]);
    }

    public function test_deleting_lab_in_prodi_also_deletes_synced_ruangan_row(): void
    {
        $prodiTiUser = User::where('role', UserRole::PRODI)->whereHas('prodi', fn ($q) => $q->where('kode', 'TI'))->firstOrFail();

        $this->actingAs($prodiTiUser)
            ->post(route('prodi.resources.labs.store'), [
                'name' => 'Lab Uji Hapus Sinkron',
                'lab_type' => 'Komputer',
                'capacity' => 30,
            ])
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'laboratorium']));

        $lab = Laboratory::where('name', 'Lab Uji Hapus Sinkron')->firstOrFail();
        $this->assertDatabaseHas('ruangan', [
            'nama' => 'Lab Uji Hapus Sinkron',
            'tipe' => 'Lab',
        ]);

        $this->actingAs($prodiTiUser)
            ->delete(route('prodi.resources.labs.destroy', $lab))
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'laboratorium']));

        $this->assertDatabaseMissing('laboratories', ['id' => $lab->id]);
        $this->assertDatabaseMissing('ruangan', ['nama' => 'Lab Uji Hapus Sinkron', 'tipe' => 'Lab']);
    }

    public function test_admin_besar_role_prodi_sidebar_has_catatan_jurusan_and_can_respond(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->firstOrFail();
        $jurusanUser = User::where('role', UserRole::JURUSAN)->firstOrFail();
        $prodiTi = Prodi::where('kode', 'TI')->firstOrFail();

        $catatan = CatatanEvaluasiJadwal::create([
            'jurusan_id' => $prodiTi->jurusan_id,
            'prodi_id' => $prodiTi->id,
            'user_id_pengirim' => $jurusanUser->id,
            'kategori' => CatatanEvaluasiJadwal::KATEGORI_LAINNYA,
            'judul' => 'Catatan Uji Untuk Admin Besar',
            'catatan_rekomendasi' => 'Mohon periksa jadwal kelas pagi.',
            'status' => CatatanEvaluasiJadwal::STATUS_MENUNGGU,
        ]);

        $dashboard = $this->actingAs($admin)->get(route('prodi.dashboard', ['prodi_id' => $prodiTi->id]));
        $dashboard->assertOk();
        $dashboard->assertSee(route('prodi.dashboard').'#section-catatan', false);
        $dashboard->assertSee('Catatan Jurusan');
        $dashboard->assertSee('Catatan Uji Untuk Admin Besar');

        $respond = $this->actingAs($admin)->post(route('prodi.evaluasi.tanggapi', ['catatan' => $catatan->id]), [
            'status' => CatatanEvaluasiJadwal::STATUS_SELESAI,
            'tanggapan_prodi' => 'Sudah ditindaklanjuti oleh Admin Besar.',
        ]);

        $respond->assertRedirect(route('prodi.dashboard').'#section-catatan');
        $respond->assertSessionHas('flash_success');
        $this->assertDatabaseHas('catatan_evaluasi_jadwals', [
            'id' => $catatan->id,
            'status' => CatatanEvaluasiJadwal::STATUS_SELESAI,
            'tanggapan_prodi' => 'Sudah ditindaklanjuti oleh Admin Besar.',
        ]);
    }

    public function test_course_jenis_praktikum_and_lab_scope_fakultas_vs_prodi_and_remaining_manual_slots(): void
    {
        $prodiTi = Prodi::where('kode', 'TI')->firstOrFail();
        $prodiTe = Prodi::where('kode', 'TE')->firstOrFail();
        $userTi = User::where('role', UserRole::PRODI)->where('prodi_id', $prodiTi->id)->firstOrFail();
        $userTe = User::where('role', UserRole::PRODI)->where('prodi_id', $prodiTe->id)->firstOrFail();

        // 1. Tambah MK Praktikum dengan jenis_praktikum = 'BLK'
        $this->actingAs($userTi)
            ->post(route('prodi.courses.store'), [
                'code' => 'INF-BLK-01',
                'name' => 'Praktikum Bengkel Latihan Kerja',
                'sks' => 2,
                'semester' => 3,
                'type' => 'PRACTICUM',
                'jenis_praktikum' => 'BLK',
                'tipe' => 'Wajib',
                'kelas' => 'A',
                'kapasitas_per_kelas' => 30,
            ])
            ->assertRedirect(route('prodi.courses.index'));

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'INF-BLK-01',
            'butuh_lab' => true,
            'jenis_praktikum' => 'BLK',
        ]);

        // Tabel MK menampilkan gabungan "Praktikum (BLK)" di kolom Jenis
        $this->actingAs($userTi)
            ->get(route('prodi.courses.index', ['search' => 'INF-BLK-01']))
            ->assertOk()
            ->assertSee('Praktikum (BLK)');

        // Dropdown jenis praktikum di Lab hanya menarik data dari jenis_praktikum MK yang ada ('BLK')
        $availablePracticumTypes = Laboratory::getAvailablePracticumTypes($prodiTi->fakultas_id);
        $this->assertContains('BLK', $availablePracticumTypes);
        $this->assertNotContains('Komputer', $availablePracticumTypes);

        // 2. Buat Lab sebelum ada jenis praktikum (lab_type boleh kosong) & Lab Fakultas
        $this->actingAs($userTi)
            ->post(route('prodi.resources.labs.store'), [
                'name' => 'Lab Persiapan Baru',
                'lab_type' => '',
                'scope' => 'FAKULTAS',
                'capacity' => 40,
            ])
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'laboratorium']));

        $labFakultas = Laboratory::where('name', 'Lab Persiapan Baru')->firstOrFail();
        $this->assertNull($labFakultas->lab_type);
        $this->assertSame('FAKULTAS', $labFakultas->scope);

        // Lab Fakultas tidak perlu/bisa diklaim eksklusif karena sudah milik seluruh Prodi
        $this->actingAs($userTi)
            ->post(route('prodi.resources.labs.claim', $labFakultas))
            ->assertSessionHas('flash_error');

        // 3. Buat Lab khusus Prodi TE memilih jenis praktikum 'BLK' dari dropdown MK
        $this->actingAs($userTe)
            ->post(route('prodi.resources.labs.store'), [
                'name' => 'Lab BLK Khusus TE',
                'lab_type' => 'BLK',
                'scope' => 'PRODI',
                'target_prodi_id' => $prodiTe->id,
                'capacity' => 30,
            ])
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'laboratorium']));

        $labKhususTe = Laboratory::where('name', 'Lab BLK Khusus TE')->firstOrFail();
        $this->assertSame('BLK', $labKhususTe->lab_type);
        $this->assertSame('PRODI', $labKhususTe->scope);
        $this->assertSame($prodiTe->id, (int) $labKhususTe->target_prodi_id);

        // Prodi TI TIDAK BISA mengklaim Lab khusus Prodi TE
        $this->actingAs($userTi)
            ->post(route('prodi.resources.labs.claim', $labKhususTe))
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'laboratorium']))
            ->assertSessionHas('flash_error');
        $this->assertDatabaseMissing('study_program_laboratories', [
            'laboratory_id' => $labKhususTe->id,
            'study_program_id' => $prodiTi->id,
        ]);

        // Prodi TE BISA mengklaim Lab khusus Prodi TE
        $this->actingAs($userTe)
            ->post(route('prodi.resources.labs.claim', $labKhususTe))
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'laboratorium']))
            ->assertSessionHas('flash_success');
        $this->assertDatabaseHas('study_program_laboratories', [
            'laboratory_id' => $labKhususTe->id,
            'study_program_id' => $prodiTe->id,
        ]);

        // 4. Halaman Penjadwalan Prodi menyediakan dropdown slot waktu manual & edit + data occupiedScheduleSlots + Lab Fakultas
        $resJadwal = $this->actingAs($userTi)->get(route('prodi.penjadwalan'));
        $resJadwal->assertOk();
        $resJadwal->assertSee('OCCUPIED_SCHEDULE_SLOTS', false);
        $resJadwal->assertSee('id="manual_slot_waktu"', false);
        $resJadwal->assertSee('id="edit_slot_waktu"', false);
        $resJadwal->assertSee('Lab Persiapan Baru');
    }
}
