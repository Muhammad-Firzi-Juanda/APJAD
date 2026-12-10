<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Jurusan;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\Ruangan;
use App\Models\SavedSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SavedScheduleAndResetTest extends TestCase
{
    use RefreshDatabase;

    private function seedEnvironment(): array
    {
        $fakultas = Fakultas::create([
            'kode' => 'FTTK',
            'nama' => 'Fakultas Teknik dan Teknologi Kemaritiman',
            'status' => 'ACTIVE',
        ]);

        $jurusan = Jurusan::create([
            'fakultas_id' => $fakultas->id,
            'kode' => 'JTEI',
            'nama' => 'Jurusan Elektro & Informatika',
            'status' => 'ACTIVE',
        ]);

        $prodiTI = Prodi::create([
            'fakultas_id' => $fakultas->id,
            'jurusan_id' => $jurusan->id,
            'kode' => 'TI',
            'nama' => 'Teknik Informatika',
            'status' => 'ACTIVE',
        ]);

        $prodiTE = Prodi::create([
            'fakultas_id' => $fakultas->id,
            'jurusan_id' => $jurusan->id,
            'kode' => 'TE',
            'nama' => 'Teknik Elektro',
            'status' => 'ACTIVE',
        ]);

        $userFakultas = User::create([
            'nama' => 'Admin Fakultas FTTK',
            'email' => 'fakultas@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::FAKULTAS,
            'fakultas_id' => $fakultas->id,
        ]);

        $userTI = User::create([
            'nama' => 'Admin Prodi TI',
            'email' => 'prodi.ti@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::PRODI,
            'fakultas_id' => $fakultas->id,
            'jurusan_id' => $jurusan->id,
            'prodi_id' => $prodiTI->id,
        ]);

        $userTE = User::create([
            'nama' => 'Admin Prodi TE',
            'email' => 'prodi.te@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::PRODI,
            'fakultas_id' => $fakultas->id,
            'jurusan_id' => $jurusan->id,
            'prodi_id' => $prodiTE->id,
        ]);

        $dosen = Dosen::create([
            'inisial' => 'DR',
            'nama' => 'Dr. Andi Wijaya',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        $ruangan = Ruangan::create([
            'faculty_id' => $fakultas->id,
            'kode' => 'R-101',
            'nama' => 'Ruang Kuliah 101',
            'tipe' => 'Ruang Kelas',
            'kapasitas' => 60,
            'prodi' => 'Fakultas',
            'is_active' => true,
        ]);

        return compact('fakultas', 'jurusan', 'prodiTI', 'prodiTE', 'userFakultas', 'userTI', 'userTE', 'dosen', 'ruangan');
    }

    private function createJadwalForCourse(MataKuliahDetail $mk, Dosen $dosen, Ruangan $ruangan, string $hari, string $mulai, string $selesai, bool $isManual, int $nomor = 1): Jadwal
    {
        $rombel = Rombel::create([
            'mata_kuliah_detail_id' => $mk->id,
            'kode_rombel' => $mk->kode_mk.'-A',
            'nomor_rombel' => $nomor,
            'kelas' => 'A',
            'kapasitas' => 40,
            'ruangan_id' => $ruangan->id,
            'hari' => $hari,
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
            'dosen_pengampu_id' => $dosen->id,
            'peran_dosen' => 'Ketua',
            'is_active' => true,
            'is_manual' => $isManual,
        ]);

        return Jadwal::create([
            'rombel_id' => $rombel->id,
            'ruangan_id' => $ruangan->id,
            'dosen_id' => $dosen->id,
            'hari' => $hari,
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
            'is_active' => true,
            'is_manual' => $isManual,
        ]);
    }

    public function test_fakultas_can_save_view_export_and_delete_schedule_history(): void
    {
        $env = $this->seedEnvironment();

        $mkUnv = MataKuliahDetail::create([
            'faculty_id' => $env['fakultas']->id,
            'kode_mk' => 'UNV101',
            'nama_mk' => 'Pendidikan Pancasila',
            'sks' => 2,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $mkFst = MataKuliahDetail::create([
            'faculty_id' => $env['fakultas']->id,
            'kode_mk' => 'FST201',
            'nama_mk' => 'Kalkulus Dasar',
            'sks' => 3,
            'semester' => 3,
            'tipe' => 'Wajib',
            'kategori' => 'MK Fakultas',
            'prodi' => 'Fakultas',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $this->createJadwalForCourse($mkUnv, $env['dosen'], $env['ruangan'], 'Senin', '07:30', '09:10', true);
        $this->createJadwalForCourse($mkFst, $env['dosen'], $env['ruangan'], 'Selasa', '10:00', '12:30', false);

        // UI Penjadwalan memuat tombol Simpan Jadwal, Modal Simpan, dan Modal Reset berpilihan
        $this->actingAs($env['userFakultas'])
            ->get(route('fakultas.penjadwalan', ['tab' => 'jadwal']))
            ->assertOk()
            ->assertSee('Simpan Jadwal')
            ->assertSee('modalSaveSchedule')
            ->assertSee('modalResetJadwal')
            ->assertSee('Jadwal Otomatis Saja')
            ->assertSee('Jadwal Input Manual Saja')
            ->assertSee('Keduanya (Manual &amp; Otomatis)', false);

        // Simpan ke riwayat
        $saveRes = $this->actingAs($env['userFakultas'])->post(route('fakultas.riwayat-jadwal.store'), [
            'title' => 'Jadwal Final Fakultas 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'semester_mode' => 'ganjil',
            'notes' => 'Versi siap cetak semester ganjil',
        ]);

        $saveRes->assertRedirect(route('fakultas.riwayat-jadwal.index'));
        $saveRes->assertSessionHas('flash_success');

        $saved = SavedSchedule::where('scope_type', SavedSchedule::SCOPE_FAKULTAS)->firstOrFail();
        $this->assertSame('Jadwal Final Fakultas 2026/2027', $saved->title);
        $this->assertSame(2, $saved->total_jadwal);
        $this->assertSame(1, $saved->total_manual);
        $this->assertSame(1, $saved->total_otomatis);
        $this->assertSame(5, $saved->total_sks);
        $this->assertCount(2, $saved->snapshot_items);

        // Halaman index riwayat memuat arsip, dropdown Export (Excel/CSV/Cetak), & modal verifikasi hapus
        $this->actingAs($env['userFakultas'])
            ->get(route('fakultas.riwayat-jadwal.index'))
            ->assertOk()
            ->assertSee('Jadwal Final Fakultas 2026/2027')
            ->assertSee('export-dropdown-menu')
            ->assertSee('Excel (.xlsx)')
            ->assertSee('CSV (.csv)')
            ->assertSee('Cetak / PDF')
            ->assertSee('modalConfirmDeleteHistory')
            ->assertSee('Iya, Hapus')
            ->assertSee('Tidak');

        // Halaman detail riwayat memuat dropdown Export tunggal (Excel/CSV/Cetak)
        $this->actingAs($env['userFakultas'])
            ->get(route('fakultas.riwayat-jadwal.show', $saved))
            ->assertOk()
            ->assertSee('Pendidikan Pancasila')
            ->assertSee('Kalkulus Dasar')
            ->assertSee('Versi siap cetak semester ganjil')
            ->assertSee('showExportDropdownMenu')
            ->assertSee('Export Excel (.xlsx)')
            ->assertSee('Export CSV (.csv)')
            ->assertSee('Cetak / PDF');

        // Export Excel (.xlsx)
        $xlsxRes = $this->actingAs($env['userFakultas'])
            ->get(route('fakultas.riwayat-jadwal.export', ['savedSchedule' => $saved->id, 'format' => 'xlsx']));
        $xlsxRes->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $xlsxRes->headers->get('content-disposition'));

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'test_export_').'.xlsx';
        file_put_contents($tmpXlsx, file_get_contents($xlsxRes->getFile()->getPathname()));
        $spreadsheet = IOFactory::load($tmpXlsx);
        $sheetData = $spreadsheet->getSheet(0)->toArray();
        @unlink($tmpXlsx);
        $flattened = implode(' ', array_map(fn ($row) => implode(' ', array_map('strval', $row)), $sheetData));
        $this->assertStringContainsString('UNV101', $flattened);
        $this->assertStringContainsString('Kalkulus Dasar', $flattened);

        // Export CSV (.csv)
        $csvRes = $this->actingAs($env['userFakultas'])
            ->get(route('fakultas.riwayat-jadwal.export', ['savedSchedule' => $saved->id, 'format' => 'csv']));
        $csvRes->assertOk();
        $this->assertStringContainsString('.csv', (string) $csvRes->headers->get('content-disposition'));
        $csvContent = file_get_contents($csvRes->getFile()->getPathname());
        $this->assertStringContainsString('Pendidikan Pancasila', (string) $csvContent);

        // Hapus riwayat
        $deleteRes = $this->actingAs($env['userFakultas'])
            ->delete(route('fakultas.riwayat-jadwal.destroy', $saved));
        $deleteRes->assertRedirect(route('fakultas.riwayat-jadwal.index'));
        $deleteRes->assertSessionHas('flash_success');
        $this->assertDatabaseMissing('saved_schedules', ['id' => $saved->id]);
    }

    public function test_prodi_save_isolation_and_delete_history(): void
    {
        $env = $this->seedEnvironment();

        $mkTI = MataKuliahDetail::create([
            'faculty_id' => $env['fakultas']->id,
            'kode_mk' => 'IF101',
            'nama_mk' => 'Algoritma & Pemrograman',
            'sks' => 3,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $this->createJadwalForCourse($mkTI, $env['dosen'], $env['ruangan'], 'Rabu', '07:30', '10:00', true);

        $saveRes = $this->actingAs($env['userTI'])->post(route('prodi.riwayat-jadwal.store'), [
            'title' => 'Jadwal Prodi TI 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'semester_mode' => 'ganjil',
        ]);
        $saveRes->assertRedirect(route('prodi.riwayat-jadwal.index'));

        $savedTI = SavedSchedule::where('scope_type', SavedSchedule::SCOPE_PRODI)->firstOrFail();
        $this->assertSame($env['prodiTI']->id, $savedTI->prodi_id);

        // Prodi TE tidak boleh mengakses arsip milik Prodi TI
        $this->actingAs($env['userTE'])->get(route('prodi.riwayat-jadwal.show', $savedTI))->assertForbidden();
        $this->actingAs($env['userTE'])->get(route('prodi.riwayat-jadwal.export', $savedTI))->assertForbidden();
        $this->actingAs($env['userTE'])->delete(route('prodi.riwayat-jadwal.destroy', $savedTI))->assertForbidden();

        // Fakultas tidak boleh mengakses arsip milik Prodi via route fakultas
        $this->actingAs($env['userFakultas'])->get(route('fakultas.riwayat-jadwal.show', $savedTI))->assertForbidden();

        // Prodi TI dapat melihat dan menghapus arsip miliknya
        $this->actingAs($env['userTI'])
            ->get(route('prodi.riwayat-jadwal.show', $savedTI))
            ->assertOk()
            ->assertSee('Algoritma &amp; Pemrograman', false);

        $this->actingAs($env['userTI'])
            ->delete(route('prodi.riwayat-jadwal.destroy', $savedTI))
            ->assertRedirect(route('prodi.riwayat-jadwal.index'));

        $this->assertDatabaseMissing('saved_schedules', ['id' => $savedTI->id]);
    }

    public function test_save_schedule_fails_gracefully_when_no_active_schedule(): void
    {
        $env = $this->seedEnvironment();

        $this->actingAs($env['userFakultas'])
            ->post(route('fakultas.riwayat-jadwal.store'), ['title' => 'Arsip Kosong'])
            ->assertRedirect(route('fakultas.penjadwalan', ['tab' => 'jadwal']))
            ->assertSessionHas('flash_error');

        $this->actingAs($env['userTI'])
            ->post(route('prodi.riwayat-jadwal.store'), ['title' => 'Arsip Kosong Prodi'])
            ->assertRedirect(route('prodi.penjadwalan', ['tab' => 'jadwal']))
            ->assertSessionHas('flash_error');

        $this->assertSame(0, SavedSchedule::count());
    }

    public function test_reset_schedule_supports_otomatis_manual_and_keduanya_while_keeping_saved_history_safe(): void
    {
        $env = $this->seedEnvironment();

        // 1. Setup Fakultas courses (1 manual + 1 otomatis)
        $mkFakManual = MataKuliahDetail::create([
            'faculty_id' => $env['fakultas']->id,
            'kode_mk' => 'UNV901',
            'nama_mk' => 'Bahasa Inggris Maritim',
            'sks' => 2,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'is_active' => true,
            'status_tawar' => true,
        ]);
        $mkFakAuto = MataKuliahDetail::create([
            'faculty_id' => $env['fakultas']->id,
            'kode_mk' => 'FST902',
            'nama_mk' => 'Fisika Dasar',
            'sks' => 2,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Fakultas',
            'prodi' => 'Fakultas',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $jFakManual = $this->createJadwalForCourse($mkFakManual, $env['dosen'], $env['ruangan'], 'Senin', '07:30', '09:10', true);
        $jFakAuto = $this->createJadwalForCourse($mkFakAuto, $env['dosen'], $env['ruangan'], 'Senin', '10:00', '11:40', false);

        // Simpan arsip sebelum reset
        $this->actingAs($env['userFakultas'])->post(route('fakultas.riwayat-jadwal.store'), [
            'title' => 'Arsip Sebelum Reset Fakultas',
        ]);
        $savedFak = SavedSchedule::where('scope_type', SavedSchedule::SCOPE_FAKULTAS)->firstOrFail();

        // Reset Fakultas hanya 'manual' -> otomatis tetap ada!
        $this->actingAs($env['userFakultas'])
            ->delete(route('fakultas.penjadwalan.destroy-all'), ['reset_scope' => 'manual'])
            ->assertRedirect(route('fakultas.penjadwalan'))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('jadwals', ['id' => $jFakManual->id]);
        $this->assertDatabaseHas('jadwals', ['id' => $jFakAuto->id]);

        // Buat ulang jadwal manual, lalu reset 'keduanya'
        $jFakManual2 = $this->createJadwalForCourse($mkFakManual, $env['dosen'], $env['ruangan'], 'Selasa', '07:30', '09:10', true, 2);
        $this->actingAs($env['userFakultas'])
            ->delete(route('fakultas.penjadwalan.destroy-all'), ['reset_scope' => 'keduanya'])
            ->assertRedirect(route('fakultas.penjadwalan'))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('jadwals', ['id' => $jFakAuto->id]);
        $this->assertDatabaseMissing('jadwals', ['id' => $jFakManual2->id]);
        // Arsip di riwayat tetap aman utuh
        $this->assertDatabaseHas('saved_schedules', ['id' => $savedFak->id]);

        // 2. Setup Prodi TI courses (1 manual + 1 otomatis)
        $mkProdiManual = MataKuliahDetail::create([
            'faculty_id' => $env['fakultas']->id,
            'kode_mk' => 'IF201',
            'nama_mk' => 'Struktur Data',
            'sks' => 3,
            'semester' => 3,
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
            'status_tawar' => true,
        ]);
        $mkProdiAuto = MataKuliahDetail::create([
            'faculty_id' => $env['fakultas']->id,
            'kode_mk' => 'IF202',
            'nama_mk' => 'Jaringan Komputer',
            'sks' => 3,
            'semester' => 3,
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $jProdiManual = $this->createJadwalForCourse($mkProdiManual, $env['dosen'], $env['ruangan'], 'Kamis', '07:30', '10:00', true);
        $jProdiAuto = $this->createJadwalForCourse($mkProdiAuto, $env['dosen'], $env['ruangan'], 'Kamis', '13:00', '15:30', false);

        // Simpan arsip Prodi sebelum reset
        $this->actingAs($env['userTI'])->post(route('prodi.riwayat-jadwal.store'), [
            'title' => 'Arsip Sebelum Reset Prodi TI',
        ]);
        $savedProdi = SavedSchedule::where('scope_type', SavedSchedule::SCOPE_PRODI)->firstOrFail();

        // Reset Prodi hanya 'manual' -> otomatis tetap ada
        $this->actingAs($env['userTI'])
            ->delete(route('prodi.penjadwalan.destroy-all'), ['reset_scope' => 'manual'])
            ->assertRedirect(route('prodi.penjadwalan'))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('jadwals', ['id' => $jProdiManual->id]);
        $this->assertDatabaseHas('jadwals', ['id' => $jProdiAuto->id]);

        // Buat manual baru lalu reset 'keduanya'
        $jProdiManual2 = $this->createJadwalForCourse($mkProdiManual, $env['dosen'], $env['ruangan'], 'Jumat', '07:30', '10:00', true, 2);
        $this->actingAs($env['userTI'])
            ->delete(route('prodi.penjadwalan.destroy-all'), ['reset_scope' => 'keduanya'])
            ->assertRedirect(route('prodi.penjadwalan'))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('jadwals', ['id' => $jProdiAuto->id]);
        $this->assertDatabaseMissing('jadwals', ['id' => $jProdiManual2->id]);
        $this->assertDatabaseHas('saved_schedules', ['id' => $savedProdi->id]);
    }
}
