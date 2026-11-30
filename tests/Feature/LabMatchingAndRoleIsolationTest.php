<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\MataKuliah;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\SchedulerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LabMatchingAndRoleIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function prodiTiUser(): User
    {
        return User::where('role', UserRole::PRODI)->firstOrFail();
    }

    private function prodiTeUser(): User
    {
        $fakultas = Fakultas::firstOrFail();
        $prodiTe = Prodi::where('kode', 'TE')->firstOrFail();

        return User::create([
            'nama' => 'Admin Prodi TE',
            'email' => 'prodi.te.test@apjad.com',
            'password' => Hash::make('password123'),
            'role' => UserRole::PRODI,
            'fakultas_id' => $fakultas->id,
            'jurusan_id' => $prodiTe->jurusan_id,
            'prodi_id' => $prodiTe->id,
            'status' => 'aktif',
        ]);
    }

    private function fakultasUser(): User
    {
        return User::where('role', UserRole::FAKULTAS)->firstOrFail();
    }

    public function test_informatika_practicum_uses_informatika_lab_and_never_tind_lab(): void
    {
        $dosen = Dosen::create([
            'nama' => 'Dosen SO Test',
            'inisial' => 'DST',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        $mk = MataKuliahDetail::create([
            'kode_mk' => 'INF-SO-1',
            'nama_mk' => 'SISTEM OPERASI PRAKTEK',
            'sks' => 3,
            'semester' => 1,
            'tipe' => 'Wajib',
            'prodi' => 'S1 Teknik Informatika',
            'dosen_ketua_id' => $dosen->id,
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 30,
            'butuh_lab' => true,
            'tanpa_ruangan' => false,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $scheduler = app(SchedulerService::class);
        $result = $scheduler->generate(1, 'S1 Teknik Informatika');

        $this->assertSame(1, $result['jumlah_jadwal']);

        $jadwal = Jadwal::with('ruangan')
            ->whereHas('rombel', fn ($q) => $q->where('mata_kuliah_detail_id', $mk->id))
            ->firstOrFail();

        $this->assertContains($jadwal->ruangan?->kode, ['LAB-TIF-01', 'LAB-TIF-02']);
        $this->assertNotSame('LAB-TIND-01', $jadwal->ruangan?->kode);
    }

    public function test_ruangan_code_inference_distinguishes_tind_from_ti(): void
    {
        $fakultasUser = $this->fakultasUser();
        $prodiTind = Prodi::where('kode', 'TIND')->firstOrFail();

        $response = $this->actingAs($fakultasUser)->post(route('ruangan.store'), [
            'kode' => 'LAB-TIND-02',
            'nama' => 'Lab Simulasi Industri',
            'tipe' => 'Lab',
            'kapasitas' => 35,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('penjadwalan.index'));
        $this->assertDatabaseHas('ruangans', [
            'kode' => 'LAB-TIND-02',
            'prodi_id' => $prodiTind->id,
        ]);
    }

    public function test_import_detects_praktek_as_butuh_lab_but_excludes_kerja_praktek(): void
    {
        $prodiUser = $this->prodiTiUser();
        $csv = "Kode MK,Nama MK,SKS,Semester\n";
        $csv .= "IF-SO01,Praktek SO,2,1\n";
        $csv .= "IF-KP01,Kerja Praktek,2,6\n";

        $file = UploadedFile::fake()->createWithContent('mk_praktek.csv', $csv);

        $response = $this->actingAs($prodiUser)->post(route('penjadwalan.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('mata_kuliah_details', [
            'kode_mk' => 'IF-SO01',
            'butuh_lab' => true,
            'tanpa_ruangan' => false,
        ]);
        $this->assertDatabaseHas('mata_kuliah_details', [
            'kode_mk' => 'IF-KP01',
            'butuh_lab' => false,
            'tanpa_ruangan' => true,
        ]);
    }

    public function test_prodi_cannot_mutate_rooms_or_labs(): void
    {
        $prodiUser = $this->prodiTiUser();
        $labTe = Ruangan::where('kode', 'LAB-TE-01')->firstOrFail();

        $this->actingAs($prodiUser)->post(route('ruangan.store'), [
            'kode' => 'LAB-HACK-01',
            'nama' => 'Lab Ilegal',
            'tipe' => 'Lab',
            'kapasitas' => 30,
        ])->assertForbidden();

        $this->actingAs($prodiUser)->put(route('ruangan.update', $labTe), [
            'kode' => 'LAB-TE-01',
            'nama' => 'Dibajak Prodi',
            'tipe' => 'Lab',
            'kapasitas' => 40,
            'prodi_id' => $prodiUser->prodi_id,
        ])->assertForbidden();

        $this->actingAs($prodiUser)->post(route('ruangan.toggle-status', $labTe))->assertForbidden();
        $this->actingAs($prodiUser)->delete(route('ruangan.destroy', $labTe))->assertForbidden();
    }

    public function test_prodi_cannot_modify_or_spoof_fakultas_or_other_prodi_courses(): void
    {
        $prodiTiUser = $this->prodiTiUser();

        $mkFakultas = MataKuliahDetail::where('kode_mk', 'FST201')->firstOrFail();
        $mkTe = MataKuliahDetail::create([
            'kode_mk' => 'EEL-101',
            'nama_mk' => 'Rangkaian Listrik',
            'sks' => 3,
            'semester' => 1,
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Elektro',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'is_active' => true,
        ]);

        // 1. Prodi TI tidak bisa edit/hapus MK Fakultas atau MK Teknik Elektro
        $this->actingAs($prodiTiUser)->put(route('penjadwalan.update', $mkFakultas), [
            'kode_mk' => 'FST201',
            'nama_mk' => 'Kalkulus Hack',
            'sks' => 3,
            'semester' => 1,
            'tipe' => 'Wajib',
            'prodi' => 'Fakultas',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
        ])->assertForbidden();

        $this->actingAs($prodiTiUser)->delete(route('penjadwalan.destroy', $mkFakultas))->assertForbidden();
        $this->actingAs($prodiTiUser)->delete(route('penjadwalan.destroy', $mkTe))->assertForbidden();

        // 2. Prodi TI tidak bisa membuat MK dengan kode FST/UNV atau memilih prodi Teknik Elektro
        $this->actingAs($prodiTiUser)->post(route('penjadwalan.store'), [
            'kode_mk' => 'FST999',
            'nama_mk' => 'Spoof Fakultas',
            'sks' => 2,
            'semester' => 1,
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Elektro',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 30,
        ])->assertSessionHas('flash_error');

        $this->assertDatabaseMissing('mata_kuliah_details', ['kode_mk' => 'FST999']);

        // 3. Prodi TI tidak bisa menyuntikkan MK prodi lain atau UNV/FST melalui verified_items import
        $this->actingAs($prodiTiUser)->post(route('penjadwalan.import'), [
            'verified_items' => json_encode([
                [
                    'kode_mk' => 'FST201',
                    'nama_mk' => 'Kalkulus Bajakan',
                    'sks' => 3,
                    'semester' => 1,
                    'tipe' => 'Wajib',
                    'prodi' => 'Fakultas',
                ],
                [
                    'kode_mk' => 'EEL-101',
                    'nama_mk' => 'Rangkaian Listrik Bajakan',
                    'sks' => 3,
                    'semester' => 1,
                    'tipe' => 'Wajib',
                    'prodi' => 'Teknik Elektro',
                ],
            ]),
        ])->assertSessionHas('flash_error');

        $this->assertDatabaseHas('mata_kuliah_details', [
            'kode_mk' => 'EEL-101',
            'nama_mk' => 'Rangkaian Listrik',
            'prodi' => 'Teknik Elektro',
        ]);

        // 4. Prodi TI tidak bisa menghapus MataKuliah bertipe Fakultas melalui /mata-kuliah
        $masterFst = MataKuliah::where('kode', 'FST201')->firstOrFail();
        $this->actingAs($prodiTiUser)->delete(route('mata-kuliah.destroy', $masterFst))->assertForbidden();
    }

    public function test_prodi_cannot_manually_schedule_another_prodis_exclusive_lab(): void
    {
        $prodiTiUser = $this->prodiTiUser();
        $labTe = Ruangan::where('kode', 'LAB-TE-01')->firstOrFail();

        $dosenTi = Dosen::create([
            'nama' => 'Dosen TI Manual',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        $mkTi = MataKuliahDetail::create([
            'kode_mk' => 'INF-MAN-01',
            'nama_mk' => 'Praktikum Jaringan',
            'sks' => 2,
            'semester' => 3,
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 30,
            'butuh_lab' => true,
            'is_active' => true,
        ]);

        $rombel = Rombel::create([
            'mata_kuliah_detail_id' => $mkTi->id,
            'kode_rombel' => 'INF-MAN-01-1',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 30,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
            'is_active' => true,
        ]);

        $this->actingAs($prodiTiUser)->post(route('prodi.jadwal.store'), [
            'rombel_id' => $rombel->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
            'ruangan_id' => $labTe->id,
            'dosen_id' => $dosenTi->id,
        ])->assertSessionHas('flash_error');

        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_fakultas_import_strictly_rejects_prodi_courses_without_fst_or_unv(): void
    {
        $fakultasUser = $this->fakultasUser();

        $res = $this->actingAs($fakultasUser)->post(route('fakultas.courses.import'), [
            'category_code' => 'FST',
            'verified_items' => json_encode([
                [
                    'kode_mk' => 'INF-PRODI-01',
                    'nama_mk' => 'Struktur Data Prodi',
                    'sks' => 3,
                    'semester' => 2,
                    'prodi' => 'Teknik Informatika',
                ],
            ]),
        ]);

        $res->assertRedirect(route('fakultas.mkwf'));
        $res->assertSessionHas('flash_error');
        $this->assertDatabaseMissing('courses', ['code' => 'INF-PRODI-01']);
    }

    public function test_fakultas_cannot_alter_prodi_only_schedule_and_resyncs_courses_before_generate(): void
    {
        $fakultasUser = $this->fakultasUser();

        $mkProdi = MataKuliahDetail::create([
            'kode_mk' => 'INF-PRIV-01',
            'nama_mk' => 'Kecerdasan Komputasional',
            'sks' => 3,
            'semester' => 5,
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'is_active' => true,
        ]);

        $rombelProdi = Rombel::create([
            'mata_kuliah_detail_id' => $mkProdi->id,
            'kode_rombel' => 'INF-PRIV-01-1',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 35,
            'hari' => 'Selasa',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'is_active' => true,
        ]);

        $jadwalProdi = Jadwal::create([
            'rombel_id' => $rombelProdi->id,
            'hari' => 'Selasa',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'is_active' => true,
        ]);

        // Fakultas tidak boleh memanipulasi jadwal khusus Prodi melalui endpoint jadwal Fakultas
        $this->actingAs($fakultasUser)->post(route('fakultas.penjadwalan.manual.store'), [
            'mata_kuliah_detail_id' => $mkProdi->id,
            'kelas' => 'A',
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
        ])->assertForbidden();

        $this->actingAs($fakultasUser)->delete(route('fakultas.penjadwalan.destroy-single', $jadwalProdi))->assertForbidden();

        // Jika mata_kuliah_details FST terhapus namun Course aktif masih ada, generate Fakultas otomatis menyinkronkannya kembali
        MataKuliahDetail::where('kode_mk', 'like', 'FST%')->delete();
        $this->assertTrue(Course::where('code', 'FST201')->exists());

        $this->actingAs($fakultasUser)->post(route('fakultas.penjadwalan.generate'), [
            'semester_mode' => '1',
            'target_mk' => 'FST',
        ])->assertRedirect(route('fakultas.penjadwalan'));

        $this->assertDatabaseHas('mata_kuliah_details', [
            'kode_mk' => 'FST201',
            'kategori' => 'MK Fakultas',
        ]);
    }

    public function test_generate_all_sets_periode_aktif_to_ganjil_when_only_ganjil_has_schedules(): void
    {
        $prodiUser = $this->prodiTiUser();
        MataKuliahDetail::query()->delete();

        $dosen = Dosen::create([
            'nama' => 'Dosen Ganjil Only',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        MataKuliahDetail::create([
            'kode_mk' => 'INF-GJL-01',
            'nama_mk' => 'Praktek Algoritma',
            'sks' => 2,
            'semester' => 1,
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'dosen_ketua_id' => $dosen->id,
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 30,
            'butuh_lab' => true,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $response = $this->actingAs($prodiUser)->post(route('penjadwalan.generate'), [
            'semester_mode' => 'all',
            'algoritma' => 'greedy',
        ]);

        $response->assertRedirect(route('penjadwalan.index'));
        $response->assertSessionHas('periode_aktif', 'ganjil');
    }

    public function test_generated_fakultas_and_universitas_schedules_are_visible_in_prodi_and_jurusan(): void
    {
        $fakultasUser = $this->fakultasUser();
        $prodiUser = $this->prodiTiUser();
        $jurusanUser = User::where('role', UserRole::JURUSAN)->firstOrFail();

        $mkProdi = MataKuliahDetail::create([
            'kode_mk' => 'INF-VIS-01',
            'nama_mk' => 'Sistem Operasi Praktek',
            'sks' => 3,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi Wajib',
            'prodi' => 'S1 Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 30,
            'butuh_lab' => true,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        // Generate MK Fakultas (FST201, dll.) dan MK Prodi (INF-VIS-01)
        $this->actingAs($fakultasUser)->post(route('fakultas.penjadwalan.generate'), [
            'semester_mode' => '1',
            'target_mk' => 'all',
        ])->assertRedirect(route('fakultas.penjadwalan'));

        $this->actingAs($prodiUser)->post(route('penjadwalan.generate'), [
            'semester_mode' => '1',
            'algoritma' => 'greedy',
        ])->assertRedirect(route('penjadwalan.index'));

        // Prodi dashboard menampilkan MK Prodi maupun MK Fakultas/Universitas
        $resProdi = $this->actingAs($prodiUser)->get(route('prodi.dashboard'));
        $resProdi->assertOk();
        $resProdi->assertSee('Sistem Operasi Praktek');
        $resProdi->assertSee('Kalkulus I');

        // Monitoring Jadwal Jurusan juga menampilkan MK Prodi maupun MK Fakultas/Universitas
        $resJurusan = $this->actingAs($jurusanUser)->get(route('jurusan.jadwal'));
        $resJurusan->assertOk();
        $resJurusan->assertSee('Sistem Operasi Praktek');
        $resJurusan->assertSee('Kalkulus I');
    }
}
