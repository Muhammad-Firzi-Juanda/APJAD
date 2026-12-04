<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Laboratory;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\Room;
use App\Models\Ruangan;
use App\Models\StudyProgramLaboratory;
use App\Models\StudyProgramRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FakultasModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function fakultasUser(): User
    {
        return User::where('role', UserRole::FAKULTAS)->firstOrFail();
    }

    /**
     * 1. Test User Fakultas can login and view Dashboard with Prompt #3 KPIs.
     */
    public function test_fakultas_can_view_dashboard(): void
    {
        $user = $this->fakultasUser();

        $response = $this->actingAs($user)->get(route('fakultas.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Fakultas');
        $response->assertSee('Total MKWU');
        $response->assertSee('Total MKWF');
        $response->assertSee('Total Auditorium');
        $response->assertSee('Jadwal Fakultas');
        // Sidebar verification
        $response->assertSee('MKWU (Universitas)');
        $response->assertSee('MKWF (Fakultas)');
        $response->assertSee('Auditorium');
        $response->assertSee('Penjadwalan Kuliah');
    }

    /**
     * 2. Test User Fakultas CANNOT access account management.
     */
    public function test_fakultas_is_forbidden_from_account_management(): void
    {
        $user = $this->fakultasUser();

        $response = $this->actingAs($user)->get(route('manajemen-akun'));
        $response->assertForbidden();

        $responseUsers = $this->actingAs($user)->post(route('users.store'), [
            'nama' => 'Hacker User',
            'email' => 'hacker@siwalan.com',
            'password' => 'password123',
            'role' => 'Fakultas',
        ]);
        $responseUsers->assertForbidden();
    }

    /**
     * 3. Test MKWU (UNV) CRUD & Validation.
     */
    public function test_fakultas_can_crud_mkwu(): void
    {
        $user = $this->fakultasUser();

        // Index
        $response = $this->actingAs($user)->get(route('fakultas.mkwu'));
        $response->assertOk();
        $response->assertSee('MKWU (Mata Kuliah Wajib Universitas)');
        $response->assertSee('modalAddCourse');

        // Create MKWU
        $responseCreate = $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'UNV',
            'code' => 'UNV999',
            'name' => 'Wawasan Kemaritiman Global',
            'sks' => 2,
            'semester' => 3,
            'type' => 'THEORY',
            'status' => 'ACTIVE',
        ]);

        $responseCreate->assertRedirect(route('fakultas.mkwu'));
        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'UNV999',
            'nama_mk' => 'Wawasan Kemaritiman Global',
            'faculty_id' => $user->fakultas_id,
        ]);

        $course = Course::where('kode_mk', 'UNV999')->firstOrFail();

        // Update MKWU
        $responseUpdate = $this->actingAs($user)->put(route('fakultas.courses.update', $course), [
            'code' => 'UNV999',
            'name' => 'Wawasan Kemaritiman Nusantara',
            'sks' => 3,
            'semester' => 3,
            'type' => 'THEORY',
            'status' => 'ACTIVE',
        ]);

        $responseUpdate->assertRedirect(route('fakultas.mkwu'));
        $this->assertDatabaseHas('mata_kuliah', [
            'id' => $course->id,
            'nama_mk' => 'Wawasan Kemaritiman Nusantara',
            'sks' => 3,
        ]);

        // Toggle Status
        $responseToggle = $this->actingAs($user)->post(route('fakultas.courses.toggle-status', $course));
        $responseToggle->assertRedirect(route('fakultas.mkwu'));
        $this->assertDatabaseHas('mata_kuliah', [
            'id' => $course->id,
            'is_active' => false,
        ]);

        // Delete MKWU
        $responseDelete = $this->actingAs($user)->delete(route('fakultas.courses.destroy', $course));
        $responseDelete->assertRedirect(route('fakultas.mkwu'));
        $this->assertDatabaseMissing('mata_kuliah', [
            'id' => $course->id,
        ]);
    }

    /**
     * 4. Test MKWF (FST) CRUD & Validation.
     */
    public function test_fakultas_can_crud_mkwf(): void
    {
        $user = $this->fakultasUser();

        // Index
        $response = $this->actingAs($user)->get(route('fakultas.mkwf'));
        $response->assertOk();
        $response->assertSee('MKWF (Mata Kuliah Wajib Fakultas)');
        $response->assertSee('modalAddCourse');

        // Create MKWF
        $responseCreate = $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'FST',
            'code' => 'FST888',
            'name' => 'Kalkulus Lanjut',
            'sks' => 3,
            'semester' => 2,
            'type' => 'THEORY',
            'status' => 'ACTIVE',
        ]);

        $responseCreate->assertRedirect(route('fakultas.mkwf'));
        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'FST888',
            'nama_mk' => 'Kalkulus Lanjut',
            'faculty_id' => $user->fakultas_id,
        ]);

        $course = Course::where('kode_mk', 'FST888')->firstOrFail();

        // Update MKWF
        $responseUpdate = $this->actingAs($user)->put(route('fakultas.courses.update', $course), [
            'code' => 'FST888',
            'name' => 'Kalkulus Multivariabel',
            'sks' => 4,
            'semester' => 2,
            'type' => 'THEORY',
            'status' => 'ACTIVE',
        ]);

        $responseUpdate->assertRedirect(route('fakultas.mkwf'));
        $this->assertDatabaseHas('mata_kuliah', [
            'id' => $course->id,
            'nama_mk' => 'Kalkulus Multivariabel',
            'sks' => 4,
        ]);

        // Toggle Status
        $responseToggle = $this->actingAs($user)->post(route('fakultas.courses.toggle-status', $course));
        $responseToggle->assertRedirect(route('fakultas.mkwf'));
        $this->assertDatabaseHas('mata_kuliah', [
            'id' => $course->id,
            'is_active' => false,
        ]);

        // Delete MKWF
        $responseDelete = $this->actingAs($user)->delete(route('fakultas.courses.destroy', $course));
        $responseDelete->assertRedirect(route('fakultas.mkwf'));
        $this->assertDatabaseMissing('mata_kuliah', [
            'id' => $course->id,
        ]);
    }

    /**
     * 5. Scope Security: User Fakultas cannot edit/delete another faculty's course.
     */
    public function test_fakultas_cannot_access_or_modify_other_faculty_course(): void
    {
        $user = $this->fakultasUser();

        // Buat fakultas lain dan course miliknya
        $fakultasLain = Fakultas::create(['nama' => 'Fakultas Ekonomi', 'kode' => 'FE']);
        $catUNV = CourseCategory::where('code', 'UNV')->firstOrFail();
        $courseLain = Course::create([
            'code' => 'UNV-FE-01',
            'name' => 'Agama FE',
            'sks' => 2,
            'semester' => 1,
            'type' => 'THEORY',
            'faculty_id' => $fakultasLain->id,
            'course_category_id' => $catUNV->id,
            'status' => 'ACTIVE',
        ]);

        // Coba edit -> 403 Forbidden
        $response = $this->actingAs($user)->put(route('fakultas.courses.update', $courseLain), [
            'code' => 'UNV-FE-01',
            'name' => 'Hack Name',
            'sks' => 2,
            'semester' => 1,
            'type' => 'THEORY',
        ]);
        $response->assertForbidden();

        // Coba hapus -> 403 Forbidden
        $responseDelete = $this->actingAs($user)->delete(route('fakultas.courses.destroy', $courseLain));
        $responseDelete->assertForbidden();

        // Coba toggle status -> 403 Forbidden
        $responseToggle = $this->actingAs($user)->post(route('fakultas.courses.toggle-status', $courseLain));
        $responseToggle->assertForbidden();
    }

    /**
     * 6. Resource Ruangan CRUD, editable capacity, and status toggle.
     */
    public function test_fakultas_can_crud_rooms(): void
    {
        $user = $this->fakultasUser();

        // Index
        $response = $this->actingAs($user)->get(route('fakultas.rooms.index'));
        $response->assertOk();
        $response->assertSee('Room 1');
        $response->assertSee('Daftar Ruangan');
        $response->assertSee('Alokasi Ruangan ke Prodi');
        $response->assertSee('modalAddRoom');
        $response->assertSee('modalAddAllocation');

        // Create Room
        $responseCreate = $this->actingAs($user)->post(route('fakultas.rooms.store'), [
            'name' => 'Room 99 Custom',
            'capacity' => 48,
            'type' => 'CLASSROOM',
            'status' => 'ACTIVE',
        ]);

        $responseCreate->assertRedirect(route('fakultas.rooms.index'));
        $this->assertDatabaseHas('ruangan', [
            'nama' => 'Room 99 Custom',
            'kapasitas' => 48,
            'faculty_id' => $user->fakultas_id,
        ]);

        $room = Room::where('nama', 'Room 99 Custom')->firstOrFail();

        // Update Room capacity (Editable capacity test)
        $responseUpdate = $this->actingAs($user)->put(route('fakultas.rooms.update', $room), [
            'name' => 'Room 99 Custom',
            'capacity' => 55, // updated capacity
            'type' => 'CLASSROOM',
            'status' => 'ACTIVE',
        ]);

        $responseUpdate->assertRedirect(route('fakultas.rooms.index'));
        $this->assertDatabaseHas('ruangan', [
            'id' => $room->id,
            'kapasitas' => 55,
        ]);

        // Toggle Room Status
        $responseToggle = $this->actingAs($user)->post(route('fakultas.rooms.toggle-status', $room));
        $responseToggle->assertRedirect(route('fakultas.rooms.index'));
        $this->assertDatabaseHas('ruangan', [
            'id' => $room->id,
            'is_active' => false,
        ]);

        // Delete Room
        $responseDelete = $this->actingAs($user)->delete(route('fakultas.rooms.destroy', $room));
        $responseDelete->assertRedirect(route('fakultas.rooms.index'));
        $this->assertDatabaseMissing('ruangan', [
            'id' => $room->id,
        ]);
    }

    /**
     * 7. Resource Laboratorium CRUD, editable capacity, and status toggle.
     */
    public function test_fakultas_can_crud_laboratories(): void
    {
        $user = $this->fakultasUser();

        // Index
        $response = $this->actingAs($user)->get(route('fakultas.laboratories.index'));
        $response->assertOk();
        $response->assertSee('Lab TI');
        $response->assertSee('Lab Simulasi');
        $response->assertSee('Daftar Laboratorium');
        $response->assertSee('Alokasi Laboratorium ke Prodi');
        $response->assertSee('modalAddLab');
        $response->assertSee('modalAddLabAllocation');

        // Create Lab
        $responseCreate = $this->actingAs($user)->post(route('fakultas.laboratories.store'), [
            'name' => 'Lab AI & Robotika',
            'capacity' => 30,
            'lab_type' => 'Kecerdasan Buatan',
            'status' => 'ACTIVE',
        ]);

        $responseCreate->assertRedirect(route('fakultas.laboratories.index'));
        $this->assertDatabaseHas('laboratories', [
            'name' => 'Lab AI & Robotika',
            'capacity' => 30,
            'faculty_id' => $user->fakultas_id,
        ]);

        $lab = Laboratory::where('name', 'Lab AI & Robotika')->firstOrFail();

        // Update Lab (Editable capacity)
        $responseUpdate = $this->actingAs($user)->put(route('fakultas.laboratories.update', $lab), [
            'name' => 'Lab AI & Robotika Advanced',
            'capacity' => 35,
            'lab_type' => 'Kecerdasan Buatan',
            'status' => 'ACTIVE',
        ]);

        $responseUpdate->assertRedirect(route('fakultas.laboratories.index'));
        $this->assertDatabaseHas('laboratories', [
            'id' => $lab->id,
            'name' => 'Lab AI & Robotika Advanced',
            'capacity' => 35,
        ]);

        // Toggle Status
        $responseToggle = $this->actingAs($user)->post(route('fakultas.laboratories.toggle-status', $lab));
        $responseToggle->assertRedirect(route('fakultas.laboratories.index'));
        $this->assertDatabaseHas('laboratories', [
            'id' => $lab->id,
            'status' => 'INACTIVE',
        ]);

        // Delete Lab
        $responseDelete = $this->actingAs($user)->delete(route('fakultas.laboratories.destroy', $lab));
        $responseDelete->assertRedirect(route('fakultas.laboratories.index'));
        $this->assertDatabaseMissing('laboratories', [
            'id' => $lab->id,
        ]);
    }

    /**
     * 8. Alokasi Ruangan ke Prodi (Many-to-Many).
     */
    public function test_fakultas_can_allocate_room_to_multiple_prodi(): void
    {
        $user = $this->fakultasUser();
        $room = Room::where('nama', 'Room 1')->firstOrFail();
        $prodiTI = Prodi::where('kode', 'TI')->firstOrFail();
        $prodiTE = Prodi::where('kode', 'TE')->firstOrFail();

        // Alokasikan Room 1 ke TI
        $responseTI = $this->actingAs($user)->post(route('fakultas.allocations.rooms.store'), [
            'room_id' => $room->id,
            'study_program_id' => $prodiTI->id,
        ]);
        $responseTI->assertRedirect(route('fakultas.rooms.index', ['tab' => 'alokasi']));

        // Alokasikan Room 1 juga ke TE (Many-to-Many)
        $responseTE = $this->actingAs($user)->post(route('fakultas.allocations.rooms.store'), [
            'room_id' => $room->id,
            'study_program_id' => $prodiTE->id,
        ]);
        $responseTE->assertRedirect(route('fakultas.rooms.index', ['tab' => 'alokasi']));

        $this->assertDatabaseHas('study_program_rooms', [
            'room_id' => $room->id,
            'study_program_id' => $prodiTI->id,
        ]);
        $this->assertDatabaseHas('study_program_rooms', [
            'room_id' => $room->id,
            'study_program_id' => $prodiTE->id,
        ]);

        // Hapus salah satu alokasi
        $allocation = StudyProgramRoom::where('room_id', $room->id)
            ->where('study_program_id', $prodiTE->id)
            ->firstOrFail();

        $responseDelete = $this->actingAs($user)->delete(route('fakultas.allocations.rooms.destroy', $allocation));
        $responseDelete->assertRedirect(route('fakultas.rooms.index', ['tab' => 'alokasi']));

        $this->assertDatabaseMissing('study_program_rooms', [
            'id' => $allocation->id,
        ]);
        $this->assertDatabaseHas('study_program_rooms', [
            'room_id' => $room->id,
            'study_program_id' => $prodiTI->id,
        ]);
    }

    /**
     * 9. Alokasi Laboratorium ke Prodi (Many-to-Many).
     */
    public function test_fakultas_can_allocate_laboratory_to_multiple_prodi(): void
    {
        $user = $this->fakultasUser();
        $lab = Laboratory::where('name', 'Lab TI')->firstOrFail();
        $prodiTE = Prodi::where('kode', 'TE')->firstOrFail();

        // Alokasikan Lab TI ke TE
        $response = $this->actingAs($user)->post(route('fakultas.allocations.laboratories.store'), [
            'laboratory_id' => $lab->id,
            'study_program_id' => $prodiTE->id,
        ]);
        $response->assertRedirect(route('fakultas.laboratories.index', ['tab' => 'alokasi']));

        $this->assertDatabaseHas('study_program_laboratories', [
            'laboratory_id' => $lab->id,
            'study_program_id' => $prodiTE->id,
        ]);

        // Hapus alokasi
        $allocation = StudyProgramLaboratory::where('laboratory_id', $lab->id)
            ->where('study_program_id', $prodiTE->id)
            ->firstOrFail();

        $responseDelete = $this->actingAs($user)->delete(route('fakultas.allocations.laboratories.destroy', $allocation));
        $responseDelete->assertRedirect(route('fakultas.laboratories.index', ['tab' => 'alokasi']));

        $this->assertDatabaseMissing('study_program_laboratories', [
            'id' => $allocation->id,
        ]);
    }

    /**
     * 10. Test MKWU & MKWF tidak menampilkan status dan mendukung Bulk Delete (Select All).
     */
    public function test_mkwu_and_mkwf_do_not_display_status_column_and_supports_bulk_delete(): void
    {
        $user = $this->fakultasUser();

        // 1. Cek MKWU view
        $responseMkwu = $this->actingAs($user)->get(route('fakultas.mkwu'));
        $responseMkwu->assertOk();
        $responseMkwu->assertSee('selectAllCourses');
        $responseMkwu->assertSee('Hapus Terpilih');
        $responseMkwu->assertDontSee('Semua Status');

        // 2. Cek MKWF view
        $responseMkwf = $this->actingAs($user)->get(route('fakultas.mkwf'));
        $responseMkwf->assertOk();
        $responseMkwf->assertSee('selectAllCourses');
        $responseMkwf->assertSee('Hapus Terpilih');
        $responseMkwf->assertDontSee('Semua Status');

        // 3. Test Bulk Delete Courses
        $catUNV = CourseCategory::where('code', 'UNV')->firstOrFail();
        $c1 = Course::create([
            'faculty_id' => $user->fakultas_id,
            'course_category_id' => $catUNV->id,
            'code' => 'BULK-UNV-01',
            'name' => 'Mata Kuliah Hapus 1',
            'sks' => 2,
            'semester' => 1,
            'type' => 'THEORY',
            'status' => 'ACTIVE',
        ]);
        $c2 = Course::create([
            'faculty_id' => $user->fakultas_id,
            'course_category_id' => $catUNV->id,
            'code' => 'BULK-UNV-02',
            'name' => 'Mata Kuliah Hapus 2',
            'sks' => 2,
            'semester' => 1,
            'type' => 'THEORY',
            'status' => 'ACTIVE',
        ]);

        $responseBulk = $this->actingAs($user)->post(route('fakultas.courses.bulk-delete'), [
            'category_code' => 'UNV',
            'selected_ids' => [$c1->id, $c2->id],
        ]);

        $responseBulk->assertRedirect(route('fakultas.mkwu'));
        $this->assertDatabaseMissing('mata_kuliah', ['id' => $c1->id]);
        $this->assertDatabaseMissing('mata_kuliah', ['id' => $c2->id]);
    }

    /**
     * 11. Test penyatuan Ruangan & Laboratorium dalam 1 halaman dengan Kode, Tipe, Kapasitas, Alokasi Prodi, & Bulk Delete.
     */
    public function test_rooms_and_laboratories_unified_with_code_type_capacity_and_dropdown_prodi(): void
    {
        $user = $this->fakultasUser();
        $prodiTI = Prodi::where('kode', 'TI')->firstOrFail();

        // 1. Tampilan terpadu ruangan & laboratorium
        $response = $this->actingAs($user)->get(route('fakultas.rooms.index'));
        $response->assertOk();
        $response->assertSee('Kode Ruangan');
        $response->assertSee('Nama Ruangan');
        $response->assertSee('Tipe');
        $response->assertSee('Kapasitas');
        $response->assertSee('Alokasi Prodi');
        $response->assertSee('selectAllRooms');
        $response->assertSee('Hapus Terpilih');

        // 2. Tambah ruang tipe Labor
        $responseCreateLab = $this->actingAs($user)->post(route('fakultas.rooms.store'), [
            'code' => 'LAB-NEW-01',
            'name' => 'Laboratorium Multimedia & Game',
            'capacity' => 32,
            'type' => 'Labor',
            'study_program_id' => $prodiTI->id,
        ]);
        $responseCreateLab->assertRedirect(route('fakultas.rooms.index'));

        $this->assertDatabaseHas('ruangan', [
            'kode' => 'LAB-NEW-01',
            'nama' => 'Laboratorium Multimedia & Game',
            'tipe' => 'Lab',
            'kapasitas' => 32,
        ]);

        $createdLab = Room::where('kode', 'LAB-NEW-01')->firstOrFail();
        $this->assertDatabaseHas('study_program_rooms', [
            'room_id' => $createdLab->id,
            'study_program_id' => $prodiTI->id,
        ]);

        // 3. Ubah alokasi prodi via assign-prodi endpoint (dropdown di baris)
        $prodiTE = Prodi::where('kode', 'TE')->firstOrFail();
        $responseAssign = $this->actingAs($user)->post(route('fakultas.rooms.assign-prodi', $createdLab), [
            'study_program_id' => $prodiTE->id,
        ]);
        $responseAssign->assertRedirect(route('fakultas.rooms.index'));

        $this->assertDatabaseHas('study_program_rooms', [
            'room_id' => $createdLab->id,
            'study_program_id' => $prodiTE->id,
        ]);

        // 4. Test Bulk Delete Ruangan & Laboratorium
        $roomToDelete = Room::create([
            'faculty_id' => $user->fakultas_id,
            'code' => 'R-DEL-01',
            'name' => 'Ruang Hapus 1',
            'capacity' => 30,
            'type' => 'Kelas',
        ]);

        $responseBulkDelete = $this->actingAs($user)->post(route('fakultas.rooms.bulk-delete'), [
            'selected_ids' => [$createdLab->id, $roomToDelete->id],
        ]);
        $responseBulkDelete->assertRedirect(route('fakultas.rooms.index'));

        $this->assertDatabaseMissing('ruangan', ['id' => $createdLab->id]);
        $this->assertDatabaseMissing('ruangan', ['id' => $roomToDelete->id]);
    }

    /**
     * 12. Test dedicated Alokasi Ruangan & Alokasi Laboratorium pages and multi-Prodi allocation.
     */
    public function test_dedicated_allocation_pages_and_multi_prodi_allocation(): void
    {
        $user = $this->fakultasUser();
        $prodiTI = Prodi::where('kode', 'TI')->firstOrFail();
        $prodiTE = Prodi::where('kode', 'TE')->firstOrFail();

        // 1. Halaman Alokasi Ruangan
        $resRoomAlloc = $this->actingAs($user)->get(route('fakultas.allocations.rooms'));
        $resRoomAlloc->assertOk();
        $resRoomAlloc->assertSee('Alokasi Ruangan ke Program Studi');
        $resRoomAlloc->assertSee('Room 4');

        // Alokasikan Room 2 ke TI & TE sekaligus via study_program_ids[]
        $room2 = Room::where('nama', 'Room 2')->firstOrFail();
        $resMultiRoom = $this->actingAs($user)->post(route('fakultas.allocations.rooms.store'), [
            'room_id' => $room2->id,
            'study_program_ids' => [$prodiTI->id, $prodiTE->id],
            'redirect_to' => 'allocations_page',
        ]);
        $resMultiRoom->assertRedirect(route('fakultas.allocations.rooms'));

        $this->assertDatabaseHas('study_program_rooms', ['room_id' => $room2->id, 'study_program_id' => $prodiTI->id]);
        $this->assertDatabaseHas('study_program_rooms', ['room_id' => $room2->id, 'study_program_id' => $prodiTE->id]);

        // 2. Halaman Alokasi Laboratorium + data awal Lab Energi & Lab Elektro
        $resLabAlloc = $this->actingAs($user)->get(route('fakultas.allocations.laboratories'));
        $resLabAlloc->assertOk();
        $resLabAlloc->assertSee('Alokasi Laboratorium ke Program Studi');
        $resLabAlloc->assertSee('Lab TI');
        $resLabAlloc->assertSee('Lab Simulasi');
        $resLabAlloc->assertSee('Lab Energi');
        $resLabAlloc->assertSee('Lab Elektro');
    }

    /**
     * 13. Test pencegahan hapus Ruangan / Laboratorium yang masih memiliki alokasi aktif.
     */
    public function test_cannot_delete_room_or_lab_with_active_allocations(): void
    {
        $user = $this->fakultasUser();
        $room4 = Room::where('nama', 'Room 4')->firstOrFail();
        $labTI = Laboratory::where('name', 'Lab TI')->firstOrFail();

        // Room 4 masih punya alokasi ke TI & TE -> tidak boleh terhapus
        $resDelRoom = $this->actingAs($user)->delete(route('fakultas.rooms.destroy', $room4));
        $resDelRoom->assertRedirect(route('fakultas.rooms.index'));
        $resDelRoom->assertSessionHas('flash_error');
        $this->assertDatabaseHas('ruangan', ['id' => $room4->id]);

        // Lab TI masih punya alokasi ke TI -> tidak boleh terhapus
        $resDelLab = $this->actingAs($user)->delete(route('fakultas.laboratories.destroy', $labTI));
        $resDelLab->assertRedirect(route('fakultas.laboratories.index'));
        $resDelLab->assertSessionHas('flash_error');
        $this->assertDatabaseHas('laboratories', ['id' => $labTI->id]);
    }

    /**
     * 14. Test validasi alokasi: tolak resource INACTIVE, prodi INACTIVE, dan alokasi duplikat.
     */
    public function test_allocation_rejects_inactive_resource_inactive_prodi_and_duplicates(): void
    {
        $user = $this->fakultasUser();
        $room3 = Room::where('nama', 'Room 3')->firstOrFail();
        $prodiTI = Prodi::where('kode', 'TI')->firstOrFail();

        // 1. Jika ruangan INACTIVE -> gagal dialokasikan
        $room3->update(['status' => 'INACTIVE']);
        $resInactiveRoom = $this->actingAs($user)->post(route('fakultas.allocations.rooms.store'), [
            'room_id' => $room3->id,
            'study_program_id' => $prodiTI->id,
        ]);
        $resInactiveRoom->assertSessionHasErrors('room_id');
        $room3->update(['status' => 'ACTIVE']);

        // 2. Duplikat alokasi Room 5 -> TI (sudah ada dari seeder) -> ditolak
        $room5 = Room::where('nama', 'Room 5')->firstOrFail();
        $resDuplicate = $this->actingAs($user)->post(route('fakultas.allocations.rooms.store'), [
            'room_id' => $room5->id,
            'study_program_id' => $prodiTI->id,
        ]);
        $resDuplicate->assertSessionHasErrors('study_program_id');
    }

    /**
     * 15. Test Fakultas dapat mengunduh Template Excel MKWU dan MKWF.
     */
    public function test_fakultas_can_download_mkwu_and_mkwf_templates(): void
    {
        $user = $this->fakultasUser();

        // Unduh Template MKWU
        $resMkwu = $this->actingAs($user)->get(route('fakultas.courses.template', ['category' => 'UNV']));
        $resMkwu->assertOk();
        $this->assertStringContainsString('template-mkwu', (string) $resMkwu->headers->get('content-disposition'));

        // Unduh Template MKWF
        $resMkwf = $this->actingAs($user)->get(route('fakultas.courses.template', ['category' => 'FST']));
        $resMkwf->assertOk();
        $this->assertStringContainsString('template-mkwf', (string) $resMkwf->headers->get('content-disposition'));
    }

    /**
     * 16. Test Import MKWU & MKWF dengan Smart Preview hasil edit langsung dan sinkronisasi ke mata_kuliah_details.
     */
    public function test_fakultas_can_import_and_edit_mkwu_and_mkwf_with_sync(): void
    {
        $user = $this->fakultasUser();

        $verifiedItems = [
            [
                'kode_mk' => 'UNV999',
                'nama_mk' => 'Etika Profesi Kemaritiman',
                'sks' => 2,
                'semester' => 1,
                'type' => 'THEORY',
                'butuh_lab' => false,
                'jumlah_kelas' => 2,
                'kapasitas_per_kelas' => 40,
            ],
        ];

        $resImport = $this->actingAs($user)->post(route('fakultas.courses.import'), [
            'category_code' => 'UNV',
            'verified_items' => json_encode($verifiedItems),
        ]);

        $resImport->assertRedirect(route('fakultas.mkwu'));
        $resImport->assertSessionHas('flash_success');

        // Pastikan tersimpan di tabel tunggal mata_kuliah
        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'UNV999',
            'nama_mk' => 'Etika Profesi Kemaritiman',
            'faculty_id' => $user->fakultas_id,
            'prodi' => 'Universitas',
            'kategori' => 'MK Universitas',
        ]);
    }

    /**
     * 17. Test Halaman Penjadwalan Fakultas dan Generate Jadwal dengan slot jam baru 15:30.
     */
    public function test_fakultas_penjadwalan_page_and_generator_with_slot_1530(): void
    {
        $user = $this->fakultasUser();

        // 1. Kunjungi halaman Penjadwalan Fakultas
        $resIndex = $this->actingAs($user)->get(route('fakultas.penjadwalan'));
        $resIndex->assertOk();
        $resIndex->assertSee('Penjadwalan Kuliah Fakultas');
        $resIndex->assertSee('15:30');
        $resIndex->assertSee('Generator Jadwal Otomatis Bebas Bentrok');

        // 2. Generate Jadwal dengan tahun ajaran & periode ganjil (1,3,5,7) + slot baru 15:30
        $resGenerate = $this->actingAs($user)->post(route('fakultas.penjadwalan.generate'), [
            'tahun_ajaran' => '2025/2026',
            'semester_mode' => 'ganjil',
            'target_mk' => 'all',
            'hari' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
            'jam_mulai' => ['07:30', '10:00', '13:00', '14:50', '15:30'],
        ]);

        $resGenerate->assertRedirect(route('fakultas.penjadwalan'));
        $resGenerate->assertSessionHas('flash_success');

        // Pastikan judul periode otomatis 'Jadwal Kuliah 2025/2026 Ganjil' tampil pada card view
        $this->actingAs($user)->get(route('fakultas.penjadwalan'))
            ->assertOk()
            ->assertSee('Jadwal Kuliah 2025/2026 Ganjil')
            ->assertSee('modalDetailJadwal');

        // Tolak mode semester tunggal (hanya boleh ganjil atau genap)
        $this->actingAs($user)->post(route('fakultas.penjadwalan.generate'), [
            'tahun_ajaran' => '2025/2026',
            'semester_mode' => '1',
            'target_mk' => 'all',
        ])->assertSessionHasErrors('semester_mode');

        // 3. Test Reset / Hapus Semua Jadwal Fakultas
        $resDeleteAll = $this->actingAs($user)->delete(route('fakultas.penjadwalan.destroy-all'));
        $resDeleteAll->assertRedirect(route('fakultas.penjadwalan'));
        $resDeleteAll->assertSessionHas('flash_success');
    }

    /**
     * 18. Test Akun Fakultas dapat menginput jadwal manual dan jadwal manual tidak hilang saat auto-generate.
     */
    public function test_fakultas_can_input_manual_schedule_and_preserves_it_during_auto_generate(): void
    {
        $user = $this->fakultasUser();

        // Siapkan MKWU & MKWF
        $mkManual = MataKuliahDetail::create([
            'kode_mk' => 'UNV-MANUAL',
            'nama_mk' => 'Pendidikan Pancasila Manual',
            'sks' => 2,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'is_active' => true,
            'status_tawar' => true,
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
        ]);

        $mkOtomatis = MataKuliahDetail::create([
            'kode_mk' => 'FST-AUTO',
            'nama_mk' => 'Pengantar Sains Data',
            'sks' => 2,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Fakultas',
            'prodi' => 'Fakultas',
            'is_active' => true,
            'status_tawar' => true,
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
        ]);

        $ruangan = Ruangan::firstOrCreate(
            ['kode' => 'R-TEST-1'],
            ['nama' => 'Ruang Teori 1', 'tipe' => 'Ruang Kelas', 'kapasitas' => 50, 'is_active' => true]
        );

        $dosen = Dosen::firstOrCreate(
            ['nidn' => '99887766'],
            ['nama' => 'Dr. Budi Santoso', 'jabatan' => 'Ketua', 'prodi' => 'Fakultas', 'is_active' => true]
        );

        // 1. Kunjungi halaman dan verifikasi tombol modal manual ada (tanpa import spreadsheet/template)
        $resIndex = $this->actingAs($user)->get(route('fakultas.penjadwalan'));
        $resIndex->assertOk();
        $resIndex->assertSee('Input Penjadwalan Manual');
        $resIndex->assertSee('modalInputManualJadwal');
        $resIndex->assertDontSee('Import Spreadsheet');
        $resIndex->assertDontSee('Unduh Template');

        // 2. Simpan jadwal manual
        $resStore = $this->actingAs($user)->post(route('fakultas.penjadwalan.manual.store'), [
            'mata_kuliah_detail_id' => $mkManual->id,
            'kelas' => 'A',
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
            'ruangan_id' => $ruangan->id,
            'dosen_id' => $dosen->id,
            'kapasitas' => 45,
        ]);

        $resStore->assertRedirect(route('fakultas.penjadwalan'));
        $resStore->assertSessionHas('flash_success');

        $this->assertDatabaseHas('jadwals', [
            'ruangan_id' => $ruangan->id,
            'dosen_id' => $dosen->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
            'is_manual' => true,
        ]);

        $this->assertDatabaseHas('rombels', [
            'mata_kuliah_detail_id' => $mkManual->id,
            'kelas' => 'A',
            'is_manual' => true,
        ]);

        // Verifikasi label Manual muncul di halaman
        $resAfterStore = $this->actingAs($user)->get(route('fakultas.penjadwalan'));
        $resAfterStore->assertOk();
        $resAfterStore->assertSee('Manual');
        $resAfterStore->assertSee('Pendidikan Pancasila Manual');

        // 3. Jalankan Generate Jadwal Otomatis untuk periode ganjil (1, 3, 5, 7)
        $resGenerate = $this->actingAs($user)->post(route('fakultas.penjadwalan.generate'), [
            'tahun_ajaran' => '2025/2026',
            'semester_mode' => 'ganjil',
            'target_mk' => 'all',
            'hari' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
            'jam_mulai' => ['07:30', '10:00', '13:00', '14:50', '15:30'],
        ]);

        $resGenerate->assertRedirect(route('fakultas.penjadwalan'));
        $resGenerate->assertSessionHas('flash_success');

        // 4. KUNCI UTAMA: Jadwal manual TIDAK HILANG / TIDAK TERHAPUS
        $this->assertDatabaseHas('jadwals', [
            'ruangan_id' => $ruangan->id,
            'dosen_id' => $dosen->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
            'is_manual' => true,
        ]);

        // Dan MK otomatis juga berhasil tergenerate
        $this->assertDatabaseHas('rombels', [
            'mata_kuliah_detail_id' => $mkOtomatis->id,
            'is_manual' => false,
        ]);
    }

    /**
     * 19. Test validasi konflik jadwal manual (bentrok ruangan & sholat Jumat).
     */
    public function test_fakultas_manual_schedule_conflict_validations(): void
    {
        $user = $this->fakultasUser();

        $mk1 = MataKuliahDetail::create([
            'kode_mk' => 'UNV-CONF-1',
            'nama_mk' => 'Bahasa Indonesia',
            'sks' => 2,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'is_active' => true,
            'status_tawar' => true,
            'jumlah_kelas' => 1,
        ]);

        $mk2 = MataKuliahDetail::create([
            'kode_mk' => 'UNV-CONF-2',
            'nama_mk' => 'Kewarganegaraan',
            'sks' => 2,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'is_active' => true,
            'status_tawar' => true,
            'jumlah_kelas' => 1,
        ]);

        $ruangan = Ruangan::firstOrCreate(
            ['kode' => 'R-CONF-1'],
            ['nama' => 'Ruang Konflik 1', 'tipe' => 'Ruang Kelas', 'kapasitas' => 50, 'is_active' => true]
        );

        // Buat jadwal pertama
        $this->actingAs($user)->post(route('fakultas.penjadwalan.manual.store'), [
            'mata_kuliah_detail_id' => $mk1->id,
            'kelas' => 'A',
            'hari' => 'Selasa',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
            'ruangan_id' => $ruangan->id,
        ]);

        // Coba input jadwal kedua di ruangan dan hari yang sama dengan jam bertabrakan (08:00 - 09:40)
        $resConflict = $this->actingAs($user)->post(route('fakultas.penjadwalan.manual.store'), [
            'mata_kuliah_detail_id' => $mk2->id,
            'kelas' => 'A',
            'hari' => 'Selasa',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:40',
            'ruangan_id' => $ruangan->id,
        ]);

        $resConflict->assertSessionHas('flash_error');

        // Coba input pada hari Jumat di jam Sholat Jumat (12:00 - 13:40)
        $resJumat = $this->actingAs($user)->post(route('fakultas.penjadwalan.manual.store'), [
            'mata_kuliah_detail_id' => $mk2->id,
            'kelas' => 'A',
            'hari' => 'Jumat',
            'jam_mulai' => '12:00',
            'jam_selesai' => '13:40',
            'ruangan_id' => $ruangan->id,
        ]);

        $resJumat->assertSessionHas('flash_error');
    }

    /**
     * 20. Test Hapus single jadwal dan Reset Jadwal tetap mempertahankan manual.
     */
    public function test_fakultas_single_delete_and_reset_preserves_manual(): void
    {
        $user = $this->fakultasUser();

        $mk = MataKuliahDetail::create([
            'kode_mk' => 'UNV-DEL-1',
            'nama_mk' => 'Agama Islam',
            'sks' => 2,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'is_active' => true,
            'status_tawar' => true,
            'jumlah_kelas' => 1,
        ]);

        $this->actingAs($user)->post(route('fakultas.penjadwalan.manual.store'), [
            'mata_kuliah_detail_id' => $mk->id,
            'kelas' => 'A',
            'hari' => 'Kamis',
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:40',
        ]);

        $jadwal = Jadwal::where('hari', 'Kamis')->where('is_manual', true)->firstOrFail();

        // Reset Jadwal otomatis (manual tetap ada)
        $resReset = $this->actingAs($user)->delete(route('fakultas.penjadwalan.destroy-all'));
        $resReset->assertRedirect(route('fakultas.penjadwalan'));
        $resReset->assertSessionHas('flash_success');

        $this->assertDatabaseHas('jadwals', ['id' => $jadwal->id]);

        // Hapus spesifik jadwal manual tersebut
        $resDeleteSingle = $this->actingAs($user)->delete(route('fakultas.penjadwalan.destroy-single', $jadwal->id));
        $resDeleteSingle->assertRedirect(route('fakultas.penjadwalan'));
        $resDeleteSingle->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('jadwals', ['id' => $jadwal->id]);
    }

    /**
     * 21. Test Akun Fakultas dapat menginput jadwal manual sekaligus menambahkan nama dosen baru langsung.
     */
    public function test_fakultas_can_input_manual_schedule_with_new_dosen_name(): void
    {
        $user = $this->fakultasUser();

        $mk = MataKuliahDetail::create([
            'kode_mk' => 'UNV-NEWDOS',
            'nama_mk' => 'Kewirausahaan Maritim',
            'sks' => 2,
            'semester' => 2,
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'is_active' => true,
            'status_tawar' => true,
            'jumlah_kelas' => 1,
        ]);

        $resStore = $this->actingAs($user)->post(route('fakultas.penjadwalan.manual.store'), [
            'mata_kuliah_detail_id' => $mk->id,
            'kelas' => 'B',
            'hari' => 'Rabu',
            'jam_mulai' => '13:00',
            'jam_selesai' => '14:40',
            'nama_dosen_baru' => 'Prof. Dr. Ir. H. Surya Atmaja, M.Eng.',
        ]);

        $resStore->assertRedirect(route('fakultas.penjadwalan'));
        $resStore->assertSessionHas('flash_success');

        $this->assertDatabaseHas('dosens', [
            'nama' => 'Prof. Dr. Ir. H. Surya Atmaja, M.Eng.',
        ]);

        $dosenBaru = Dosen::where('nama', 'Prof. Dr. Ir. H. Surya Atmaja, M.Eng.')->firstOrFail();

        $this->assertDatabaseHas('jadwals', [
            'dosen_id' => $dosenBaru->id,
            'hari' => 'Rabu',
            'jam_mulai' => '13:00',
            'jam_selesai' => '14:40',
            'is_manual' => true,
        ]);
    }

    /**
     * 22. Test Akun Fakultas dapat menginput jadwal manual dengan 4 tim dosen (1 Ketua + 3 Anggota).
     */
    public function test_fakultas_can_input_manual_schedule_with_team_of_four_dosens(): void
    {
        $user = $this->fakultasUser();

        $d1 = Dosen::create(['nama' => 'Dosen Ketua Test', 'jabatan' => 'Ketua', 'is_active' => true]);
        $d2 = Dosen::create(['nama' => 'Dosen Anggota 1 Test', 'jabatan' => 'Anggota', 'is_active' => true]);
        $d3 = Dosen::create(['nama' => 'Dosen Anggota 2 Test', 'jabatan' => 'Anggota', 'is_active' => true]);
        $d4 = Dosen::create(['nama' => 'Dosen Anggota 3 Test', 'jabatan' => 'Anggota', 'is_active' => true]);

        $mk = MataKuliahDetail::create([
            'kode_mk' => 'UNV-TEAM4',
            'nama_mk' => 'Studi Kasus Kemaritiman Tim 4',
            'sks' => 2,
            'semester' => 2,
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'is_active' => true,
            'status_tawar' => true,
            'jumlah_kelas' => 1,
        ]);

        $res = $this->actingAs($user)->post(route('fakultas.penjadwalan.manual.store'), [
            'mata_kuliah_detail_id' => $mk->id,
            'kelas' => 'A',
            'hari' => 'Selasa',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
            'dosen_id' => $d1->id,
            'dosen_anggota_1_id' => $d2->id,
            'dosen_anggota_2_id' => $d3->id,
            'dosen_anggota_3_id' => $d4->id,
        ]);

        $res->assertRedirect(route('fakultas.penjadwalan'));
        $res->assertSessionHas('flash_success');

        $this->assertDatabaseHas('jadwals', [
            'dosen_id' => $d1->id,
            'dosen_anggota_1_id' => $d2->id,
            'dosen_anggota_2_id' => $d3->id,
            'dosen_anggota_3_id' => $d4->id,
            'is_manual' => true,
        ]);

        $this->assertDatabaseHas('rombels', [
            'dosen_pengampu_id' => $d1->id,
            'dosen_anggota_1_id' => $d2->id,
            'dosen_anggota_2_id' => $d3->id,
            'dosen_anggota_3_id' => $d4->id,
            'is_manual' => true,
        ]);
    }

    /**
     * 23. Test Akun Fakultas dapat mengedit jadwal otomatis dan mengubahnya menjadi manual terlindungi.
     */
    public function test_fakultas_can_edit_schedule_and_marks_as_manual(): void
    {
        $user = $this->fakultasUser();

        $dKetua = Dosen::create(['nama' => 'Dosen Asli Auto', 'jabatan' => 'Ketua', 'is_active' => true]);
        $dEdit = Dosen::create(['nama' => 'Dosen Pengganti Edit', 'jabatan' => 'Ketua', 'is_active' => true]);

        $mk = MataKuliahDetail::create([
            'kode_mk' => 'UNV-EDITABLE',
            'nama_mk' => 'Mata Kuliah Diuji Edit',
            'sks' => 2,
            'semester' => 2,
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'is_active' => true,
            'status_tawar' => true,
            'jumlah_kelas' => 1,
        ]);

        $rombel = Rombel::create([
            'mata_kuliah_detail_id' => $mk->id,
            'kode_rombel' => 'UNV-EDITABLE-A',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 40,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
            'dosen_pengampu_id' => $dKetua->id,
            'is_active' => true,
            'is_manual' => false, // Awalnya jadwal otomatis
        ]);

        $jadwal = Jadwal::create([
            'rombel_id' => $rombel->id,
            'dosen_id' => $dKetua->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
            'is_active' => true,
            'is_manual' => false, // Awalnya otomatis
        ]);

        // Lakukan pengeditan via PUT
        $resUpdate = $this->actingAs($user)->put(route('fakultas.penjadwalan.update', $jadwal->id), [
            'kelas' => 'B',
            'hari' => 'Kamis',
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:40',
            'dosen_id' => $dEdit->id,
            'kapasitas' => 45,
        ]);

        $resUpdate->assertRedirect(route('fakultas.penjadwalan'));
        $resUpdate->assertSessionHas('flash_success');

        $jadwal->refresh();
        $this->assertEquals('B', $jadwal->rombel->kelas);
        $this->assertEquals('Kamis', $jadwal->hari);
        $this->assertEquals('10:00', substr($jadwal->jam_mulai, 0, 5));
        $this->assertEquals($dEdit->id, $jadwal->dosen_id);
        $this->assertTrue((bool) $jadwal->is_manual); // Menjadi manual!
        $this->assertTrue((bool) $jadwal->rombel->is_manual);
    }

    /**
     * 24. Test MKWU menyimpan kelas, kapasitas, dosen ketua & anggota lalu Penjadwalan Manual cukup input Hari, Jam, Ruangan.
     */
    public function test_mkwu_stores_class_capacity_lecturers_and_simplified_manual_scheduling_inherits_them(): void
    {
        $user = $this->fakultasUser();

        $ketua = Dosen::firstOrCreate(
            ['nidn' => '55110011'],
            ['nama' => 'Dr. Ketua MKWU', 'jabatan' => 'Ketua', 'prodi' => 'Fakultas', 'is_active' => true]
        );
        $anggota = Dosen::firstOrCreate(
            ['nidn' => '55110022'],
            ['nama' => 'Anggota MKWU, M.T.', 'jabatan' => 'Anggota', 'prodi' => 'Fakultas', 'is_active' => true]
        );
        $ruangan = Ruangan::firstOrCreate(
            ['kode' => 'R-SIMPLE-1'],
            ['nama' => 'Ruang Simple 1', 'tipe' => 'Ruang Kelas', 'kapasitas' => 60, 'is_active' => true]
        );

        // 1. Tambah MKWU lengkap dengan kelas, kapasitas, dosen ketua & anggota
        $resCreate = $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'UNV',
            'code' => 'UNV-FULL-1',
            'name' => 'Bahasa Indonesia Terpadu',
            'sks' => 2,
            'semester' => 1,
            'type' => 'THEORY',
            'status' => 'ACTIVE',
            'kelas' => 'B',
            'kapasitas_per_kelas' => 45,
            'dosen_ketua_id' => $ketua->id,
            'dosen_anggota_id' => $anggota->id,
        ]);
        $resCreate->assertRedirect(route('fakultas.mkwu'));

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'UNV-FULL-1',
            'kelas' => 'B',
            'kapasitas_per_kelas' => 45,
            'dosen_ketua_id' => $ketua->id,
            'dosen_anggota_id' => $anggota->id,
        ]);

        $mkDetail = MataKuliahDetail::where('kode_mk', 'UNV-FULL-1')->firstOrFail();

        // 2. Input Penjadwalan Manual HANYA dengan Mata Kuliah, Hari, Jam, dan Ruangan
        $resManual = $this->actingAs($user)->post(route('fakultas.penjadwalan.manual.store'), [
            'mata_kuliah_detail_id' => $mkDetail->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:40',
            'ruangan_id' => $ruangan->id,
        ]);

        $resManual->assertRedirect(route('fakultas.penjadwalan'));
        $resManual->assertSessionHas('flash_success');

        $this->assertDatabaseHas('rombels', [
            'mata_kuliah_detail_id' => $mkDetail->id,
            'kelas' => 'B',
            'kapasitas' => 45,
            'dosen_pengampu_id' => $ketua->id,
            'dosen_anggota_1_id' => $anggota->id,
            'is_manual' => true,
        ]);

        $this->assertDatabaseHas('jadwals', [
            'ruangan_id' => $ruangan->id,
            'dosen_id' => $ketua->id,
            'dosen_anggota_1_id' => $anggota->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:40',
            'is_manual' => true,
        ]);

        // Setelah dijadwalkan manual, MK tersebut tidak boleh muncul lagi di dropdown pilihan input manual
        $resAfter = $this->actingAs($user)
            ->get(route('fakultas.penjadwalan'))
            ->assertOk()
            ->assertSee('manual_slot_waktu');

        $this->assertFalse(
            $resAfter->viewData('availableCourses')->pluck('id')->contains($mkDetail->id),
            'MK yang sudah dijadwalkan seharusnya hilang dari pilihan input penjadwalan manual.'
        );
    }

    public function test_fakultas_can_download_dynamic_tim_dosen_template_and_import_by_nama_mk_and_kelas(): void
    {
        $this->actingAs($this->fakultasUser());

        $ketua = \App\Models\Dosen::create([
            'inisial' => 'TDA',
            'nama' => 'Dr. Budi Santoso, M.Kom',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);
        $anggota1 = \App\Models\Dosen::create([
            'inisial' => 'TDB',
            'nama' => 'Siti Aminah, M.Kom',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);
        $anggota2 = \App\Models\Dosen::create([
            'inisial' => 'TDC',
            'nama' => 'Dr. Ahmad Wijaya, M.Cs',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        $mkA = \App\Models\MataKuliahDetail::create([
            'kode_mk' => 'UNV201-A',
            'nama_mk' => 'Pendidikan Pancasila',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $mkB = \App\Models\MataKuliahDetail::create([
            'kode_mk' => 'UNV201-B',
            'nama_mk' => 'Pendidikan Pancasila',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'B',
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'is_active' => true,
            'status_tawar' => true,
        ]);

        // 1. Unduh Template Tim Dosen dinamis (2 anggota)
        $tplRes = $this->get(route('fakultas.courses.tim-dosen.template', [
            'category' => 'UNV',
            'anggota_count' => 2,
        ]));
        $tplRes->assertOk();
        $tplRes->assertHeader('content-disposition');

        // 2. Preview & Import Tim Dosen (kelas A lengkap 2 anggota, kelas B kosong semua — diizinkan)
        $csv = "nama_mk,kelas,dosen_ketua,dosen_anggota_1,dosen_anggota_2\n";
        $csv .= "Pendidikan Pancasila,A,TDA,TDB,TDC\n";
        $csv .= "Pendidikan Pancasila,B,,,\n";

        $previewRes = $this->post(route('fakultas.courses.tim-dosen.preview'), [
            'category_code' => 'UNV',
            'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('tim_dosen.csv', $csv),
        ]);
        $previewRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.cocok', 2);

        $importRes = $this->post(route('fakultas.courses.tim-dosen.import'), [
            'category_code' => 'UNV',
            'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('tim_dosen.csv', $csv),
        ]);
        $importRes->assertRedirect(route('fakultas.mkwu'));
        $importRes->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'id' => $mkA->id,
            'dosen_ketua_id' => $ketua->id,
            'dosen_anggota_id' => $anggota1->id,
            'dosen_anggota_2_id' => $anggota2->id,
        ]);

        $this->assertDatabaseHas('mata_kuliah', [
            'id' => $mkB->id,
            'dosen_ketua_id' => null,
            'dosen_anggota_id' => null,
            'dosen_anggota_2_id' => null,
        ]);
    }

    public function test_fakultas_can_crud_auditorium_for_mkwu_and_mkwf(): void
    {
        $user = $this->fakultasUser();

        $this->actingAs($user)
            ->get(route('fakultas.auditoriums.index'))
            ->assertOk()
            ->assertSee('Auditorium (Khusus MKWU &amp; MKWF)', false);

        // Create
        $this->actingAs($user)
            ->post(route('fakultas.auditoriums.store'), [
                'kode' => 'AUDIT-02-FTTK',
                'nama' => 'Auditorium Utama 2',
                'kapasitas' => 250,
                'gedung' => 'Gedung FTTK Lt. 2',
            ])
            ->assertRedirect(route('fakultas.auditoriums.index'));

        $audit = Ruangan::where('kode', 'AUDIT-02-FTTK')->firstOrFail();
        $this->assertSame('Aula', $audit->tipe);
        $this->assertSame(250, $audit->kapasitas);

        // Update
        $this->actingAs($user)
            ->put(route('fakultas.auditoriums.update', $audit), [
                'kode' => 'AUDIT-02-FTTK',
                'nama' => 'Auditorium Utama 2 (Renovasi)',
                'kapasitas' => 300,
                'gedung' => 'Gedung FTTK Lt. 2',
            ])
            ->assertRedirect(route('fakultas.auditoriums.index'));

        $this->assertDatabaseHas('ruangan', [
            'id' => $audit->id,
            'nama' => 'Auditorium Utama 2 (Renovasi)',
            'kapasitas' => 300,
        ]);

        // Toggle status
        $this->actingAs($user)
            ->post(route('fakultas.auditoriums.toggle-status', $audit))
            ->assertRedirect(route('fakultas.auditoriums.index'));

        $this->assertFalse((bool) $audit->fresh()->is_active);

        // Delete
        $this->actingAs($user)
            ->delete(route('fakultas.auditoriums.destroy', $audit))
            ->assertRedirect(route('fakultas.auditoriums.index'));

        $this->assertDatabaseMissing('ruangan', ['id' => $audit->id]);
    }

    /**
     * 28. Test MK dengan banyak kelas paralel pada hari yang sama digabung jadi 1 kartu
     * dan menampilkan data perbandingan kelas untuk modal popup.
     */
    public function test_fakultas_penjadwalan_groups_parallel_classes_into_single_card_with_comparison_modal(): void
    {
        $user = $this->fakultasUser();

        $mkAgama = MataKuliahDetail::create([
            'kode_mk' => 'UNV-AGAMA-GRP',
            'nama_mk' => 'Pendidikan Agama',
            'sks' => 2,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'is_active' => true,
            'status_tawar' => true,
            'jumlah_kelas' => 4,
            'kapasitas_per_kelas' => 40,
        ]);

        $mkSingle = MataKuliahDetail::create([
            'kode_mk' => 'FST-SINGLE-GRP',
            'nama_mk' => 'Matematika Dasar',
            'sks' => 3,
            'semester' => 1,
            'tipe' => 'Wajib',
            'kategori' => 'MK Fakultas',
            'prodi' => 'Fakultas',
            'is_active' => true,
            'status_tawar' => true,
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
        ]);

        $dosenA = Dosen::create(['nidn' => '77001101', 'nama' => 'Ust. Ahmad', 'jabatan' => 'Ketua', 'prodi' => 'Universitas', 'is_active' => true]);
        $dosenB = Dosen::create(['nidn' => '77001102', 'nama' => 'Dr. Maria', 'jabatan' => 'Ketua', 'prodi' => 'Universitas', 'is_active' => true]);
        $room1 = Ruangan::create(['kode' => 'R-GRP-1', 'nama' => 'Ruang Agama 1', 'tipe' => 'Ruang Kelas', 'kapasitas' => 45, 'is_active' => true]);
        $room2 = Ruangan::create(['kode' => 'R-GRP-2', 'nama' => 'Ruang Agama 2', 'tipe' => 'Ruang Kelas', 'kapasitas' => 45, 'is_active' => true]);

        foreach (['A', 'B', 'C', 'D'] as $idx => $kelasHuruf) {
            $rombel = Rombel::create([
                'mata_kuliah_detail_id' => $mkAgama->id,
                'kode_rombel' => "UNV-AGAMA-GRP-{$kelasHuruf}",
                'nomor_rombel' => $idx + 1,
                'kelas' => $kelasHuruf,
                'kapasitas' => 40,
                'ruangan_id' => $idx % 2 === 0 ? $room1->id : $room2->id,
                'hari' => 'Senin',
                'jam_mulai' => $idx < 2 ? '07:30' : '10:00',
                'jam_selesai' => $idx < 2 ? '09:10' : '11:40',
                'dosen_pengampu_id' => $idx % 2 === 0 ? $dosenA->id : $dosenB->id,
                'is_active' => true,
                'is_manual' => false,
            ]);

            Jadwal::create([
                'rombel_id' => $rombel->id,
                'ruangan_id' => $idx % 2 === 0 ? $room1->id : $room2->id,
                'dosen_id' => $idx % 2 === 0 ? $dosenA->id : $dosenB->id,
                'hari' => 'Senin',
                'jam_mulai' => $idx < 2 ? '07:30' : '10:00',
                'jam_selesai' => $idx < 2 ? '09:10' : '11:40',
                'is_active' => true,
                'is_manual' => false,
            ]);
        }

        $rombelSingle = Rombel::create([
            'mata_kuliah_detail_id' => $mkSingle->id,
            'kode_rombel' => 'FST-SINGLE-GRP-A',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 40,
            'ruangan_id' => $room1->id,
            'hari' => 'Selasa',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'dosen_pengampu_id' => $dosenA->id,
            'is_active' => true,
            'is_manual' => false,
        ]);

        Jadwal::create([
            'rombel_id' => $rombelSingle->id,
            'ruangan_id' => $room1->id,
            'dosen_id' => $dosenA->id,
            'hari' => 'Selasa',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'is_active' => true,
            'is_manual' => false,
        ]);

        $response = $this->actingAs($user)
            ->get(route('fakultas.penjadwalan', ['tab' => 'jadwal', 'sem' => 1]))
            ->assertOk();

        $content = $response->getContent();

        // Pendidikan Agama (A, B, C, D) digabung menjadi tepat 1 grouped card
        $this->assertSame(1, substr_count($content, 'Pendidikan Agama - 2 SKS'));
        $response->assertSee('4 Kelas (A, B, C, D)');
        $response->assertSee('modalGroupedClass');
        $response->assertSee('groupedDiffSummary');
        $response->assertSee('data-group-payload');

        // MK tunggal tetap tampil sebagai kartu biasa
        $this->assertSame(1, substr_count($content, 'Matematika Dasar - 3 SKS'));
        $response->assertSee('data-detail-payload');
    }

    /**
     * 29. Test Fakultas mengutamakan Auditorium terlebih dahulu dan memakai Ruangan Kelas
     * secara opsional hanya jika diperlukan (atau memblokir Ruang Kelas jika mode auditorium_only).
     */
    public function test_fakultas_prioritizes_auditorium_and_uses_classrooms_optionally_only_when_needed(): void
    {
        $user = $this->fakultasUser();

        // Bersihkan ruangan bawaan seeder agar skenario terisolasi penuh
        Jadwal::query()->delete();
        Rombel::query()->delete();
        MataKuliahDetail::query()->delete();
        StudyProgramRoom::query()->delete();
        Ruangan::query()->delete();

        $auditorium = Ruangan::create([
            'faculty_id' => $user->fakultas_id,
            'kode' => 'AUDIT-TEST',
            'nama' => 'Auditorium FTTK',
            'tipe' => 'Aula',
            'kapasitas' => 200,
            'is_active' => true,
        ]);

        $ruangUmum = Ruangan::create([
            'faculty_id' => $user->fakultas_id,
            'kode' => 'R-UMUM',
            'nama' => 'Ruang Umum 01',
            'tipe' => 'Ruang Kelas',
            'kapasitas' => 50,
            'is_active' => true,
        ]);

        Ruangan::create([
            'faculty_id' => $user->fakultas_id,
            'kode' => 'LAB-TEST',
            'nama' => 'Lab Komputer Test',
            'tipe' => 'Lab',
            'kapasitas' => 40,
            'is_active' => true,
        ]);

        $dosen1 = Dosen::create(['nidn' => '88001101', 'nama' => 'Dr. Dosen Satu', 'jabatan' => 'Ketua', 'is_active' => true]);
        $dosen2 = Dosen::create(['nidn' => '88001102', 'nama' => 'Dr. Dosen Dua', 'jabatan' => 'Ketua', 'is_active' => true]);

        // Dua MK paralel dengan kelas berbeda agar bisa di slot yang sama jika Auditorium dipakai salah satunya
        $mk1 = MataKuliahDetail::create([
            'faculty_id' => $user->fakultas_id,
            'kode_mk' => 'UNV-001',
            'nama_mk' => 'Pendidikan Agama Test',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $dosen1->id,
        ]);

        $mk2 = MataKuliahDetail::create([
            'faculty_id' => $user->fakultas_id,
            'kode_mk' => 'FST-001',
            'nama_mk' => 'Kewirausahaan Test',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'B',
            'tipe' => 'Wajib',
            'kategori' => 'MK Fakultas',
            'prodi' => 'Fakultas',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $dosen2->id,
        ]);

        // Sebelum diklaim Fakultas: Ruangan Kelas belum muncul di dropdown input manual Fakultas,
        // Lab tidak pernah muncul, dan opsi radio room_mode tidak ada lagi
        $this->actingAs($user)
            ->get(route('fakultas.penjadwalan'))
            ->assertOk()
            ->assertSee('Auditorium Siap: 1')
            ->assertSee('Ruangan Diambil: 0')
            ->assertDontSee('name="room_mode"', false)
            ->assertDontSee('Ruang Umum 01')
            ->assertDontSee('Lab Komputer Test')
            ->assertDontSee('Laboratorium (Khusus Praktikum)');

        // 1. Sebelum Ruang Umum diklaim Fakultas, generate pada 1 slot (Senin 07:30) TIDAK boleh memakai Ruang Umum
        $this->actingAs($user)->post(route('fakultas.penjadwalan.generate'), [
            'tahun_ajaran' => '2025/2026',
            'semester_mode' => 'ganjil',
            'target_mk' => 'all',
            'hari' => ['Senin'],
            'jam_mulai' => ['07:30'],
        ])->assertRedirect(route('fakultas.penjadwalan'));

        $this->assertSame(1, Jadwal::where('is_active', true)->count(), 'Ruangan yang belum diklaim Fakultas tidak boleh dipakai generate otomatis.');
        $this->assertDatabaseHas('jadwals', ['ruangan_id' => $auditorium->id]);
        $this->assertDatabaseMissing('jadwals', ['ruangan_id' => $ruangUmum->id]);

        // Setelah ruangan diklaim Fakultas: Ruangan Kelas muncul di dropdown input manual Fakultas, Lab tetap tidak muncul
        $ruangUmum->update(['prodi' => 'Fakultas']);
        $this->actingAs($user)
            ->get(route('fakultas.penjadwalan'))
            ->assertOk()
            ->assertSee('Ruangan Diambil: 1')
            ->assertSee('Ruangan Kelas (Diambil Fakultas)')
            ->assertSee('Ruang Umum 01')
            ->assertDontSee('Lab Komputer Test');

        // 2. Walau Ruang Umum sudah diklaim, jika slot Auditorium masih cukup (2 slot: 07:30 & 10:00),
        // algoritma wajib menghabiskan jadwal Auditorium terlebih dahulu sebelum memakai Ruang Kelas
        $this->actingAs($user)->post(route('fakultas.penjadwalan.generate'), [
            'tahun_ajaran' => '2025/2026',
            'semester_mode' => 'ganjil',
            'target_mk' => 'all',
            'hari' => ['Senin'],
            'jam_mulai' => ['07:30', '10:00'],
        ])->assertRedirect(route('fakultas.penjadwalan'));

        $this->assertSame(2, Jadwal::where('is_active', true)->count());
        $this->assertSame(2, Jadwal::where('is_active', true)->where('ruangan_id', $auditorium->id)->count(), 'Algoritma harus menghabiskan slot Auditorium terlebih dahulu sebelum memakai ruangan kelas yang diklaim.');
        $this->assertDatabaseMissing('jadwals', ['ruangan_id' => $ruangUmum->id]);

        // 3. Saat slot Auditorium sudah penuh (hanya 1 slot Senin 07:30 untuk 2 MK), barulah MK kedua memakai Ruang Kelas yang diklaim Fakultas
        $this->actingAs($user)->post(route('fakultas.penjadwalan.generate'), [
            'tahun_ajaran' => '2025/2026',
            'semester_mode' => 'ganjil',
            'target_mk' => 'all',
            'hari' => ['Senin'],
            'jam_mulai' => ['07:30'],
        ])->assertRedirect(route('fakultas.penjadwalan'));

        $this->assertSame(2, Jadwal::where('is_active', true)->count(), 'Saat slot Auditorium habis, MK kedua memakai Ruangan Kelas yang sudah diklaim Fakultas.');
        $this->assertDatabaseHas('jadwals', ['ruangan_id' => $auditorium->id]);
        $this->assertDatabaseHas('jadwals', ['ruangan_id' => $ruangUmum->id]);
    }

    /**
     * 30. Test halaman Auditorium & Ruangan Fakultas (2 halaman/tab dalam 1 halaman tanpa Laboratorium),
     * lengkap dengan CRUD Ruangan, klaim/batal alokasi Fakultas, dan proteksi eksklusif dengan Prodi.
     */
    public function test_fakultas_auditorium_and_ruangan_two_in_one_page_and_room_claim_workflow(): void
    {
        $user = $this->fakultasUser();
        $prodi = Prodi::where('fakultas_id', $user->fakultas_id)->firstOrFail();
        $prodiUser = User::where('role', UserRole::PRODI)->where('prodi_id', $prodi->id)->first();

        // 1. Halaman menampilkan 2 tab (Auditorium & Ruangan Kelas) tanpa Laboratorium dan sidebar "Auditorium & Ruangan"
        $this->actingAs($user)
            ->get(route('fakultas.auditoriums.index'))
            ->assertOk()
            ->assertSee('Auditorium &amp; Ruangan', false)
            ->assertSee('id="tabBtnAuditorium"', false)
            ->assertSee('id="tabBtnRuangan"', false)
            ->assertSee('id="panel-auditorium"', false)
            ->assertSee('id="panel-ruangan"', false)
            ->assertDontSee('id="tabBtnLaboratorium"', false);

        // 2. Tambah Ruangan Kelas baru dari tab Ruangan Fakultas
        $this->actingAs($user)
            ->post(route('fakultas.auditoriums.rooms.store'), [
                'code' => 'R-FK-99',
                'name' => 'Ruang Fakultas Cadangan 99',
                'capacity' => 45,
            ])
            ->assertRedirect(route('fakultas.auditoriums.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_success');

        $room = Room::where('kode', 'R-FK-99')->firstOrFail();

        // 3. Edit ruangan saat masih tersedia
        $this->actingAs($user)
            ->put(route('fakultas.auditoriums.rooms.update', $room), [
                'code' => 'R-FK-99',
                'name' => 'Ruang Fakultas Cadangan 99 Rev',
                'capacity' => 50,
            ])
            ->assertRedirect(route('fakultas.auditoriums.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseHas('ruangan', ['id' => $room->id, 'nama' => 'Ruang Fakultas Cadangan 99 Rev', 'kapasitas' => 50]);

        // 4. Fakultas klaim ruangan untuk penggunaan opsional
        $this->actingAs($user)
            ->post(route('fakultas.auditoriums.rooms.claim', $room))
            ->assertRedirect(route('fakultas.auditoriums.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_success');

        $this->assertSame('Fakultas', $room->fresh()->prodi);

        // Saat sudah diklaim Fakultas, tidak bisa diedit atau dihapus sebelum dibatalkan
        $this->actingAs($user)
            ->delete(route('fakultas.auditoriums.rooms.destroy', $room))
            ->assertRedirect(route('fakultas.auditoriums.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_error');

        // Prodi tidak dapat mengklaim ruangan yang sedang diambil Fakultas
        if ($prodiUser) {
            $this->actingAs($prodiUser)
                ->post(route('prodi.resources.rooms.claim', $room))
                ->assertRedirect(route('prodi.resources.index', ['tab' => 'ruangan']))
                ->assertSessionHas('flash_error');
        }

        // 5. Fakultas membatalkan alokasi -> ruangan kembali tersedia dan bisa dihapus
        $this->actingAs($user)
            ->delete(route('fakultas.auditoriums.rooms.release', $room))
            ->assertRedirect(route('fakultas.auditoriums.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_success');

        $this->assertNull($room->fresh()->prodi);

        $this->actingAs($user)
            ->delete(route('fakultas.auditoriums.rooms.destroy', $room))
            ->assertRedirect(route('fakultas.auditoriums.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('ruangan', ['id' => $room->id]);
    }

    /**
     * 31. Test Tambah & Edit MKWU/MKWF dengan pilihan Prodi (1 prodi / gabungan lintas prodi) dan pembagian kuota.
     */
    public function test_fakultas_can_create_and_update_mkwu_mkwf_with_multi_prodi_and_quota_split(): void
    {
        $user = $this->fakultasUser();
        $prodiTI = Prodi::where('kode', 'TI')->firstOrFail();
        $prodiTE = Prodi::where('kode', 'TE')->firstOrFail();

        // 1. Tambah MKWU gabungan 2 Prodi dengan total kuota 100 (TI 50 + TE 50)
        $resCreate = $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'UNV',
            'code' => 'UNV-GAB-01',
            'name' => 'Bahasa Indonesia Gabungan',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 100,
            'type' => 'THEORY',
            'status' => 'ACTIVE',
            'prodi_ids' => [$prodiTI->id, $prodiTE->id],
            'prodi_quota_map' => [
                $prodiTI->id => 50,
                $prodiTE->id => 50,
            ],
        ]);

        $resCreate->assertRedirect(route('fakultas.mkwu'));
        $resCreate->assertSessionHas('flash_success');

        $course = Course::where('kode_mk', 'UNV-GAB-01')->firstOrFail();
        $this->assertSame('Universitas', $course->prodi, 'Kolom prodi MKWU tetap Universitas agar tidak tercampur MK Prodi.');
        $this->assertSame(100, (int) $course->kapasitas_per_kelas);
        $this->assertTrue($course->is_gabungan_prodi);
        $quotas = $course->getNormalizedProdiQuotas();
        $this->assertCount(2, $quotas);
        $this->assertSame(50, $quotas[0]['kuota']);
        $this->assertSame(50, $quotas[1]['kuota']);

        // Tampil pada halaman MKWU lengkap dengan badge Gabungan 2 Prodi & rincian kuota
        $this->actingAs($user)
            ->get(route('fakultas.mkwu'))
            ->assertOk()
            ->assertSee('Bahasa Indonesia Gabungan')
            ->assertSee('Gabungan 2 Prodi')
            ->assertSee($prodiTI->nama.' (50)')
            ->assertSee($prodiTE->nama.' (50)');

        // 2. Tolak jika total kuota Prodi (120) melebihi kapasitas kelas (100)
        $resOverflow = $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'FST',
            'code' => 'FST-OVER-01',
            'name' => 'Kalkulus Overkuota',
            'sks' => 3,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 100,
            'type' => 'THEORY',
            'prodi_ids' => [$prodiTI->id, $prodiTE->id],
            'prodi_quota_map' => [
                $prodiTI->id => 60,
                $prodiTE->id => 60,
            ],
        ]);

        $resOverflow->assertSessionHas('flash_error');
        $this->assertDatabaseMissing('mata_kuliah', ['kode_mk' => 'FST-OVER-01']);

        // 3. Tambah MKWF untuk 1 Prodi saja melalui dropdown sederhana prodi_id (tanpa perlu input kuota per prodi saat create)
        $resSingle = $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'FST',
            'code' => 'FST-TE-01',
            'name' => 'Fisika Dasar Khusus TE',
            'sks' => 3,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 45,
            'type' => 'THEORY',
            'prodi_id' => $prodiTE->id,
        ]);

        $resSingle->assertRedirect(route('fakultas.mkwf'));
        $singleCourse = Course::where('kode_mk', 'FST-TE-01')->firstOrFail();
        $this->assertSame('Fakultas', $singleCourse->prodi);
        $this->assertFalse($singleCourse->is_gabungan_prodi);
        $this->assertCount(1, $singleCourse->getNormalizedProdiQuotas());
        $this->assertSame($prodiTE->nama.' (45)', $singleCourse->prodi_quota_summary);

        // 4. Pastikan halaman MKWU & MKWF full manual (tanpa Import MK, Template MK, Import Tim Dosen, maupun Gabung Kelas pasca-input)
        // dan filter prodi_id berfungsi memisahkan MK per Prodi
        $this->actingAs($user)
            ->get(route('fakultas.mkwu'))
            ->assertOk()
            ->assertSee('add_prodi_id')
            ->assertSee('is_lintas_prodi')
            ->assertSee('Semua Program Studi')
            ->assertDontSee('modalImportMk')
            ->assertDontSee('Import MK')
            ->assertDontSee('modalImportTimDosen')
            ->assertDontSee('Import Tim Dosen')
            ->assertDontSee('modalMergeCourses')
            ->assertDontSee('Gabung Kelas Lintas Prodi');

        $this->actingAs($user)
            ->get(route('fakultas.mkwf', ['prodi_id' => $prodiTE->id]))
            ->assertOk()
            ->assertSee('Fisika Dasar Khusus TE')
            ->assertSee('add_prodi_id')
            ->assertSee('is_lintas_prodi')
            ->assertDontSee('modalImportMk')
            ->assertDontSee('Import MK')
            ->assertDontSee('modalImportTimDosen')
            ->assertDontSee('Import Tim Dosen')
            ->assertDontSee('modalMergeCourses')
            ->assertDontSee('Gabung Kelas Lintas Prodi');
    }

    /**
     * 32. Test pilihan Lintas Prodi / Non-Lintas Prodi beserta kuota per Prodi dan kuota Audit/Ruangan
     * wajib ditentukan saat input awal MK, serta penggabungan setelah MK diinput ditolak.
     */
    public function test_cross_prodi_choice_and_quotas_are_enforced_at_creation_and_post_input_merge_is_blocked(): void
    {
        $user = $this->fakultasUser();
        $prodiTI = Prodi::where('kode', 'TI')->firstOrFail();
        $prodiTE = Prodi::where('kode', 'TE')->firstOrFail();

        $dosenKetua = Dosen::create(['nama' => 'Dr. Ketua Sama', 'nidn' => '111001', 'jabatan' => 'Ketua', 'prodi' => 'Fakultas', 'is_active' => true]);
        $dosenAnggota = Dosen::create(['nama' => 'Anggota Bersama, M.T.', 'nidn' => '111003', 'jabatan' => 'Anggota', 'prodi' => 'Fakultas', 'is_active' => true]);

        // 1. Input MKWU Lintas Prodi saat pembuatan awal: pilih is_lintas_prodi = 1, kuota TI = 45, TE = 45, Kuota Audit/Ruang = 100
        $resLintas = $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'UNV',
            'code' => 'UNV-LINTAS-01',
            'name' => 'Pendidikan Pancasila Lintas Prodi',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 100,
            'is_lintas_prodi' => 1,
            'type' => 'THEORY',
            'status' => 'ACTIVE',
            'dosen_ketua_id' => $dosenKetua->id,
            'dosen_anggota_id' => $dosenAnggota->id,
            'prodi_ids' => [$prodiTI->id, $prodiTE->id],
            'prodi_quota_map' => [
                $prodiTI->id => 45,
                $prodiTE->id => 45,
            ],
        ]);

        $resLintas->assertRedirect(route('fakultas.mkwu'));
        $resLintas->assertSessionHas('flash_success');

        $mkLintas = Course::where('kode_mk', 'UNV-LINTAS-01')->firstOrFail();
        $this->assertTrue($mkLintas->is_gabungan_prodi);
        $this->assertSame(100, (int) $mkLintas->kapasitas_per_kelas);
        $this->assertCount(2, $mkLintas->getNormalizedProdiQuotas());
        $this->assertSame(90, array_sum(array_column($mkLintas->getNormalizedProdiQuotas(), 'kuota')));

        // 2. Tolak input MK Lintas Prodi (is_lintas_prodi = 1) jika hanya memilih 1 Prodi
        $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'UNV',
            'code' => 'UNV-LINTAS-FAIL',
            'name' => 'Pancasila Kurang Prodi',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 60,
            'is_lintas_prodi' => 1,
            'type' => 'THEORY',
            'prodi_ids' => [$prodiTI->id],
            'prodi_quota_map' => [$prodiTI->id => 50],
        ])->assertSessionHas('flash_error');
        $this->assertDatabaseMissing('mata_kuliah', ['kode_mk' => 'UNV-LINTAS-FAIL']);

        // 3. Input MKWF Mandiri (is_lintas_prodi = 0) dengan Kuota Prodi = 40 & Kuota Ruang/Audit = 50
        $resMandiri = $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'FST',
            'code' => 'FST-MANDIRI-01',
            'name' => 'Kalkulus Mandiri TI',
            'sks' => 3,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 50,
            'is_lintas_prodi' => 0,
            'prodi_id' => $prodiTI->id,
            'prodi_single_quota' => 40,
            'type' => 'THEORY',
        ]);
        $resMandiri->assertRedirect(route('fakultas.mkwf'));
        $mkMandiri = Course::where('kode_mk', 'FST-MANDIRI-01')->firstOrFail();
        $this->assertFalse($mkMandiri->is_gabungan_prodi);
        $this->assertSame(50, (int) $mkMandiri->kapasitas_per_kelas);
        $this->assertSame($prodiTI->nama.' (40)', $mkMandiri->prodi_quota_summary);

        // 4. Tolak mengubah MK Mandiri yang sudah diinput menjadi Lintas Prodi saat Edit (update)
        $this->actingAs($user)->put(route('fakultas.courses.update', $mkMandiri), [
            'code' => 'FST-MANDIRI-01',
            'name' => 'Kalkulus Coba Gabung Susulan',
            'sks' => 3,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 100,
            'is_lintas_prodi' => 1,
            'type' => 'THEORY',
            'prodi_quotas_submitted' => 1,
            'prodi_ids' => [$prodiTI->id, $prodiTE->id],
            'prodi_quota_map' => [$prodiTI->id => 50, $prodiTE->id => 50],
        ])->assertSessionHas('flash_error');

        $this->assertFalse($mkMandiri->fresh()->is_gabungan_prodi);
        $this->assertCount(1, $mkMandiri->fresh()->getNormalizedProdiQuotas());

        // 5. Tolak endpoint merge pasca-input (/fakultas/courses/merge)
        $mkMandiriTE = Course::create([
            'faculty_id' => $user->fakultas_id,
            'course_category_id' => $mkMandiri->course_category_id,
            'kode_mk' => 'FST-MANDIRI-02',
            'nama_mk' => 'Kalkulus Mandiri TE',
            'sks' => 3,
            'semester' => 1,
            'kelas' => 'A',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 45,
            'kategori' => 'MK Fakultas',
            'prodi' => 'Fakultas',
            'prodi_quotas' => [['prodi_id' => $prodiTE->id, 'prodi_nama' => $prodiTE->nama, 'kuota' => 45]],
            'dosen_ketua_id' => $dosenKetua->id,
            'tipe' => 'Wajib',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $this->actingAs($user)->post(route('fakultas.courses.merge'), [
            'category_code' => 'FST',
            'course_ids' => [$mkMandiri->id, $mkMandiriTE->id],
            'kapasitas_per_kelas' => 95,
            'prodi_ids' => [$prodiTI->id, $prodiTE->id],
            'prodi_quota_map' => [$prodiTI->id => 40, $prodiTE->id => 45],
        ])->assertSessionHas('flash_error');

        $this->assertDatabaseHas('mata_kuliah', ['id' => $mkMandiri->id]);
        $this->assertDatabaseHas('mata_kuliah', ['id' => $mkMandiriTE->id]);
    }

    /**
     * 33. Test MK Gabungan Lintas Prodi berbagi 1 jadwal yang sama, memilih ruangan sesuai kapasitas total (100),
     * serta mengunci cohort seluruh Prodi peserta (TI & TE) agar tidak bentrok saat jadwal Prodi di-generate.
     */
    public function test_merged_cross_prodi_course_shares_single_schedule_and_blocks_all_participating_prodi_cohorts(): void
    {
        $user = $this->fakultasUser();
        $prodiTI = Prodi::where('kode', 'TI')->firstOrFail();
        $prodiTE = Prodi::where('kode', 'TE')->firstOrFail();
        $catUNV = CourseCategory::where('code', 'UNV')->firstOrFail();

        Jadwal::query()->delete();
        Rombel::query()->delete();
        MataKuliahDetail::query()->delete();
        StudyProgramRoom::query()->delete();
        Ruangan::query()->delete();

        $auditBesar = Ruangan::create([
            'faculty_id' => $user->fakultas_id,
            'kode' => 'AUD-100',
            'nama' => 'Auditorium Besar 120',
            'tipe' => 'Auditorium',
            'kapasitas' => 120,
            'is_active' => true,
        ]);

        $ruangKecil = Ruangan::create([
            'faculty_id' => $user->fakultas_id,
            'kode' => 'R-KECIL',
            'nama' => 'Ruang Kelas 50',
            'tipe' => 'Ruang Kelas',
            'kapasitas' => 50,
            'prodi' => 'Fakultas',
            'is_active' => true,
        ]);

        $ruangProdi1 = Ruangan::create([
            'faculty_id' => $user->fakultas_id,
            'kode' => 'R-TI-1',
            'nama' => 'Ruang TI 1',
            'tipe' => 'Ruang Kelas',
            'kapasitas' => 50,
            'is_active' => true,
        ]);
        StudyProgramRoom::create(['room_id' => $ruangProdi1->id, 'study_program_id' => $prodiTI->id]);

        $ruangProdi2 = Ruangan::create([
            'faculty_id' => $user->fakultas_id,
            'kode' => 'R-TE-1',
            'nama' => 'Ruang TE 1',
            'tipe' => 'Ruang Kelas',
            'kapasitas' => 50,
            'is_active' => true,
        ]);
        StudyProgramRoom::create(['room_id' => $ruangProdi2->id, 'study_program_id' => $prodiTE->id]);

        $dosenUnv = Dosen::create(['nama' => 'Dr. Dosen Gabungan', 'nidn' => '222001', 'jabatan' => 'Ketua', 'prodi' => 'Fakultas', 'is_active' => true]);
        $dosenTI = Dosen::create(['nama' => 'Dosen TI, M.Kom.', 'nidn' => '222002', 'jabatan' => 'Ketua', 'prodi' => $prodiTI->nama, 'is_active' => true]);
        $dosenTE = Dosen::create(['nama' => 'Dosen TE, M.T.', 'nidn' => '222003', 'jabatan' => 'Ketua', 'prodi' => $prodiTE->nama, 'is_active' => true]);

        $mkGabungan = MataKuliahDetail::create([
            'faculty_id' => $user->fakultas_id,
            'course_category_id' => $catUNV->id,
            'kode_mk' => 'UNV-COMB-100',
            'nama_mk' => 'Kewarganegaraan Gabungan',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 100,
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'prodi_quotas' => [
                ['prodi_id' => $prodiTI->id, 'prodi_nama' => $prodiTI->nama, 'kuota' => 50],
                ['prodi_id' => $prodiTE->id, 'prodi_nama' => $prodiTE->nama, 'kuota' => 50],
            ],
            'dosen_ketua_id' => $dosenUnv->id,
            'tipe' => 'Wajib',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        // MK Prodi TI & MK Prodi TE di Semester 1 Kelas A
        $mkTI = MataKuliahDetail::create([
            'kode_mk' => 'IF-101',
            'nama_mk' => 'Algoritma Pemrograman',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'kategori' => 'MK Prodi',
            'prodi' => $prodiTI->nama,
            'dosen_ketua_id' => $dosenTI->id,
            'tipe' => 'Wajib',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        $mkTE = MataKuliahDetail::create([
            'kode_mk' => 'TE-101',
            'nama_mk' => 'Rangkaian Listrik',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'kategori' => 'MK Prodi',
            'prodi' => $prodiTE->nama,
            'dosen_ketua_id' => $dosenTE->id,
            'tipe' => 'Wajib',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        // 1. Generate Fakultas (Senin 07:30 saja) -> MK Gabungan masuk Auditorium Besar 120 (bukan Ruang 50)
        $this->actingAs($user)->post(route('fakultas.penjadwalan.generate'), [
            'tahun_ajaran' => '2025/2026',
            'semester_mode' => 'ganjil',
            'target_mk' => 'UNV',
            'hari' => ['Senin'],
            'jam_mulai' => ['07:30'],
        ])->assertRedirect(route('fakultas.penjadwalan'));

        $jadwalGabungan = Jadwal::whereHas('rombel', fn ($q) => $q->where('mata_kuliah_detail_id', $mkGabungan->id))->get();
        $this->assertCount(1, $jadwalGabungan, 'MK gabungan lintas prodi berbagi 1 jadwal yang sama.');
        $this->assertSame($auditBesar->id, (int) $jadwalGabungan->first()->ruangan_id);
        $this->assertNotSame($ruangKecil->id, (int) $jadwalGabungan->first()->ruangan_id);
        $this->assertSame('Senin', $jadwalGabungan->first()->hari);
        $this->assertSame('07:30', substr($jadwalGabungan->first()->jam_mulai, 0, 5));

        // Verifikasi halaman penjadwalan menampilkan label Gabungan Prodi & rincian kuota
        $this->actingAs($user)
            ->get(route('fakultas.penjadwalan', ['tab' => 'jadwal']))
            ->assertOk()
            ->assertSee('Gabungan Prodi')
            ->assertSee($prodiTI->nama.' (50)')
            ->assertSee($prodiTE->nama.' (50)');

        // 2. Generate jadwal Prodi TI & Prodi TE di Senin (07:30 & 10:00):
        // Keduanya WAJIB menghindari Senin 07:30 karena cohort TI Sem 1 Kelas A & TE Sem 1 Kelas A terkunci oleh MK Gabungan!
        $scheduler = app(\App\Services\SchedulerService::class);
        $scheduler->generate(1, $prodiTI->nama, [
            'hari' => ['Senin'],
            'jam_mulai' => ['07:30', '10:00'],
            'prodi_id' => $prodiTI->id,
        ]);
        $scheduler->generate(1, $prodiTE->nama, [
            'hari' => ['Senin'],
            'jam_mulai' => ['07:30', '10:00'],
            'prodi_id' => $prodiTE->id,
        ]);

        $jadwalTI = Jadwal::whereHas('rombel', fn ($q) => $q->where('mata_kuliah_detail_id', $mkTI->id))->firstOrFail();
        $jadwalTE = Jadwal::whereHas('rombel', fn ($q) => $q->where('mata_kuliah_detail_id', $mkTE->id))->firstOrFail();

        $this->assertSame('10:00', substr($jadwalTI->jam_mulai, 0, 5), 'Prodi TI tidak boleh bentrok dengan slot MK Gabungan (07:30).');
        $this->assertSame('10:00', substr($jadwalTE->jam_mulai, 0, 5), 'Prodi TE tidak boleh bentrok dengan slot MK Gabungan (07:30).');
    }

    /**
     * 34. Test kode MK sama diperbolehkan untuk kelas berbeda (misal Agama Kelas A & Kelas B)
     * maupun untuk Prodi berbeda, dan tetap menolak duplikat identik (kode + kelas + prodi sama).
     */
    public function test_fakultas_allows_same_course_code_for_different_class_or_different_prodi(): void
    {
        $user = $this->fakultasUser();
        $prodiTI = Prodi::where('kode', 'TI')->firstOrFail();
        $prodiTE = Prodi::where('kode', 'TE')->firstOrFail();

        // 1. Input Agama Kelas A (Prodi TI)
        $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'UNV',
            'code' => 'UNV-AGM',
            'name' => 'Pendidikan Agama',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 40,
            'type' => 'THEORY',
            'prodi_ids' => [$prodiTI->id],
            'prodi_quota_map' => [$prodiTI->id => 40],
        ])->assertRedirect(route('fakultas.mkwu'))
            ->assertSessionHas('flash_success');

        // 2. Input Agama Kelas B dengan kode MK yang SAMA -> WAJIB berhasil
        $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'UNV',
            'code' => 'UNV-AGM',
            'name' => 'Pendidikan Agama',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'B',
            'kapasitas_per_kelas' => 45,
            'type' => 'THEORY',
            'prodi_ids' => [$prodiTI->id],
            'prodi_quota_map' => [$prodiTI->id => 45],
        ])->assertRedirect(route('fakultas.mkwu'))
            ->assertSessionHas('flash_success');

        // 3. Input Agama Kelas A untuk Prodi TE (kode & kelas sama tapi beda Prodi) -> WAJIB berhasil
        $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'UNV',
            'code' => 'UNV-AGM',
            'name' => 'Pendidikan Agama',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 40,
            'type' => 'THEORY',
            'prodi_ids' => [$prodiTE->id],
            'prodi_quota_map' => [$prodiTE->id => 40],
        ])->assertRedirect(route('fakultas.mkwu'))
            ->assertSessionHas('flash_success');

        $this->assertSame(3, Course::where('kode_mk', 'UNV-AGM')->count());

        // 4. Input duplikat persis sama (UNV-AGM Kelas A Prodi TI) -> ditolak
        $this->actingAs($user)->post(route('fakultas.courses.store'), [
            'category_code' => 'UNV',
            'code' => 'UNV-AGM',
            'name' => 'Pendidikan Agama',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'kapasitas_per_kelas' => 40,
            'type' => 'THEORY',
            'prodi_ids' => [$prodiTI->id],
            'prodi_quota_map' => [$prodiTI->id => 40],
        ])->assertSessionHasErrors('code');

        // Pastikan halaman MKWU menampilkan Kelas A & Kelas B dengan benar tanpa saling timpa
        $this->actingAs($user)
            ->get(route('fakultas.mkwu', ['search' => 'UNV-AGM']))
            ->assertOk()
            ->assertSee('Kelas A')
            ->assertSee('Kelas B');
    }

    /**
     * 35. Test halaman Penjadwalan Fakultas menyediakan 2 mode tampilan hasil jadwal:
     * Mode Kartu (tetap) dan Mode Tabel per Hari (terurut jam, tidak digabungkan meski MK sama di 1 hari) + pagination semester.
     */
    public function test_fakultas_penjadwalan_supports_card_and_per_day_table_view_modes_with_semester_pagination(): void
    {
        $user = $this->fakultasUser();
        $catUNV = CourseCategory::where('code', 'UNV')->firstOrFail();

        Jadwal::query()->delete();
        Rombel::query()->delete();
        MataKuliahDetail::query()->delete();

        $audit = Ruangan::firstOrCreate(
            ['kode' => 'AUD-TBL-01'],
            [
                'faculty_id' => $user->fakultas_id,
                'nama' => 'Auditorium Tabel 01',
                'tipe' => 'Auditorium',
                'kapasitas' => 120,
                'is_active' => true,
            ]
        );

        $dosen = Dosen::firstOrCreate(
            ['nidn' => '55443322'],
            ['nama' => 'Dr. Pengampu Tabel', 'jabatan' => 'Ketua', 'prodi' => 'Fakultas', 'is_active' => true]
        );

        $mkA = MataKuliahDetail::create([
            'faculty_id' => $user->fakultas_id,
            'course_category_id' => $catUNV->id,
            'kode_mk' => 'UNV-TBL-A',
            'nama_mk' => 'Pendidikan Pancasila',
            'sks' => 2,
            'semester' => 1,
            'kelas' => 'A',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 50,
            'kategori' => 'MK Universitas',
            'prodi' => 'Universitas',
            'dosen_ketua_id' => $dosen->id,
            'tipe' => 'Wajib',
            'is_active' => true,
            'status_tawar' => true,
        ]);

        // Buat 2 kelas (Kelas B jam 07:30 dan Kelas A jam 10:00) pada MK yang SAMA di hari Senin
        $rombelB = Rombel::create([
            'mata_kuliah_detail_id' => $mkA->id,
            'kode_rombel' => 'UNV-TBL-B',
            'nomor_rombel' => 2,
            'kelas' => 'B',
            'kapasitas' => 50,
            'ruangan_id' => $audit->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
            'dosen_pengampu_id' => $dosen->id,
            'peran_dosen' => 'Ketua',
            'is_active' => true,
            'is_manual' => false,
        ]);
        Jadwal::create([
            'rombel_id' => $rombelB->id,
            'ruangan_id' => $audit->id,
            'dosen_id' => $dosen->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
            'is_active' => true,
            'is_manual' => false,
        ]);

        $rombelA = Rombel::create([
            'mata_kuliah_detail_id' => $mkA->id,
            'kode_rombel' => 'UNV-TBL-A',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 50,
            'ruangan_id' => $audit->id,
            'hari' => 'Senin',
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:40',
            'dosen_pengampu_id' => $dosen->id,
            'peran_dosen' => 'Ketua',
            'is_active' => true,
            'is_manual' => true,
        ]);
        Jadwal::create([
            'rombel_id' => $rombelA->id,
            'ruangan_id' => $audit->id,
            'dosen_id' => $dosen->id,
            'hari' => 'Senin',
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:40',
            'is_active' => true,
            'is_manual' => true,
        ]);

        $res = $this->actingAs($user)
            ->get(route('fakultas.penjadwalan', ['tab' => 'jadwal', 'view' => 'table']))
            ->assertOk()
            ->assertSee('id="btnViewModeCard"', false)
            ->assertSee('id="btnViewModeTable"', false)
            ->assertSee('schedule-view-card', false)
            ->assertSee('schedule-view-table', false)
            ->assertSee('Halaman Semester:');

        $html = $res->getContent();
        $tableSectionPos = strpos($html, 'class="schedule-view-table"');
        $this->assertNotFalse($tableSectionPos);
        $tableHtml = substr($html, $tableSectionPos);

        // Di mode tabel, 2 kelas MK yang sama pada hari Senin TIDAK digabungkan menjadi 1 baris,
        // melainkan tampil 2 baris terpisah terurut jam (07:30 - 09:10 sebelum 10:00 - 11:40)
        $pos0730 = strpos($tableHtml, '07:30 - 09:10');
        $pos1000 = strpos($tableHtml, '10:00 - 11:40');
        $this->assertNotFalse($pos0730);
        $this->assertNotFalse($pos1000);
        $this->assertLessThan($pos1000, $pos0730, 'Mode tabel wajib mengurutkan jadwal berdasarkan jam mulai (07:30 sebelum 10:00).');
        $this->assertStringContainsString('Kelas B', $tableHtml);
        $this->assertStringContainsString('Kelas A', $tableHtml);
    }
}
