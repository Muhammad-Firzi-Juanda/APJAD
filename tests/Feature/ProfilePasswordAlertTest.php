<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Fakultas;
use App\Models\Jurusan;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilePasswordAlertTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{User, string}>
     */
    private function createUsersForAllRoles(): array
    {
        $fakultas = Fakultas::create([
            'kode' => 'FTTK',
            'nama' => 'Fakultas Teknik',
            'status' => 'ACTIVE',
        ]);

        $jurusan = Jurusan::create([
            'fakultas_id' => $fakultas->id,
            'kode' => 'JTI',
            'nama' => 'Jurusan Teknik Informatika',
            'status' => 'ACTIVE',
        ]);

        $prodi = Prodi::create([
            'fakultas_id' => $fakultas->id,
            'jurusan_id' => $jurusan->id,
            'kode' => 'TI',
            'nama' => 'Teknik Informatika',
            'jenjang' => 'S1',
            'status' => 'ACTIVE',
        ]);

        return [
            'Super Admin' => [
                User::create([
                    'nama' => 'Super Admin Alert',
                    'email' => 'sa.alert@test.com',
                    'password' => Hash::make('oldpass123'),
                    'role' => UserRole::SUPER_ADMIN,
                ]),
                route('dashboard'),
            ],
            'Admin' => [
                User::create([
                    'nama' => 'Admin Alert',
                    'email' => 'admin.alert@test.com',
                    'password' => Hash::make('oldpass123'),
                    'role' => UserRole::ADMIN,
                ]),
                route('dashboard'),
            ],
            'Fakultas' => [
                User::create([
                    'nama' => 'Fakultas Alert',
                    'email' => 'fakultas.alert@test.com',
                    'password' => Hash::make('oldpass123'),
                    'role' => UserRole::FAKULTAS,
                    'fakultas_id' => $fakultas->id,
                ]),
                route('fakultas.dashboard'),
            ],
            'Jurusan' => [
                User::create([
                    'nama' => 'Jurusan Alert',
                    'email' => 'jurusan.alert@test.com',
                    'password' => Hash::make('oldpass123'),
                    'role' => UserRole::JURUSAN,
                    'fakultas_id' => $fakultas->id,
                    'jurusan_id' => $jurusan->id,
                ]),
                route('jurusan.dashboard'),
            ],
            'Prodi' => [
                User::create([
                    'nama' => 'Prodi Alert',
                    'email' => 'prodi.alert@test.com',
                    'password' => Hash::make('oldpass123'),
                    'role' => UserRole::PRODI,
                    'fakultas_id' => $fakultas->id,
                    'jurusan_id' => $jurusan->id,
                    'prodi_id' => $prodi->id,
                ]),
                route('prodi.dashboard'),
            ],
        ];
    }

    public function test_every_role_gets_error_and_success_alert_when_changing_password_via_edit_profile(): void
    {
        $roleUsers = $this->createUsersForAllRoles();

        foreach ($roleUsers as $roleLabel => [$user, $dashboardUrl]) {
            // 1. Gagal: password lama salah
            $failWrongOld = $this->actingAs($user)
                ->from($dashboardUrl)
                ->post(route('profile.update'), [
                    'nama' => $user->nama,
                    'email' => $user->email,
                    'password_lama' => 'salah999',
                    'password_baru' => 'newpass123',
                    'password_baru_confirmation' => 'newpass123',
                ]);

            $failWrongOld->assertRedirect($dashboardUrl);
            $failWrongOld->assertSessionHas('profile_alert.type', 'error');
            $failWrongOld->assertSessionHas('profile_alert.title', 'Gagal Mengubah Password');

            // Pastikan alert toast ter-render di halaman role tersebut tanpa popup OK
            $this->actingAs($user)
                ->withSession(['profile_alert' => session('profile_alert')])
                ->get($dashboardUrl)
                ->assertOk()
                ->assertSee('globalProfileAlertToast')
                ->assertSee('Gagal Mengubah Password')
                ->assertDontSee('globalProfileAlertModal');

            // 2. Gagal: konfirmasi password tidak cocok
            $failMismatch = $this->actingAs($user)
                ->from($dashboardUrl)
                ->post(route('profile.update'), [
                    'nama' => $user->nama,
                    'email' => $user->email,
                    'password_lama' => 'oldpass123',
                    'password_baru' => 'newpass123',
                    'password_baru_confirmation' => 'beda12345',
                ]);

            $failMismatch->assertRedirect($dashboardUrl);
            $failMismatch->assertSessionHas('profile_alert.type', 'error');
            $failMismatch->assertSessionHas('flash_error');

            // 3. Berhasil: ganti password valid
            $successRes = $this->actingAs($user)
                ->from($dashboardUrl)
                ->post(route('profile.update'), [
                    'nama' => $user->nama,
                    'email' => $user->email,
                    'password_lama' => 'oldpass123',
                    'password_baru' => 'newpass123',
                    'password_baru_confirmation' => 'newpass123',
                ]);

            $successRes->assertRedirect($dashboardUrl);
            $successRes->assertSessionHas('profile_alert.type', 'success');
            $successRes->assertSessionHas('profile_alert.title', 'Password Berhasil Diubah');

            $user->refresh();
            $this->assertTrue(
                Hash::check('newpass123', $user->password),
                "Password seharusnya berhasil berubah untuk role {$roleLabel}"
            );

            $this->actingAs($user)
                ->withSession(['profile_alert' => session('profile_alert')])
                ->get($dashboardUrl)
                ->assertOk()
                ->assertSee('globalProfileAlertToast')
                ->assertSee('Password Berhasil Diubah')
                ->assertSee('chk-toggle-all-profile-passwords')
                ->assertSee('toggleEditProfilePasswords');
        }
    }
}
