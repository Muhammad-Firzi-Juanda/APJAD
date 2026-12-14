<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Jurusan;
use App\Models\Laboratory;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\Room;
use App\Models\Ruangan;
use App\Models\StudyProgramRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProdiCoursesAndSchedulingTest extends TestCase
{
    use RefreshDatabase;

    private function seedProdiEnvironment(): array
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

        $prodiTE = Prodi::create([
            'fakultas_id' => $fakultas->id,
            'jurusan_id' => $jurusan->id,
            'kode' => 'TE',
            'nama' => 'Teknik Elektro',
            'jenjang' => 'S1',
            'status' => 'ACTIVE',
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

        return compact('fakultas', 'jurusan', 'prodiTI', 'prodiTE', 'userTI', 'userTE');
    }

    public function test_prodi_can_manage_data_dosen_page(): void
    {
        $env = $this->seedProdiEnvironment();

        $this->actingAs($env['userTI'])
            ->get(route('admin.dosen.index'))
            ->assertOk()
            ->assertSee('Data Dosen');

        $this->actingAs($env['userTI'])
            ->post(route('admin.dosen.store'), [
                'inisial' => 'MRR',
                'nama' => 'Dr. Muhamad Radzi Rathomi, M.Cs',
            ])
            ->assertRedirect(route('admin.dosen.index'))
            ->assertSessionHas('flash_success');

        $dosen = Dosen::where('inisial', 'MRR')->firstOrFail();

        $this->actingAs($env['userTI'])
            ->put(route('admin.dosen.update', $dosen), [
                'inisial' => 'MRR',
                'nama' => 'Dr. Muhamad Radzi Rathomi, M.Cs.',
            ])
            ->assertRedirect(route('admin.dosen.index'))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseHas('dosens', ['id' => $dosen->id, 'nama' => 'Dr. Muhamad Radzi Rathomi, M.Cs.']);
    }

    public function test_prodi_import_dosen_checks_kode_first_then_nama_and_skips_duplicates(): void
    {
        $env = $this->seedProdiEnvironment();

        Dosen::create([
            'inisial' => 'BS',
            'nama' => 'Dr. Budi Santoso, M.Kom',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        Dosen::create([
            'inisial' => 'NH',
            'nama' => 'Nurul Hayaty',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        // 1. Preview: cek kode dosen dulu, lalu cek nama dosen (case & spasi dinormalisasi)
        $csv = "kode_dosen,nama_dosen\n";
        $csv .= "BS,\"Dr. Budi Santoso, M.Kom\"\n";          // kode & nama sama persis -> duplikat (skip)
        $csv .= "NH,\"Dr. Nurul Hayaty, M.Kom\"\n";         // kode sama, nama beda -> update
        $csv .= "BDS,\"  dr. budi   santoso, m.kom \"\n";   // kode beda, nama sama dengan BS -> duplikat (skip)
        $csv .= "SA,Siti Aminah\n";                         // baru -> akan ditambahkan
        $csv .= "SA2,siti aminah\n";                        // duplikat nama dalam file yang sama -> duplikat (skip)

        $previewRes = $this->actingAs($env['userTI'])
            ->post(route('admin.dosen.preview-import'), [
                'file' => UploadedFile::fake()->createWithContent('dosen_prodi.csv', $csv),
            ]);

        $previewRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.items.0.status', 'duplikat')
            ->assertJsonPath('data.items.1.status', 'update')
            ->assertJsonPath('data.items.2.status', 'duplikat')
            ->assertJsonPath('data.items.3.status', 'baru')
            ->assertJsonPath('data.items.4.status', 'duplikat');

        // 2. Import langsung: hanya SA yang ditambahkan dan NH yang diperbarui; BDS & SA2 tidak dimasukkan lagi
        $importRes = $this->actingAs($env['userTI'])
            ->post(route('admin.dosen.import'), [
                'file' => UploadedFile::fake()->createWithContent('dosen_prodi.csv', $csv),
            ]);

        $importRes->assertRedirect(route('admin.dosen.index'))
            ->assertSessionHas('flash_success');

        $this->assertSame(3, Dosen::count());
        $this->assertDatabaseHas('dosens', ['inisial' => 'BS', 'nama' => 'Dr. Budi Santoso, M.Kom']);
        $this->assertDatabaseHas('dosens', ['inisial' => 'NH', 'nama' => 'Dr. Nurul Hayaty, M.Kom']);
        $this->assertDatabaseHas('dosens', ['inisial' => 'SA', 'nama' => 'Siti Aminah']);
        $this->assertDatabaseMissing('dosens', ['inisial' => 'BDS']);
        $this->assertDatabaseMissing('dosens', ['inisial' => 'SA2']);

        // 3. Pastikan jika update kode NH mencoba memakai nama dosen lain yang sudah ada (Siti Aminah), tetap ditolak/dilewati
        $csvConflict = "kode_dosen,nama_dosen\nNH,Siti Aminah\n";
        $this->actingAs($env['userTI'])
            ->post(route('admin.dosen.import'), [
                'file' => UploadedFile::fake()->createWithContent('dosen_conflict.csv', $csvConflict),
            ])
            ->assertRedirect(route('admin.dosen.index'));

        $this->assertDatabaseHas('dosens', ['inisial' => 'NH', 'nama' => 'Dr. Nurul Hayaty, M.Kom']);
        $this->assertSame(1, Dosen::where('nama', 'Siti Aminah')->count());
    }

    public function test_prodi_courses_crud_tim_dosen_import_and_isolation(): void
    {
        $env = $this->seedProdiEnvironment();

        $dosenKetua = Dosen::create([
            'inisial' => 'BS',
            'nama' => 'Dr. Budi Santoso, M.Kom',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);
        $dosenAnggota = Dosen::create([
            'inisial' => 'SA',
            'nama' => 'Siti Aminah, M.Kom',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        // 1. Halaman Mata Kuliah Prodi menampilkan tombol & kolom setara MKWU
        $this->actingAs($env['userTI'])
            ->get(route('prodi.courses.index'))
            ->assertOk()
            ->assertSee('Template MK')
            ->assertSee('Import MK')
            ->assertSee('Import Tim Dosen')
            ->assertSee('Tambah MK Prodi');

        // 2. Tambah MK Prodi TI
        $this->actingAs($env['userTI'])
            ->post(route('prodi.courses.store'), [
                'code' => 'INF1101',
                'name' => 'Algoritma Pemrograman',
                'sks' => 3,
                'semester' => 1,
                'kelas' => 'A',
                'kapasitas_per_kelas' => 40,
                'type' => 'PRACTICUM',
                'tipe' => 'Wajib',
                'status' => 'ACTIVE',
            ])
            ->assertRedirect(route('prodi.courses.index'))
            ->assertSessionHas('flash_success');

        $mk = MataKuliahDetail::where('kode_mk', 'INF1101')->firstOrFail();
        $this->assertSame('Teknik Informatika', $mk->prodi);
        $this->assertTrue((bool) $mk->butuh_lab);

        // 3. Import Tim Dosen berdasarkan Nama MK + Kelas & Kode Dosen
        $csv = "nama_mk,kelas,dosen_ketua,dosen_anggota_1\nAlgoritma Pemrograman,A,BS,SA\n";
        $file = UploadedFile::fake()->createWithContent('tim_dosen_prodi.csv', $csv);

        $this->actingAs($env['userTI'])
            ->post(route('prodi.courses.tim-dosen.preview'), ['file' => $file])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.cocok', 1)
            ->assertJsonPath('data.items.0.dosen_ketua_nama', 'Dr. Budi Santoso, M.Kom');

        $fileImport = UploadedFile::fake()->createWithContent('tim_dosen_prodi.csv', $csv);
        $this->actingAs($env['userTI'])
            ->post(route('prodi.courses.tim-dosen.import'), ['file' => $fileImport])
            ->assertRedirect(route('prodi.courses.index'))
            ->assertSessionHas('flash_success');

        $mk->refresh();
        $this->assertSame($dosenKetua->id, $mk->dosen_ketua_id);
        $this->assertSame($dosenAnggota->id, $mk->dosen_anggota_id);

        // 4. Toggle status ACTIVE <-> INACTIVE
        $this->actingAs($env['userTI'])
            ->post(route('prodi.courses.toggle-status', $mk))
            ->assertRedirect(route('prodi.courses.index'));
        $this->assertFalse((bool) $mk->fresh()->is_active);

        // 5. Isolasi: Prodi TE dilarang mengubah / menghapus MK milik Prodi TI
        $this->actingAs($env['userTE'])
            ->put(route('prodi.courses.update', $mk), [
                'code' => 'INF1101',
                'name' => 'Dibajak TE',
                'sks' => 3,
                'semester' => 1,
                'type' => 'THEORY',
            ])
            ->assertForbidden();

        $this->actingAs($env['userTE'])
            ->delete(route('prodi.courses.destroy', $mk))
            ->assertForbidden();

        // 6. Prodi TI bisa mengedit & menghapus MK miliknya sendiri
        $this->actingAs($env['userTI'])
            ->put(route('prodi.courses.update', $mk), [
                'code' => 'INF1101',
                'name' => 'Algoritma & Pemrograman',
                'sks' => 4,
                'semester' => 1,
                'kelas' => 'A',
                'kapasitas_per_kelas' => 45,
                'type' => 'THEORY',
                'tipe' => 'Wajib',
                'status' => 'ACTIVE',
            ])
            ->assertRedirect(route('prodi.courses.index'))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'id' => $mk->id,
            'nama_mk' => 'Algoritma & Pemrograman',
            'sks' => 4,
            'kapasitas_per_kelas' => 45,
        ]);
    }

    public function test_prodi_scheduling_manual_auto_generate_and_isolation(): void
    {
        $env = $this->seedProdiEnvironment();

        $dosen = Dosen::create([
            'inisial' => 'BS',
            'nama' => 'Dr. Budi Santoso, M.Kom',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        $ruangan = Ruangan::create([
            'kode' => 'R01-TI',
            'nama' => 'Ruang Kelas 01 TI',
            'tipe' => 'Ruang Kelas',
            'prodi' => 'Teknik Informatika',
            'kapasitas' => 50,
            'is_active' => true,
        ]);

        // Buat 2 MK Prodi TI semester ganjil (1 untuk manual, 1 untuk auto-generate)
        $this->actingAs($env['userTI'])->post(route('prodi.courses.store'), [
            'code' => 'INF101',
            'name' => 'Pemrograman Dasar',
            'sks' => 3,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 40,
            'type' => 'THEORY',
            'tipe' => 'Wajib',
            'status' => 'ACTIVE',
            'dosen_ketua_id' => $dosen->id,
        ]);

        $this->actingAs($env['userTI'])->post(route('prodi.courses.store'), [
            'code' => 'INF301',
            'name' => 'Basis Data',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 40,
            'type' => 'THEORY',
            'tipe' => 'Wajib',
            'status' => 'ACTIVE',
            'dosen_ketua_id' => $dosen->id,
        ]);

        $mkManual = MataKuliahDetail::where('kode_mk', 'INF101')->firstOrFail();

        // 1. Input Penjadwalan Manual oleh Prodi TI
        $this->actingAs($env['userTI'])
            ->post(route('prodi.penjadwalan.manual.store'), [
                'mata_kuliah_detail_id' => $mkManual->id,
                'hari' => 'Senin',
                'jam_mulai' => '07:30',
                'jam_selesai' => '10:00',
                'ruangan_id' => $ruangan->id,
            ])
            ->assertRedirect(route('prodi.penjadwalan'))
            ->assertSessionHas('flash_success');

        $jadwalManual = Jadwal::where('is_manual', true)->firstOrFail();

        // MK yang sudah terjadwal tidak lagi muncul di dropdown input manual
        $responseAfterManual = $this->actingAs($env['userTI'])
            ->get(route('prodi.penjadwalan'))
            ->assertOk();
        $availableCourses = $responseAfterManual->viewData('availableCourses');
        $this->assertFalse($availableCourses->contains('id', $mkManual->id));

        // 2. Generate Otomatis Prodi TI (Tahun Pelajaran + Ganjil 1,3,5,7)
        $this->actingAs($env['userTI'])
            ->post(route('prodi.penjadwalan.generate'), [
                'tahun_ajaran' => '2025/2026',
                'semester_mode' => 'ganjil',
                'hari' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
                'jam_mulai' => ['07:30', '10:00', '13:00'],
            ])
            ->assertRedirect(route('prodi.penjadwalan'))
            ->assertSessionHas('flash_success');

        $this->actingAs($env['userTI'])
            ->get(route('prodi.penjadwalan'))
            ->assertOk()
            ->assertSee('id="tabBtnGenerator"', false)
            ->assertSee('id="tabBtnJadwal"', false)
            ->assertSee('Halaman Semester:')
            ->assertSee('Jadwal Kuliah 2025/2026 Ganjil')
            ->assertSee('Pemrograman Dasar')
            ->assertSee('Basis Data');

        // 3. Isolasi: Prodi TE dilarang mengubah / menghapus jadwal milik Prodi TI
        $this->actingAs($env['userTE'])
            ->put(route('prodi.penjadwalan.update', $jadwalManual), [
                'hari' => 'Selasa',
                'jam_mulai' => '10:00',
                'jam_selesai' => '12:30',
                'ruangan_id' => $ruangan->id,
            ])
            ->assertForbidden();

        $this->actingAs($env['userTE'])
            ->delete(route('prodi.penjadwalan.destroy-single', $jadwalManual))
            ->assertForbidden();

        // 4. Reset Jadwal Otomatis mempertahankan jadwal manual
        $this->actingAs($env['userTI'])
            ->delete(route('prodi.penjadwalan.destroy-all'))
            ->assertRedirect(route('prodi.penjadwalan'))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseHas('jadwals', ['id' => $jadwalManual->id, 'is_manual' => true]);
        $this->assertSame(0, Jadwal::where('is_manual', false)->count());
    }

    public function test_prodi_scheduling_strictly_uses_only_allocated_rooms_and_laboratories(): void
    {
        $env = $this->seedProdiEnvironment();

        // 1. Seed ruangan/lab lama (bukan milik TI) + ruangan milik Prodi TE
        $legacyRoom = Ruangan::create([
            'kode' => 'LEGACY-01',
            'nama' => 'Ruang Lama Kampus',
            'tipe' => 'Ruang Kelas',
            'kapasitas' => 100,
            'is_active' => true,
        ]);
        Ruangan::create([
            'kode' => 'LEGACY-LAB',
            'nama' => 'Lab Lama Kampus',
            'tipe' => 'Lab',
            'kapasitas' => 100,
            'is_active' => true,
        ]);

        $roomTI = Room::create([
            'faculty_id' => $env['fakultas']->id,
            'code' => 'R-TI-01',
            'name' => 'Ruang Khusus TI 01',
            'capacity' => 45,
            'type' => 'CLASSROOM',
            'status' => 'ACTIVE',
        ]);
        $roomTE = Room::create([
            'faculty_id' => $env['fakultas']->id,
            'code' => 'R-TE-01',
            'name' => 'Ruang Khusus TE 01',
            'capacity' => 45,
            'type' => 'CLASSROOM',
            'status' => 'ACTIVE',
        ]);

        $labTI = Laboratory::create([
            'faculty_id' => $env['fakultas']->id,
            'name' => 'Lab Khusus TI 01',
            'lab_type' => 'Komputer',
            'capacity' => 40,
            'status' => 'ACTIVE',
        ]);
        $labTE = Laboratory::create([
            'faculty_id' => $env['fakultas']->id,
            'name' => 'Lab Khusus TE 01',
            'lab_type' => 'Elektro',
            'capacity' => 40,
            'status' => 'ACTIVE',
        ]);

        // Prodi TI klaim roomTI & labTI; Prodi TE klaim roomTE & labTE
        $this->actingAs($env['userTI'])->post(route('prodi.resources.rooms.claim', $roomTI))->assertRedirect();
        $this->actingAs($env['userTI'])->post(route('prodi.resources.labs.claim', $labTI))->assertRedirect();
        $this->actingAs($env['userTE'])->post(route('prodi.resources.rooms.claim', $roomTE))->assertRedirect();
        $this->actingAs($env['userTE'])->post(route('prodi.resources.labs.claim', $labTE))->assertRedirect();

        $dosen = Dosen::create([
            'inisial' => 'TI1',
            'nama' => 'Dosen Informatika 1',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        // 1 MK Teori + 1 MK Praktikum milik Prodi TI
        $this->actingAs($env['userTI'])->post(route('prodi.courses.store'), [
            'code' => 'INF201',
            'name' => 'Matematika Diskrit',
            'sks' => 3,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 40,
            'type' => 'THEORY',
            'tipe' => 'Wajib',
            'status' => 'ACTIVE',
            'dosen_ketua_id' => $dosen->id,
        ]);
        $this->actingAs($env['userTI'])->post(route('prodi.courses.store'), [
            'code' => 'INF202',
            'name' => 'Praktikum Pemrograman',
            'sks' => 3,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 35,
            'type' => 'PRACTICUM',
            'tipe' => 'Wajib',
            'status' => 'ACTIVE',
            'dosen_ketua_id' => $dosen->id,
        ]);

        // Dropdown penjadwalan TI HANYA menampilkan ruangan & lab yang dialokasikan ke TI
        $page = $this->actingAs($env['userTI'])->get(route('prodi.penjadwalan'))->assertOk();
        $dropdownNames = $page->viewData('allRooms')->pluck('nama')->all();
        $this->assertContains('Ruang Khusus TI 01', $dropdownNames);
        $this->assertContains('Lab Khusus TI 01', $dropdownNames);
        $this->assertNotContains('Ruang Lama Kampus', $dropdownNames);
        $this->assertNotContains('Ruang Khusus TE 01', $dropdownNames);
        $this->assertNotContains('Lab Khusus TE 01', $dropdownNames);

        // Input manual memakai ruangan yang BUKAN milik TI harus ditolak
        $mkTeori = MataKuliahDetail::where('kode_mk', 'INF201')->firstOrFail();
        $this->actingAs($env['userTI'])
            ->post(route('prodi.penjadwalan.manual.store'), [
                'mata_kuliah_detail_id' => $mkTeori->id,
                'hari' => 'Senin',
                'jam_mulai' => '07:30',
                'jam_selesai' => '10:00',
                'ruangan_id' => $legacyRoom->id,
            ])
            ->assertSessionHas('flash_error');

        // Generate otomatis Prodi TI HARUS menggunakan Ruang Khusus TI 01 (teori) & Lab Khusus TI 01 (praktikum)
        $this->actingAs($env['userTI'])
            ->post(route('prodi.penjadwalan.generate'), [
                'tahun_ajaran' => '2025/2026',
                'semester_mode' => 'ganjil',
                'hari' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
                'jam_mulai' => ['07:30', '10:00', '13:00'],
            ])
            ->assertRedirect(route('prodi.penjadwalan'))
            ->assertSessionHas('flash_success');

        $jadwals = Jadwal::with(['rombel.mataKuliah', 'ruangan'])->where('is_active', true)->get();
        $this->assertCount(2, $jadwals);

        $jadwalTeori = $jadwals->first(fn ($j) => $j->rombel->mataKuliah->kode_mk === 'INF201');
        $jadwalLab = $jadwals->first(fn ($j) => $j->rombel->mataKuliah->kode_mk === 'INF202');

        $this->assertSame('Ruang Khusus TI 01', $jadwalTeori?->ruangan?->nama);
        $this->assertSame('Lab Khusus TI 01', $jadwalLab?->ruangan?->nama);
    }

    public function test_generate_displays_specific_failure_reasons_when_courses_cannot_be_scheduled(): void
    {
        $env = $this->seedProdiEnvironment();

        // Alokasikan hanya 1 Ruang Kelas untuk TI (TANPA Laboratorium)
        $roomTI = Room::create([
            'faculty_id' => $env['fakultas']->id,
            'code' => 'TI-F1',
            'name' => 'Ruang TI Satu',
            'capacity' => 45,
            'status' => 'ACTIVE',
        ]);
        StudyProgramRoom::create([
            'study_program_id' => $env['prodiTI']->id,
            'room_id' => $roomTI->id,
        ]);

        $dosen = Dosen::create([
            'nama' => 'Dr. Andi Wijaya',
            'inisial' => 'AWJ',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        // 1. MK Teori normal (berhasil menempati satu-satunya slot Senin 07:30)
        $this->actingAs($env['userTI'])->post(route('prodi.courses.store'), [
            'code' => 'INF301',
            'name' => 'Algoritma Lanjut',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 40,
            'type' => 'THEORY',
            'tipe' => 'Wajib',
            'status' => 'ACTIVE',
            'dosen_ketua_id' => $dosen->id,
        ]);

        // 2. MK Teori kedua di semester & kelas yang sama -> gagal karena Jam / Slot Kuliah Habis
        $this->actingAs($env['userTI'])->post(route('prodi.courses.store'), [
            'code' => 'INF302',
            'name' => 'Struktur Data Lanjut',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 40,
            'type' => 'THEORY',
            'tipe' => 'Wajib',
            'status' => 'ACTIVE',
            'dosen_ketua_id' => $dosen->id,
        ]);

        // 3. MK Praktikum butuh Lab -> gagal karena Laboratorium Belum Dialokasikan
        $this->actingAs($env['userTI'])->post(route('prodi.courses.store'), [
            'code' => 'INF303',
            'name' => 'Praktikum Jaringan',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'B',
            'kapasitas_per_kelas' => 30,
            'type' => 'PRACTICUM',
            'tipe' => 'Wajib',
            'status' => 'ACTIVE',
            'dosen_ketua_id' => $dosen->id,
        ]);

        // 4. MK Pilihan tanpa Dosen Ketua -> gagal karena Dosen Ketua Belum Diatur
        $this->actingAs($env['userTI'])->post(route('prodi.courses.store'), [
            'code' => 'INF304',
            'name' => 'Kecerdasan Buatan (Pilihan)',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 35,
            'type' => 'THEORY',
            'tipe' => 'Pilihan',
            'status' => 'ACTIVE',
            'dosen_ketua_id' => null,
        ]);

        // Generate hanya dengan 1 hari & 1 jam mulai
        $this->actingAs($env['userTI'])
            ->post(route('prodi.penjadwalan.generate'), [
                'tahun_ajaran' => '2025/2026',
                'semester_mode' => 'ganjil',
                'hari' => ['Senin'],
                'jam_mulai' => ['07:30'],
            ])
            ->assertRedirect(route('prodi.penjadwalan'))
            ->assertSessionHas('flash_success');

        $page = $this->actingAs($env['userTI'])->get(route('prodi.penjadwalan', ['tab' => 'log']))->assertOk();
        $page->assertSee('id="tabBtnLog"', false);
        $page->assertSee('id="panel-log" style="display:block;"', false);
        $page->assertSee('generateFailureReportBox', false);
        $page->assertSee('Laboratorium Belum Dialokasikan');
        $page->assertSee('Dosen Ketua Belum Diatur');
        $page->assertSee('Jam / Slot Kuliah Habis');
        $page->assertSee('Praktikum Jaringan');
        $page->assertSee('Kecerdasan Buatan (Pilihan)');
        $page->assertSee('Struktur Data Lanjut');
    }

    public function test_prodi_penjadwalan_groups_parallel_classes_into_single_card_with_comparison_modal(): void
    {
        $env = $this->seedProdiEnvironment();

        $mk = MataKuliahDetail::create([
            'kode_mk' => 'INF110',
            'nama_mk' => 'Algoritma & Pemrograman',
            'sks' => 3,
            'semester' => 1,
            'kelas' => 'A,B,C',
            'jumlah_kelas' => 3,
            'kapasitas_per_kelas' => 40,
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $dosen1 = Dosen::create(['inisial' => 'D1', 'nama' => 'Dr. Andi', 'jabatan' => 'Ketua', 'prodi' => 'Teknik Informatika', 'is_active' => true]);
        $dosen2 = Dosen::create(['inisial' => 'D2', 'nama' => 'Dr. Budi', 'jabatan' => 'Ketua', 'prodi' => 'Teknik Informatika', 'is_active' => true]);
        $r1 = Ruangan::create(['kode' => 'R-TI-A', 'nama' => 'Lab TI 1', 'tipe' => 'Lab', 'kapasitas' => 40, 'is_active' => true]);
        $r2 = Ruangan::create(['kode' => 'R-TI-B', 'nama' => 'Lab TI 2', 'tipe' => 'Lab', 'kapasitas' => 40, 'is_active' => true]);

        foreach (['A', 'B', 'C'] as $idx => $huruf) {
            $rombel = Rombel::create([
                'mata_kuliah_detail_id' => $mk->id,
                'kode_rombel' => "INF110-{$huruf}",
                'nomor_rombel' => $idx + 1,
                'kelas' => $huruf,
                'kapasitas' => 40,
                'ruangan_id' => $idx % 2 === 0 ? $r1->id : $r2->id,
                'hari' => 'Senin',
                'jam_mulai' => $idx < 2 ? '07:30' : '10:00',
                'jam_selesai' => $idx < 2 ? '10:00' : '12:30',
                'dosen_pengampu_id' => $idx % 2 === 0 ? $dosen1->id : $dosen2->id,
                'is_active' => true,
                'is_manual' => false,
            ]);

            Jadwal::create([
                'rombel_id' => $rombel->id,
                'ruangan_id' => $idx % 2 === 0 ? $r1->id : $r2->id,
                'dosen_id' => $idx % 2 === 0 ? $dosen1->id : $dosen2->id,
                'hari' => 'Senin',
                'jam_mulai' => $idx < 2 ? '07:30' : '10:00',
                'jam_selesai' => $idx < 2 ? '10:00' : '12:30',
                'is_active' => true,
                'is_manual' => false,
            ]);
        }

        $res = $this->actingAs($env['userTI'])
            ->get(route('prodi.penjadwalan', ['tab' => 'jadwal', 'sem' => 1]))
            ->assertOk();

        $this->assertSame(1, substr_count($res->getContent(), 'Algoritma &amp; Pemrograman - 3 SKS'));
        $res->assertSee('3 Kelas (A, B, C)');
        $res->assertSee('modalGroupedClass');
        $res->assertSee('groupedDiffSummary');
        $res->assertSee('data-group-payload');
    }

    public function test_schedule_board_and_grouped_modal_sort_by_jam_mulai_not_by_kelas(): void
    {
        $env = $this->seedProdiEnvironment();

        $mk = MataKuliahDetail::create([
            'kode_mk' => 'INF210',
            'nama_mk' => 'Matematika Diskrit',
            'sks' => 3,
            'semester' => 1,
            'kelas' => 'A,B,C',
            'jumlah_kelas' => 3,
            'kapasitas_per_kelas' => 40,
            'tipe' => 'Wajib',
            'kategori' => 'MK Prodi',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $fadil = Dosen::create(['inisial' => 'FDL', 'nama' => 'Fadil', 'jabatan' => 'Ketua', 'prodi' => 'Teknik Informatika', 'is_active' => true]);
        $marteleli = Dosen::create(['inisial' => 'MRT', 'nama' => 'Marteleli', 'jabatan' => 'Ketua', 'prodi' => 'Teknik Informatika', 'is_active' => true]);
        $ruang = Ruangan::create(['kode' => 'R-TI-01', 'nama' => 'Ruang TI 1', 'tipe' => 'Ruang Kelas', 'kapasitas' => 45, 'is_active' => true]);

        // Kelas A (07:30 Fadil), Kelas B (13:00 Marteleli), Kelas C (10:00 Fadil)
        $slots = [
            'A' => ['no' => 1, 'mulai' => '07:30', 'selesai' => '10:00', 'dosen' => $fadil->id],
            'B' => ['no' => 2, 'mulai' => '13:00', 'selesai' => '15:30', 'dosen' => $marteleli->id],
            'C' => ['no' => 3, 'mulai' => '10:00', 'selesai' => '12:30', 'dosen' => $fadil->id],
        ];

        foreach ($slots as $huruf => $cfg) {
            $rombel = Rombel::create([
                'mata_kuliah_detail_id' => $mk->id,
                'kode_rombel' => "INF210-{$huruf}",
                'nomor_rombel' => $cfg['no'],
                'kelas' => $huruf,
                'kapasitas' => 40,
                'ruangan_id' => $ruang->id,
                'hari' => 'Selasa',
                'jam_mulai' => $cfg['mulai'],
                'jam_selesai' => $cfg['selesai'],
                'dosen_pengampu_id' => $cfg['dosen'],
                'is_active' => true,
                'is_manual' => false,
            ]);

            Jadwal::create([
                'rombel_id' => $rombel->id,
                'ruangan_id' => $ruang->id,
                'dosen_id' => $cfg['dosen'],
                'hari' => 'Selasa',
                'jam_mulai' => $cfg['mulai'],
                'jam_selesai' => $cfg['selesai'],
                'is_active' => true,
                'is_manual' => false,
            ]);
        }

        $res = $this->actingAs($env['userTI'])
            ->get(route('prodi.penjadwalan', ['tab' => 'jadwal', 'sem' => 1]))
            ->assertOk();

        // Urutan kelas mengikuti urutan jam: A (07:30), C (10:00), B (13:00)
        $res->assertSee('3 Kelas (A, C, B)');

        preg_match('/data-group-payload="([^"]+)"/', $res->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $payload = json_decode(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'), true);

        $this->assertSame(['07:30', '10:00', '13:00'], array_column($payload['classes'], 'jam_mulai'));
        $this->assertSame(['A', 'C', 'B'], array_column($payload['classes'], 'kelas'));

        // Pastikan Mode Tabel pada Prodi menampilkan toggle mode dan baris terpisah terurut jam tanpa row-click
        $resTable = $this->actingAs($env['userTI'])
            ->get(route('prodi.penjadwalan', ['tab' => 'jadwal', 'sem' => 1, 'view' => 'table']))
            ->assertOk()
            ->assertSee('btnViewModeCard')
            ->assertSee('btnViewModeTable')
            ->assertSee('Mode Kartu')
            ->assertSee('Mode Tabel')
            ->assertSee('schedule-day-table-card')
            ->assertDontSee('<tr class="schedule-table-row" onclick=', false);

        $htmlTable = $resTable->getContent();
        $pos0730 = strpos($htmlTable, '07:30 - 10:00');
        $pos1000 = strpos($htmlTable, '10:00 - 12:30');
        $pos1300 = strpos($htmlTable, '13:00 - 15:30');
        $this->assertNotFalse($pos0730);
        $this->assertNotFalse($pos1000);
        $this->assertNotFalse($pos1300);
        $this->assertTrue($pos0730 < $pos1000 && $pos1000 < $pos1300);
    }

    public function test_prodi_penjadwalan_filter_kelas_dropdown_and_search_by_mk_or_dosen(): void
    {
        $env = $this->seedProdiEnvironment();

        $dosenA = Dosen::create([
            'inisial' => 'MRR',
            'nama' => 'Muhamad Radzi Rathomi',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);
        $dosenB = Dosen::create([
            'inisial' => 'NHT',
            'nama' => 'Nurul Hayaty',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        $room = Ruangan::create([
            'faculty_id' => $env['fakultas']->id,
            'kode' => 'R-FLT-01',
            'nama' => 'Ruang Filter 01',
            'tipe' => 'Ruang Kelas',
            'kapasitas' => 45,
            'is_active' => true,
        ]);

        $mkA = MataKuliahDetail::create([
            'faculty_id' => $env['fakultas']->id,
            'kode_mk' => 'INF710-A',
            'nama_mk' => 'Kecerdasan Buatan',
            'sks' => 3,
            'semester' => 5,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'dosen_ketua_id' => $dosenA->id,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $mkB = MataKuliahDetail::create([
            'faculty_id' => $env['fakultas']->id,
            'kode_mk' => 'INF710-B',
            'nama_mk' => 'Kecerdasan Buatan',
            'sks' => 3,
            'semester' => 5,
            'kelas' => 'B',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'dosen_ketua_id' => $dosenB->id,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $mkC = MataKuliahDetail::create([
            'faculty_id' => $env['fakultas']->id,
            'kode_mk' => 'INF720-C',
            'nama_mk' => 'Jaringan Syaraf Tiruan',
            'sks' => 2,
            'semester' => 5,
            'kelas' => 'C',
            'tipe' => 'Pilihan',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'dosen_ketua_id' => $dosenA->id,
            'dosen_anggota_id' => $dosenB->id,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        foreach ([
            [$mkA, 'A', $dosenA->id, null, 'Senin', '07:30', '10:00'],
            [$mkB, 'B', $dosenB->id, null, 'Selasa', '07:30', '10:00'],
            [$mkC, 'C', $dosenA->id, $dosenB->id, 'Rabu', '10:00', '11:40'],
        ] as [$mk, $kls, $ketuaId, $anggotaId, $hari, $mulai, $selesai]) {
            $rombel = Rombel::create([
                'mata_kuliah_detail_id' => $mk->id,
                'kode_rombel' => $mk->kode_mk,
                'nomor_rombel' => 1,
                'kelas' => $kls,
                'kapasitas' => 40,
                'ruangan_id' => $room->id,
                'hari' => $hari,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'dosen_pengampu_id' => $ketuaId,
                'dosen_anggota_1_id' => $anggotaId,
                'is_active' => true,
            ]);
            Jadwal::create([
                'rombel_id' => $rombel->id,
                'ruangan_id' => $room->id,
                'dosen_id' => $ketuaId,
                'dosen_anggota_1_id' => $anggotaId,
                'hari' => $hari,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'is_active' => true,
            ]);
        }

        // 1. Dropdown kelas hanya memuat kelas yang tersedia pada jadwal terbentuk (A, B, C)
        $indexRes = $this->actingAs($env['userTI'])
            ->get(route('prodi.penjadwalan', ['tab' => 'jadwal']))
            ->assertOk();
        $this->assertSame(['A', 'B', 'C'], $indexRes->viewData('availableKelas')->all());

        // 2. Filter kelas = B hanya menampilkan Kelas B
        $filterKelasRes = $this->actingAs($env['userTI'])
            ->get(route('prodi.penjadwalan', ['tab' => 'jadwal', 'kelas' => 'B']))
            ->assertOk();
        $this->assertCount(1, $filterKelasRes->viewData('jadwals'));
        $this->assertSame('INF710-B', $filterKelasRes->viewData('jadwals')->first()->rombel->mataKuliah->kode_mk);
        $this->assertSame(['A', 'B', 'C'], $filterKelasRes->viewData('availableKelas')->all());

        // 3. Search berdasarkan nama dosen (juga mencocokkan anggota)
        $searchNamaDosen = $this->actingAs($env['userTI'])
            ->get(route('prodi.penjadwalan', ['tab' => 'jadwal', 'q' => 'Nurul Hayaty']))
            ->assertOk();
        $this->assertEqualsCanonicalizing(
            ['INF710-B', 'INF720-C'],
            $searchNamaDosen->viewData('jadwals')->pluck('rombel.mataKuliah.kode_mk')->all()
        );

        // 4. Search berdasarkan kode dosen (inisial) & kode MK
        $searchKodeDosen = $this->actingAs($env['userTI'])
            ->get(route('prodi.penjadwalan', ['tab' => 'jadwal', 'q' => 'MRR']))
            ->assertOk();
        $this->assertEqualsCanonicalizing(
            ['INF710-A', 'INF720-C'],
            $searchKodeDosen->viewData('jadwals')->pluck('rombel.mataKuliah.kode_mk')->all()
        );

        $searchKodeMk = $this->actingAs($env['userTI'])
            ->get(route('prodi.penjadwalan', ['tab' => 'jadwal', 'q' => 'INF720']))
            ->assertOk();
        $this->assertSame(['INF720-C'], $searchKodeMk->viewData('jadwals')->pluck('rombel.mataKuliah.kode_mk')->all());
    }
}
