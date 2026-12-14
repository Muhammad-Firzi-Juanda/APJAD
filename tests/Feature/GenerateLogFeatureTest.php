<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AppSetting;
use App\Models\CourseCategory;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jurusan;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Room;
use App\Models\Ruangan;
use App\Models\StudyProgramRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GenerateLogFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_prodi_generate_saves_process_logs_and_syncs_report_for_admin_and_prodi(): void
    {
        $fakultas = Fakultas::create([
            'kode' => 'FTTK',
            'nama' => 'Fakultas Teknik',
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
            'jenjang' => 'S1',
            'status' => 'ACTIVE',
        ]);

        $userTI = User::create([
            'nama' => 'Admin Prodi TI',
            'email' => 'prodi.log@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::PRODI,
            'fakultas_id' => $fakultas->id,
            'jurusan_id' => $jurusan->id,
            'prodi_id' => $prodiTI->id,
        ]);

        $admin = User::create([
            'nama' => 'Super Admin',
            'email' => 'admin.log@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::ADMIN,
        ]);
        AppSetting::setAdminEmergencyAccess(true, $admin->id);

        $roomTI = Room::create([
            'fakultas_id' => $fakultas->id,
            'code' => 'R-LOG-TI',
            'name' => 'Ruang Log TI',
            'capacity' => 45,
            'status' => 'ACTIVE',
        ]);
        StudyProgramRoom::create([
            'study_program_id' => $prodiTI->id,
            'room_id' => $roomTI->id,
        ]);

        $dosen = Dosen::create([
            'nama' => 'Dr. Log Tester',
            'inisial' => 'DLT',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        $this->actingAs($userTI)->post(route('prodi.courses.store'), [
            'code' => 'INF888',
            'name' => 'Sistem Terdistribusi',
            'sks' => 2,
            'semester' => 5,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 35,
            'type' => 'THEORY',
            'tipe' => 'Wajib',
            'status' => 'ACTIVE',
            'dosen_ketua_id' => $dosen->id,
        ])->assertRedirect();

        $this->actingAs($userTI)
            ->post(route('prodi.penjadwalan.generate'), [
                'tahun_ajaran' => '2025/2026',
                'semester_mode' => 'ganjil',
                'hari' => ['Senin'],
                'jam_mulai' => ['07:30'],
            ])
            ->assertRedirect(route('prodi.penjadwalan'))
            ->assertSessionHas('flash_success');

        $prodiLogPage = $this->actingAs($userTI)
            ->get(route('prodi.penjadwalan', ['tab' => 'log']))
            ->assertOk();
        $prodiLogPage->assertSee('id="panel-log" style="display:block;"', false);
        $prodiLogPage->assertSee('id="generateSuccessLogBox"', false);
        $prodiLogPage->assertSee('id="generateProcessLogBox"', false);
        $prodiLogPage->assertSee('Sistem Terdistribusi');

        $adminLogPage = $this->actingAs($admin)
            ->get(route('prodi.penjadwalan', ['tab' => 'log']))
            ->assertOk();
        $adminLogPage->assertSee('id="generateProcessLogBox"', false);
        $adminLogPage->assertSee('Sistem Terdistribusi');

        $adminFilteredLogPage = $this->actingAs($admin)
            ->get(route('prodi.penjadwalan', ['tab' => 'log', 'filter_prodi_id' => $prodiTI->id]))
            ->assertOk();
        $adminFilteredLogPage->assertSee('id="generateProcessLogBox"', false);
        $adminFilteredLogPage->assertSee('Sistem Terdistribusi');
    }

    public function test_fakultas_generate_displays_process_logs_in_log_tab(): void
    {
        $fakultas = Fakultas::create([
            'kode' => 'FTTK',
            'nama' => 'Fakultas Teknik',
            'status' => 'ACTIVE',
        ]);
        $user = User::create([
            'nama' => 'Admin Fakultas Log',
            'email' => 'fakultas.log@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::FAKULTAS,
            'fakultas_id' => $fakultas->id,
        ]);

        Ruangan::create([
            'faculty_id' => $fakultas->id,
            'kode' => 'AUD-LOG',
            'nama' => 'Auditorium Log',
            'tipe' => 'Auditorium',
            'kapasitas' => 150,
            'is_active' => true,
        ]);

        $catUNV = CourseCategory::create([
            'code' => 'UNV',
            'name' => 'MK Universitas',
            'scope' => 'UNIVERSAL',
            'faculty_id' => $fakultas->id,
        ]);

        $dosen = Dosen::create([
            'nama' => 'Dr. Fakultas Log',
            'inisial' => 'DFL',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Umum',
            'is_active' => true,
        ]);

        MataKuliahDetail::create([
            'faculty_id' => $fakultas->id,
            'course_category_id' => $catUNV->id,
            'kode_mk' => 'UNV888',
            'nama_mk' => 'Kewarganegaraan Log',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 60,
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'dosen_ketua_id' => $dosen->id,
            'tipe' => 'Wajib',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $this->actingAs($user)
            ->post(route('fakultas.penjadwalan.generate'), [
                'target_mk' => 'all',
                'tahun_ajaran' => '2025/2026',
                'semester_mode' => 'ganjil',
                'hari' => ['Senin'],
                'jam_mulai' => ['07:30'],
            ])
            ->assertRedirect(route('fakultas.penjadwalan'))
            ->assertSessionHas('flash_success');

        $logPage = $this->actingAs($user)
            ->get(route('fakultas.penjadwalan', ['tab' => 'log']))
            ->assertOk();
        $logPage->assertSee('id="panel-log" style="display:block;"', false);
        $logPage->assertSee('id="generateProcessLogBox"', false);
        $logPage->assertSee('Kewarganegaraan Log');
    }
}
