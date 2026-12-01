<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Fakultas;
use App\Models\Jurusan;
use App\Models\Laboratory;
use App\Models\Prodi;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProdiResourceExclusiveAllocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_prodi_role_can_access_and_claim_rooms_and_labs_exclusively(): void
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

        $userFakultas = User::create([
            'nama' => 'Admin Fakultas',
            'email' => 'fk.res@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::FAKULTAS,
            'fakultas_id' => $fakultas->id,
        ]);

        $userTI = User::create([
            'nama' => 'Admin Prodi TI',
            'email' => 'ti.res@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::PRODI,
            'fakultas_id' => $fakultas->id,
            'jurusan_id' => $jurusan->id,
            'prodi_id' => $prodiTI->id,
        ]);

        $userTE = User::create([
            'nama' => 'Admin Prodi TE',
            'email' => 'te.res@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::PRODI,
            'fakultas_id' => $fakultas->id,
            'jurusan_id' => $jurusan->id,
            'prodi_id' => $prodiTE->id,
        ]);

        $room1 = Room::create([
            'faculty_id' => $fakultas->id,
            'code' => 'R-01',
            'name' => 'Ruang 01',
            'capacity' => 40,
            'type' => 'CLASSROOM',
            'status' => 'ACTIVE',
        ]);
        $room2 = Room::create([
            'faculty_id' => $fakultas->id,
            'code' => 'R-02',
            'name' => 'Ruang 02',
            'capacity' => 40,
            'type' => 'CLASSROOM',
            'status' => 'ACTIVE',
        ]);

        $lab1 = Laboratory::create([
            'faculty_id' => $fakultas->id,
            'name' => 'Lab Komputer 1',
            'lab_type' => 'Komputer',
            'capacity' => 30,
            'status' => 'ACTIVE',
        ]);
        $lab2 = Laboratory::create([
            'faculty_id' => $fakultas->id,
            'name' => 'Lab Elektro 1',
            'lab_type' => 'Elektro',
            'capacity' => 30,
            'status' => 'ACTIVE',
        ]);

        // 1. Role selain Prodi (misal Fakultas) ditolak (403)
        $this->actingAs($userFakultas)
            ->get(route('prodi.resources.index'))
            ->assertForbidden();

        // 2. Prodi TI mengakses halaman 2 section (Ruangan & Laboratorium) dan mengklaim Room 1 & Lab 1
        $this->actingAs($userTI)
            ->get(route('prodi.resources.index'))
            ->assertOk()
            ->assertSee('Ruangan Kelas')
            ->assertSee('Laboratorium');

        $this->actingAs($userTI)
            ->post(route('prodi.resources.rooms.claim', $room1))
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_success');

        $this->actingAs($userTI)
            ->post(route('prodi.resources.labs.claim', $lab1))
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'laboratorium']))
            ->assertSessionHas('flash_success');

        // 3. Prodi TE TIDAK BISA mengambil Room 1 / Lab 1 yang sudah milik TI
        $this->actingAs($userTE)
            ->post(route('prodi.resources.rooms.claim', $room1))
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_error');

        $this->actingAs($userTE)
            ->post(route('prodi.resources.labs.claim', $lab1))
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'laboratorium']))
            ->assertSessionHas('flash_error');

        // 4. Prodi TE TIDAK BISA membatalkan alokasi milik Prodi TI (403 Forbidden)
        $this->actingAs($userTE)
            ->delete(route('prodi.resources.rooms.release', $room1))
            ->assertForbidden();

        $this->actingAs($userTE)
            ->delete(route('prodi.resources.labs.release', $lab1))
            ->assertForbidden();

        // 5. Prodi TE BISA mengambil Room 2 & Lab 2 yang masih tersisa
        $this->actingAs($userTE)
            ->post(route('prodi.resources.rooms.claim', $room2))
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_success');

        $this->actingAs($userTE)
            ->post(route('prodi.resources.labs.claim', $lab2))
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'laboratorium']))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseHas('study_program_rooms', ['room_id' => $room1->id, 'study_program_id' => $prodiTI->id]);
        $this->assertDatabaseHas('study_program_rooms', ['room_id' => $room2->id, 'study_program_id' => $prodiTE->id]);
        $this->assertDatabaseHas('study_program_laboratories', ['laboratory_id' => $lab1->id, 'study_program_id' => $prodiTI->id]);
        $this->assertDatabaseHas('study_program_laboratories', ['laboratory_id' => $lab2->id, 'study_program_id' => $prodiTE->id]);

        // 6. Selama Room 1 masih dialokasikan, TIDAK BISA diedit maupun dihapus (harus batalin dulu)
        $this->actingAs($userTI)
            ->put(route('prodi.resources.rooms.update', $room1), [
                'code' => 'R-01',
                'name' => 'Ruang 01 Diedit',
                'capacity' => 50,
            ])
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_error');

        $this->actingAs($userTI)
            ->delete(route('prodi.resources.rooms.destroy', $room1))
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_error');

        $this->assertDatabaseHas('ruangan', ['id' => $room1->id, 'nama' => 'Ruang 01']);

        // 7. Setelah Prodi TI membatalkan alokasi miliknya sendiri, Room 1 BARU BISA diedit dan dihapus
        $this->actingAs($userTI)
            ->delete(route('prodi.resources.rooms.release', $room1))
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('study_program_rooms', ['room_id' => $room1->id, 'study_program_id' => $prodiTI->id]);

        $this->actingAs($userTI)
            ->put(route('prodi.resources.rooms.update', $room1), [
                'code' => 'R-01',
                'name' => 'Ruang 01 Diedit',
                'capacity' => 50,
            ])
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseHas('ruangan', ['id' => $room1->id, 'nama' => 'Ruang 01 Diedit', 'kapasitas' => 50]);

        $this->actingAs($userTI)
            ->delete(route('prodi.resources.rooms.destroy', $room1))
            ->assertRedirect(route('prodi.resources.index', ['tab' => 'ruangan']))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('ruangan', ['id' => $room1->id]);

        // 8. Tab Manajemen Ruangan sudah dihapus dari halaman Penjadwalan
        $this->actingAs($userTI)
            ->get(route('penjadwalan.index'))
            ->assertOk()
            ->assertDontSee('data-tab="tab-ruangan"', false)
            ->assertDontSee('id="tab-ruangan"', false);
    }
}
