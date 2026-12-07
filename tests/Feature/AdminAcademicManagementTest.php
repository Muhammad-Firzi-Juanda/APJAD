<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AppSetting;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jurusan;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAcademicManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $superAdminUser;

    protected User $prodiUser;

    protected Fakultas $fakultas;

    protected Jurusan $jurusan;

    protected Prodi $prodiTI;

    protected Prodi $prodiTE;

    protected Dosen $dosenTI;

    protected Dosen $dosenTE;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakultas = Fakultas::create([
            'kode' => 'FTTK',
            'nama' => 'Fakultas Teknik dan Teknologi Kemaritiman',
            'status' => 'ACTIVE',
        ]);

        $this->jurusan = Jurusan::create([
            'fakultas_id' => $this->fakultas->id,
            'kode' => 'JTSI',
            'nama' => 'Teknik Elektro dan Informatika',
            'status' => 'ACTIVE',
        ]);

        $this->prodiTI = Prodi::create([
            'jurusan_id' => $this->jurusan->id,
            'kode' => 'TI',
            'nama' => 'Teknik Informatika',
            'jenjang' => 'S1',
            'status' => 'ACTIVE',
        ]);

        $this->prodiTE = Prodi::create([
            'jurusan_id' => $this->jurusan->id,
            'kode' => 'TE',
            'nama' => 'Teknik Elektro',
            'jenjang' => 'S1',
            'status' => 'ACTIVE',
        ]);

        $this->dosenTI = Dosen::create([
            'nama' => 'Dosen TI Satu, M.Kom',
            'nip' => '198801012015011001',
            'inisial' => 'DT1',
            'prodi' => 'Teknik Informatika',
            'jabatan' => 'Ketua & Anggota',
            'status' => 'ACTIVE',
        ]);

        $this->dosenTE = Dosen::create([
            'nama' => 'Dosen TE Satu, M.T',
            'nip' => '198901012015011002',
            'inisial' => 'DE1',
            'prodi' => 'Teknik Elektro',
            'jabatan' => 'Ketua & Anggota',
            'status' => 'ACTIVE',
        ]);

        $this->adminUser = User::create([
            'nama' => 'Admin Akademik Test',
            'email' => 'admin.akademik@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::ADMIN,
        ]);

        $this->superAdminUser = User::create([
            'nama' => 'Super Admin Test',
            'email' => 'superadmin@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::SUPER_ADMIN,
        ]);

        $this->prodiUser = User::create([
            'nama' => 'Admin Prodi TI',
            'email' => 'prodi.ti@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::PRODI,
            'prodi_id' => $this->prodiTI->id,
        ]);

        AppSetting::setAllAdminRoleAccess(true, $this->adminUser->id);
    }

    public function test_admin_can_view_prodi_courses_page_with_filtered_lecturers(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.mata-kuliah.prodi', ['prodi' => $this->prodiTI->id]));

        $response->assertOk();
        $response->assertSee('Mata Kuliah Teknik Informatika');
        $response->assertSee('Dosen TI Satu, M.Kom');
        // Dosen prodi TE tidak boleh muncul di dropdown pilihan dosen prodi TI
        $response->assertDontSee('Dosen TE Satu, M.T');
    }

    public function test_admin_can_store_course_for_prodi_with_correct_lecturer(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.mata-kuliah.prodi.store', ['prodi' => $this->prodiTI->id]), [
                'kode_mk' => 'TIF101',
                'nama_mk' => 'Pemrograman Dasar',
                'sks' => 3,
                'semester' => 1,
                'tipe' => 'Wajib',
                'dosen_ketua_id' => $this->dosenTI->id,
                'jumlah_kelas' => 2,
                'kapasitas_per_kelas' => 35,
                'butuh_lab' => 1,
                'tanpa_ruangan' => 0,
            ]);

        $response->assertRedirect(route('admin.mata-kuliah.prodi', ['prodi' => $this->prodiTI->id]));
        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'TIF101',
            'nama_mk' => 'Pemrograman Dasar',
            'prodi' => 'Teknik Informatika',
            'dosen_ketua_id' => $this->dosenTI->id,
            'sks' => 3,
            'butuh_lab' => 1,
        ]);
    }

    public function test_admin_cannot_assign_lecturer_from_different_prodi(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.mata-kuliah.prodi.store', ['prodi' => $this->prodiTI->id]), [
                'kode_mk' => 'TIF102',
                'nama_mk' => 'Algoritma & Struktur Data',
                'sks' => 3,
                'semester' => 2,
                'tipe' => 'Wajib',
                'dosen_ketua_id' => $this->dosenTE->id, // Dosen Elektro tidak boleh di prodi TI
                'jumlah_kelas' => 1,
                'kapasitas_per_kelas' => 30,
            ]);

        $response->assertSessionHasErrors('dosen_ketua_id');
        $this->assertDatabaseMissing('mata_kuliah', [
            'kode_mk' => 'TIF102',
        ]);
    }

    public function test_admin_can_view_prodi_schedule_page(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.jadwal.prodi', ['prodi' => $this->prodiTI->id]));

        $response->assertOk();
        $response->assertSee('Jadwal Kuliah Teknik Informatika');
    }

    public function test_admin_can_bulk_delete_prodi_courses(): void
    {
        $mk1 = \App\Models\MataKuliahDetail::create([
            'kode_mk' => 'TIF-BULK-1',
            'nama_mk' => 'MK Bulk 1',
            'sks' => 2,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi Wajib',
            'prodi' => $this->prodiTI->nama,
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $mk2 = \App\Models\MataKuliahDetail::create([
            'kode_mk' => 'TIF-BULK-2',
            'nama_mk' => 'MK Bulk 2',
            'sks' => 3,
            'semester' => 2,
            'tipe' => 'Pilihan',
            'kategori' => 'MK Prodi Pilihan',
            'prodi' => $this->prodiTI->nama,
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $mkOtherProdi = \App\Models\MataKuliahDetail::create([
            'kode_mk' => 'EEL-BULK-1',
            'nama_mk' => 'MK Elektro Aman',
            'sks' => 3,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi Wajib',
            'prodi' => $this->prodiTE->nama,
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.mata-kuliah.prodi.bulk-delete', ['prodi' => $this->prodiTI->id]), [
                'selected_ids' => [$mk1->id, $mk2->id, $mkOtherProdi->id],
            ]);

        $response->assertRedirect(route('admin.mata-kuliah.prodi', ['prodi' => $this->prodiTI->id]));
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('mata_kuliah', ['id' => $mk1->id]);
        $this->assertDatabaseMissing('mata_kuliah', ['id' => $mk2->id]);
        // Prodi lain tidak ikut terhapus
        $this->assertDatabaseHas('mata_kuliah', ['id' => $mkOtherProdi->id]);
    }

    public function test_admin_can_download_prodi_excel_template(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.mata-kuliah.prodi.template', ['prodi' => $this->prodiTI->id]));

        $response->assertOk();
        $response->assertHeader('content-disposition');
    }

    public function test_admin_can_preview_and_import_prodi_courses_and_display_clean_kode(): void
    {
        $csvContent = "kode_mk,nama_mk,sks,semester,kelas,tipe,jumlah_kelas,kapasitas_per_kelas,butuh_lab\n";
        $csvContent .= "TIF201,Struktur Data,3,3,,Wajib,2,40,Ya\n";
        $csvContent .= "TIF501,Kecerdasan Buatan,3,5,A,Pilihan,1,35,Tidak\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('prodi_courses.csv', $csvContent);

        $previewResponse = $this->actingAs($this->adminUser)
            ->post(route('admin.mata-kuliah.prodi.preview-import', ['prodi' => $this->prodiTI->id]), [
                'file' => $file,
            ]);

        $previewResponse->assertOk()
            ->assertJsonPath('success', true);

        $importResponse = $this->actingAs($this->adminUser)
            ->post(route('admin.mata-kuliah.prodi.import', ['prodi' => $this->prodiTI->id]), [
                'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('prodi_courses.csv', $csvContent),
            ]);

        $importResponse->assertRedirect(route('admin.mata-kuliah.prodi', ['prodi' => $this->prodiTI->id]));
        $importResponse->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'TIF201-A',
            'kelas' => 'A',
            'prodi' => 'Teknik Informatika',
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi Wajib',
        ]);

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'TIF201-B',
            'kelas' => 'B',
            'prodi' => 'Teknik Informatika',
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi Wajib',
        ]);

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'TIF501-A',
            'kelas' => 'A',
            'prodi' => 'Teknik Informatika',
            'tipe' => 'Pilihan',
            'kategori' => 'MK Prodi Pilihan',
        ]);

        // Pastikan tampilan tabel menampilkan kode bersih tanpa -A / -B dan kelas terpisah
        $indexResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.mata-kuliah.prodi', ['prodi' => $this->prodiTI->id]));

        $indexResponse->assertOk();
        $indexResponse->assertSee('TIF201');
        $indexResponse->assertSee('Kelas A');
        $indexResponse->assertSee('Kelas B');
        $indexResponse->assertDontSee('>TIF201-A<', false);
        $indexResponse->assertDontSee('>TIF201-B<', false);
    }

    public function test_admin_can_crud_master_dosen_and_use_kode_dosen_for_excel_import(): void
    {
        // 1. Tambah dosen lewat halaman Data Dosen (hanya Kode Dosen & Nama Dosen)
        $storeRes = $this->actingAs($this->adminUser)
            ->post(route('admin.dosen.store'), [
                'inisial' => 'bs',
                'nama' => 'Dr. Budi Santoso, M.Kom',
            ]);

        $storeRes->assertRedirect(route('admin.dosen.index'));
        $this->assertDatabaseHas('dosens', [
            'inisial' => 'BS',
            'nama' => 'Dr. Budi Santoso, M.Kom',
        ]);

        $dosenBs = Dosen::where('inisial', 'BS')->firstOrFail();

        // 2. Pastikan dosen dari Data Dosen tampil di halaman Data Dosen dan di pilihan dropdown MK Prodi
        $this->actingAs($this->adminUser)
            ->get(route('admin.dosen.index'))
            ->assertOk()
            ->assertSee('BS')
            ->assertSee('Dr. Budi Santoso, M.Kom');

        $this->actingAs($this->adminUser)
            ->get(route('admin.mata-kuliah.prodi', ['prodi' => $this->prodiTI->id]))
            ->assertOk()
            ->assertSee('Dr. Budi Santoso, M.Kom');

        // 3. Import Excel MK Prodi dengan Kode Dosen 'BS' (terdaftar) dan 'ZZZ' (tidak terdaftar)
        $csvContent = "kode_mk,nama_mk,sks,semester,kelas,tipe,dosen_ketua,dosen_anggota\n";
        $csvContent .= "TIF301,Basis Data Lanjut,3,4,A,Wajib,BS,ZZZ\n";

        $importRes = $this->actingAs($this->adminUser)
            ->post(route('admin.mata-kuliah.prodi.import', ['prodi' => $this->prodiTI->id]), [
                'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('mk_kode_dosen.csv', $csvContent),
            ]);

        $importRes->assertRedirect(route('admin.mata-kuliah.prodi', ['prodi' => $this->prodiTI->id]));

        // BS otomatis tertaut ke dosen terdaftar; ZZZ tidak dibuatkan dosen baru
        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'TIF301-A',
            'dosen_ketua_id' => $dosenBs->id,
            'dosen_anggota_id' => null,
        ]);
        $this->assertDatabaseMissing('dosens', ['inisial' => 'ZZZ']);
        $this->assertDatabaseMissing('dosens', ['nama' => 'ZZZ']);

        // Tabel MK Prodi otomatis menampilkan nama panjang dosen
        $this->actingAs($this->adminUser)
            ->get(route('admin.mata-kuliah.prodi', ['prodi' => $this->prodiTI->id]))
            ->assertOk()
            ->assertSee('Ketua: Dr. Budi Santoso, M.Kom');

        // 4. Update & Delete dosen
        $this->actingAs($this->adminUser)
            ->put(route('admin.dosen.update', $dosenBs), [
                'inisial' => 'BSK',
                'nama' => 'Prof. Dr. Budi Santoso, M.Kom',
            ])
            ->assertRedirect(route('admin.dosen.index'));

        $this->assertDatabaseHas('dosens', [
            'id' => $dosenBs->id,
            'inisial' => 'BSK',
            'nama' => 'Prof. Dr. Budi Santoso, M.Kom',
        ]);

        $this->actingAs($this->adminUser)
            ->delete(route('admin.dosen.destroy', $dosenBs))
            ->assertRedirect(route('admin.dosen.index'));

        $this->assertDatabaseMissing('dosens', ['id' => $dosenBs->id]);
    }

    public function test_admin_sidebar_has_three_role_groups_and_admin_can_access_all_role_modules(): void
    {
        $dashboard = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('id="submenuRoleFakultas"', false);
        $dashboard->assertSee('id="submenuRoleJurusan"', false);
        $dashboard->assertSee('id="submenuRoleProdi"', false);
        $dashboard->assertSee('Akses Role');

        // Modul Fakultas
        foreach ([route('fakultas.dashboard'), route('fakultas.penjadwalan')] as $url) {
            $this->actingAs($this->adminUser)->get($url)
                ->assertOk()
                ->assertSee('id="submenuRoleFakultas"', false);
        }

        // Modul Jurusan
        foreach ([route('jurusan.dashboard'), route('jurusan.jadwal'), route('jurusan.evaluasi')] as $url) {
            $this->actingAs($this->adminUser)->get($url)
                ->assertOk()
                ->assertSee('id="submenuRoleJurusan"', false);
        }

        // Modul Prodi (Admin memilih Prodi TI sebagai konteks aktif)
        $this->actingAs($this->adminUser)
            ->get(route('prodi.courses.index', ['prodi_id' => $this->prodiTI->id]))
            ->assertOk()
            ->assertSee('id="submenuRoleProdi"', false)
            ->assertSee('Mode Admin — Program Studi Aktif:');

        foreach ([route('prodi.dashboard'), route('prodi.resources.index'), route('prodi.penjadwalan')] as $url) {
            $this->actingAs($this->adminUser)->get($url)
                ->assertOk()
                ->assertSee('id="submenuRoleProdi"', false);
        }

        // Super Admin tidak melihat grup akses role
        $saPage = $this->actingAs($this->superAdminUser)->get(route('dashboard'));
        $saPage->assertOk();
        $saPage->assertDontSee('id="submenuRoleFakultas"', false);
        $saPage->assertDontSee('id="submenuRoleJurusan"', false);
        $saPage->assertDontSee('id="submenuRoleProdi"', false);
    }

    public function test_penjadwalan_page_no_longer_has_data_mata_kuliah_tab(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('penjadwalan.index'));

        $response->assertOk();
        $response->assertDontSee('data-tab="tab-input"', false);
        $response->assertDontSee('id="tab-input"', false);
    }

    public function test_admin_can_download_template_preview_and_import_dosen_via_excel(): void
    {
        $tplRes = $this->actingAs($this->adminUser)
            ->get(route('admin.dosen.template'));

        $tplRes->assertOk();
        $tplRes->assertHeader('content-disposition');

        $csv = "kode_dosen,nama_dosen\n";
        $csv .= "MRR,Muhamad Radzi Rathomi\n";
        $csv .= "NH,Nurul Hayaty\n";

        $previewRes = $this->actingAs($this->adminUser)
            ->post(route('admin.dosen.preview-import'), [
                'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('dosen.csv', $csv),
            ]);

        $previewRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data.items');

        $importRes = $this->actingAs($this->adminUser)
            ->post(route('admin.dosen.import'), [
                'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('dosen.csv', $csv),
            ]);

        $importRes->assertRedirect(route('admin.dosen.index'));
        $importRes->assertSessionHas('flash_success');

        $this->assertDatabaseHas('dosens', [
            'inisial' => 'MRR',
            'nama' => 'Muhamad Radzi Rathomi',
        ]);
        $this->assertDatabaseHas('dosens', [
            'inisial' => 'NH',
            'nama' => 'Nurul Hayaty',
        ]);

        // Re-import dengan kode sama memperbarui nama dosen tanpa duplikasi
        $csvUpdate = "kode_dosen,nama_dosen\nMRR,\"Dr. Muhamad Radzi Rathomi, M.Cs\"\n";
        $this->actingAs($this->adminUser)
            ->post(route('admin.dosen.import'), [
                'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('dosen_update.csv', $csvUpdate),
            ])
            ->assertRedirect(route('admin.dosen.index'));

        $this->assertDatabaseHas('dosens', [
            'inisial' => 'MRR',
            'nama' => 'Dr. Muhamad Radzi Rathomi, M.Cs',
        ]);
        $this->assertSame(1, Dosen::where('inisial', 'MRR')->count());
    }

    public function test_admin_can_generate_and_manage_all_prodi_schedules_without_switching_prodi(): void
    {
        // Siapkan ruangan & alokasi eksklusif untuk Prodi TI dan Prodi TE
        $roomTI = \App\Models\Ruangan::create([
            'faculty_id' => $this->fakultas->id,
            'kode' => 'R-TI-01',
            'nama' => 'Ruang Kelas TI 01',
            'tipe' => 'Ruang Kelas',
            'kapasitas' => 45,
            'is_active' => true,
        ]);
        \App\Models\StudyProgramRoom::create([
            'room_id' => $roomTI->id,
            'study_program_id' => $this->prodiTI->id,
        ]);

        $roomTE = \App\Models\Ruangan::create([
            'faculty_id' => $this->fakultas->id,
            'kode' => 'R-TE-01',
            'nama' => 'Ruang Kelas TE 01',
            'tipe' => 'Ruang Kelas',
            'kapasitas' => 45,
            'is_active' => true,
        ]);
        \App\Models\StudyProgramRoom::create([
            'room_id' => $roomTE->id,
            'study_program_id' => $this->prodiTE->id,
        ]);

        // Siapkan MK aktif di Prodi TI dan Prodi TE
        $mkTI = \App\Models\MataKuliahDetail::create([
            'faculty_id' => $this->fakultas->id,
            'kode_mk' => 'IF101',
            'nama_mk' => 'Algoritma Pemrograman',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'kategori' => 'MK Prodi Wajib',
            'tipe' => 'Wajib',
            'prodi' => $this->prodiTI->nama,
            'dosen_ketua_id' => $this->dosenTI->id,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $mkTE = \App\Models\MataKuliahDetail::create([
            'faculty_id' => $this->fakultas->id,
            'kode_mk' => 'TE101',
            'nama_mk' => 'Rangkaian Listrik',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'kategori' => 'MK Prodi Wajib',
            'tipe' => 'Wajib',
            'prodi' => $this->prodiTE->nama,
            'dosen_ketua_id' => $this->dosenTE->id,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        // 1. Halaman Penjadwalan Prodi untuk Admin TIDAK menampilkan switcher ganti prodi,
        //    melainkan langsung mode Seluruh Program Studi
        $page = $this->actingAs($this->adminUser)->get(route('prodi.penjadwalan'));
        $page->assertOk()
            ->assertDontSee('Mode Admin — Program Studi Aktif:')
            ->assertSee('Penjadwalan Kuliah Prodi — Seluruh Program Studi')
            ->assertSee('Semua Program Studi (2 Prodi Aktif)')
            ->assertSee('Generate Jadwal Seluruh Prodi Sekarang');

        // 2. Admin klik Generate sekali saja -> jadwal Prodi TI & Prodi TE langsung ter-generate sekaligus
        //    memakai ruangan milik masing-masing Prodi
        $resGen = $this->actingAs($this->adminUser)->post(route('prodi.penjadwalan.generate'), [
            'tahun_ajaran' => '2025/2026',
            'semester_mode' => 'ganjil',
            'target_prodi_id' => 'all',
            'hari' => ['Senin', 'Selasa'],
            'jam_mulai' => ['07:30', '10:00'],
        ]);
        $resGen->assertRedirect(route('prodi.penjadwalan'))
            ->assertSessionHas('flash_success');

        $jadwalTI = \App\Models\Jadwal::whereHas('rombel', fn ($q) => $q->where('mata_kuliah_detail_id', $mkTI->id))->first();
        $jadwalTE = \App\Models\Jadwal::whereHas('rombel', fn ($q) => $q->where('mata_kuliah_detail_id', $mkTE->id))->first();

        $this->assertNotNull($jadwalTI, 'Jadwal Prodi TI wajib ter-generate saat Admin generate seluruh Prodi.');
        $this->assertNotNull($jadwalTE, 'Jadwal Prodi TE wajib ter-generate saat Admin generate seluruh Prodi.');
        $this->assertSame($roomTI->id, (int) $jadwalTI->ruangan_id, 'Prodi TI wajib memakai ruangan alokasi Prodi TI.');
        $this->assertSame($roomTE->id, (int) $jadwalTE->ruangan_id, 'Prodi TE wajib memakai ruangan alokasi Prodi TE.');

        // 3. Kedua jadwal langsung tampil di tab Jadwal Kuliah tanpa perlu tukar prodi
        $this->actingAs($this->adminUser)
            ->get(route('prodi.penjadwalan', ['tab' => 'jadwal']))
            ->assertOk()
            ->assertSee('Algoritma Pemrograman')
            ->assertSee('Rangkaian Listrik');

        // Filter ke 1 Prodi di dalam tab Jadwal Kuliah berfungsi
        $this->actingAs($this->adminUser)
            ->get(route('prodi.penjadwalan', ['tab' => 'jadwal', 'filter_prodi_id' => $this->prodiTE->id]))
            ->assertOk()
            ->assertSee('Rangkaian Listrik - 2 SKS')
            ->assertDontSee('Algoritma Pemrograman - 2 SKS');

        // 4. Admin bisa langsung mengedit jadwal Prodi mana saja tanpa tukar Prodi
        $this->actingAs($this->adminUser)
            ->put(route('prodi.penjadwalan.update', $jadwalTE), [
                'hari' => 'Selasa',
                'jam_mulai' => '10:00',
                'jam_selesai' => '11:40',
                'ruangan_id' => $roomTE->id,
            ])
            ->assertRedirect(route('prodi.penjadwalan'))
            ->assertSessionHas('flash_success');

        $this->assertTrue((bool) $jadwalTE->fresh()->is_manual);

        // 5. Reset Jadwal Otomatis di mode Admin mereset jadwal otomatis seluruh Prodi dan menjaga jadwal manual aman
        $this->actingAs($this->adminUser)
            ->delete(route('prodi.penjadwalan.destroy-all'))
            ->assertRedirect(route('prodi.penjadwalan'))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('jadwals', ['id' => $jadwalTI->id]);
        $this->assertDatabaseHas('jadwals', ['id' => $jadwalTE->id, 'is_manual' => true]);
    }

    public function test_admin_emergency_role_access_defaults_off_and_can_be_toggled_in_settings(): void
    {
        // Reset ke kondisi default sistem (switch akses role darurat OFF)
        AppSetting::query()->delete();

        $this->assertFalse(AppSetting::isAdminEmergencyAccessEnabled());

        // 1. Super Admin dilarang membuka halaman Pengaturan Admin Besar
        $this->actingAs($this->superAdminUser)
            ->get(route('admin.settings.index'))
            ->assertStatus(403);

        // Super Admin juga tidak melihat menu Pengaturan pada dropdown nama akunnya
        $this->actingAs($this->superAdminUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('btnTopAdminSettings');

        // 2. Saat switch OFF: menu Pengaturan ada di dropdown nama akun (#btnTopAdminSettings),
        // dan seluruh menu Akses Role di sidebar disembunyikan
        $this->actingAs($this->adminUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('btnTopAdminSettings')
            ->assertSee(route('admin.settings.index'))
            ->assertDontSee('submenuRoleFakultas')
            ->assertDontSee('submenuRoleJurusan')
            ->assertDontSee('submenuRoleProdi');

        // 3. Saat switch OFF: akses rute role Fakultas / Jurusan / Prodi / Dosen oleh Admin Besar diarahkan ke Pengaturan
        foreach ([
            route('fakultas.dashboard'),
            route('jurusan.dashboard'),
            route('prodi.dashboard'),
            route('admin.dosen.index'),
        ] as $blockedUrl) {
            $this->actingAs($this->adminUser)
                ->get($blockedUrl)
                ->assertRedirect(route('admin.settings.index'))
                ->assertSessionHas('flash_error');
        }

        // 4. Akun asli role Prodi tetap bisa mengakses modulnya walaupun switch Admin Besar OFF
        $this->actingAs($this->prodiUser)
            ->get(route('prodi.dashboard'))
            ->assertOk();

        // 5. Nyalakan 1 switch Akses Role Darurat -> semua grup Akses Role (Fakultas, Jurusan, Prodi) tampil & terbuka
        $this->actingAs($this->adminUser)
            ->post(route('admin.settings.role-access.update'), ['enabled' => '1'])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('flash_success');

        $this->assertTrue(AppSetting::isAdminEmergencyAccessEnabled());

        $this->actingAs($this->adminUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('submenuRoleFakultas')
            ->assertSee('submenuRoleJurusan')
            ->assertSee('submenuRoleProdi');

        $this->actingAs($this->adminUser)->get(route('fakultas.dashboard'))->assertOk();
        $this->actingAs($this->adminUser)->get(route('admin.dosen.index'))->assertOk();
        $this->actingAs($this->adminUser)->get(route('jurusan.dashboard'))->assertOk();
        $this->actingAs($this->adminUser)->get(route('prodi.dashboard'))->assertOk();

        // 6. Matikan kembali switch -> seluruh grup Akses Role hilang dari sidebar & diblokir
        $this->actingAs($this->adminUser)
            ->post(route('admin.settings.role-access.update'), ['enabled' => '0'])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('flash_success');

        $this->assertFalse(AppSetting::isAdminEmergencyAccessEnabled());

        $this->actingAs($this->adminUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('submenuRoleFakultas')
            ->assertDontSee('submenuRoleJurusan')
            ->assertDontSee('submenuRoleProdi');

        $this->actingAs($this->adminUser)
            ->get(route('fakultas.dashboard'))
            ->assertRedirect(route('admin.settings.index'));
    }
}
