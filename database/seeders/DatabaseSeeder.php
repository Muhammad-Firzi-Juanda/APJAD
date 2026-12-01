<?php

namespace Database\Seeders;

use App\Models\AccountGenerationHistory;
use App\Models\CatatanEvaluasiJadwal;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jurusan;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with current master data (excluding generated schedules).
     */
    public function run(): void
    {
        // 1. Master Data Organisasi
        $fakultas = Fakultas::updateOrCreate(
            ['kode' => 'FTTK'],
            [
                'nama' => 'Fakultas Teknik dan Teknologi Kemaritiman',
                'dekan' => null,
                'status' => Fakultas::STATUS_ACTIVE,
            ]
        );

        $jurusanTEI = Jurusan::updateOrCreate(
            ['kode' => 'TEI'],
            [
                'nama' => 'Teknik Elektro dan Teknik Informatika',
                'fakultas_id' => $fakultas->id,
                'kajur' => 'Ketua Jurusan TEI',
                'status' => Jurusan::STATUS_ACTIVE,
            ]
        );

        $prodiTI = Prodi::updateOrCreate(
            ['kode' => 'TI'],
            [
                'nama' => 'S1 Teknik Informatika',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTEI->id,
                'kaprodi' => 'Kaprodi TI',
                'status' => Prodi::STATUS_ACTIVE,
            ]
        );

        $prodiTE = Prodi::updateOrCreate(
            ['kode' => 'TE'],
            [
                'nama' => 'S1 Teknik Elektro',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTEI->id,
                'kaprodi' => 'Kaprodi TE',
                'status' => Prodi::STATUS_ACTIVE,
            ]
        );

        $jurusanTIM = Jurusan::updateOrCreate(
            ['kode' => 'TIM'],
            [
                'nama' => 'Teknik Industri Maritim',
                'fakultas_id' => $fakultas->id,
                'kajur' => 'Ketua Jurusan TIM',
                'status' => Jurusan::STATUS_ACTIVE,
            ]
        );

        Prodi::updateOrCreate(
            ['kode' => 'TP'],
            [
                'nama' => 'S1 Teknik Perkapalan',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTIM->id,
                'kaprodi' => 'Kaprodi TP',
                'status' => Prodi::STATUS_ACTIVE,
            ]
        );

        Prodi::updateOrCreate(
            ['kode' => 'TIND'],
            [
                'nama' => 'S1 Teknik Industri',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTIM->id,
                'kaprodi' => 'Kaprodi TIND',
                'status' => Prodi::STATUS_ACTIVE,
            ]
        );

        Prodi::updateOrCreate(
            ['kode' => 'KIM'],
            [
                'nama' => 'S1 Kimia',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTIM->id,
                'kaprodi' => 'Kaprodi KIM',
                'status' => Prodi::STATUS_ACTIVE,
            ]
        );

        $jurusanTSP = Jurusan::updateOrCreate(
            ['kode' => 'TSP'],
            [
                'nama' => 'Teknik Sipil dan Perencanaan',
                'fakultas_id' => $fakultas->id,
                'kajur' => 'Ketua Jurusan TSP',
                'status' => Jurusan::STATUS_ACTIVE,
            ]
        );

        Prodi::updateOrCreate(
            ['kode' => 'TS'],
            [
                'nama' => 'S1 Teknik Sipil',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTSP->id,
                'kaprodi' => 'Kaprodi TS',
                'status' => Prodi::STATUS_ACTIVE,
            ]
        );

        Prodi::updateOrCreate(
            ['kode' => 'PWK'],
            [
                'nama' => 'S1 Perencanaan Wilayah dan Kota',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTSP->id,
                'kaprodi' => 'Kaprodi PWK',
                'status' => Prodi::STATUS_ACTIVE,
            ]
        );

        Prodi::updateOrCreate(
            ['kode' => 'ARS'],
            [
                'nama' => 'S1 Arsitektur',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTSP->id,
                'kaprodi' => 'Kaprodi ARS',
                'status' => Prodi::STATUS_ACTIVE,
            ]
        );

        // 2. Akun Pengguna (sesuai data database saat ini)
        $superAdminEmail = (string) config('apjad.super_admin.email', 'adminS@apjad.com');
        $superAdminName = (string) config('apjad.super_admin.name', 'Pak Suharto');
        $superAdminPassword = (string) config('apjad.super_admin.password', 'admin123');

        $adminEmail = (string) config('apjad.admin.email', 'adminA@apjad.com');
        $adminName = (string) config('apjad.admin.name', 'Pak Sukarno');
        $adminPassword = (string) config('apjad.admin.password', 'admin123');

        User::where('role', 'Super Admin')
            ->where('email', '!=', $superAdminEmail)
            ->delete();

        User::where('role', 'Admin')
            ->where('email', '!=', $adminEmail)
            ->delete();

        $superAdminUser = User::updateOrCreate(
            ['email' => $superAdminEmail],
            [
                'nama' => $superAdminName,
                'password' => Hash::make($superAdminPassword),
                'role' => 'Super Admin',
                'fakultas_id' => null,
                'jurusan_id' => null,
                'prodi_id' => null,
                'status' => 'aktif',
                'must_change_password' => false,
            ]
        );

        $adminUser = User::updateOrCreate(
            ['email' => $adminEmail],
            [
                'nama' => $adminName,
                'password' => Hash::make($adminPassword),
                'role' => 'Admin',
                'fakultas_id' => null,
                'jurusan_id' => null,
                'prodi_id' => null,
                'status' => 'aktif',
                'must_change_password' => false,
            ]
        );

        $jurusanUser = User::updateOrCreate(
            ['email' => 'adminJ@apjad.com'],
            [
                'nama' => 'Mas Ganjar',
                'nuptk' => '223344556601',
                'no_hp' => '081270002201',
                'password' => Hash::make('password123'),
                'role' => 'Jurusan',
                'jabatan' => 'Ketua Jurusan',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTEI->id,
                'prodi_id' => null,
                'status' => 'aktif',
                'must_change_password' => false,
            ]
        );

        User::updateOrCreate(
            ['email' => 'adminF@apjad.com'],
            [
                'nama' => 'Mas Wowo',
                'nuptk' => '112233445502',
                'no_hp' => '081270001102',
                'password' => Hash::make('password123'),
                'role' => 'Fakultas',
                'jabatan' => 'Wakil Dekan',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => null,
                'prodi_id' => null,
                'status' => 'aktif',
                'must_change_password' => false,
            ]
        );

        $prodiTiUser = User::updateOrCreate(
            ['email' => 'adminP@apjad.com'],
            [
                'nama' => 'Mas Anies',
                'nuptk' => '334455667701',
                'no_hp' => '081270003301',
                'password' => Hash::make('password123'),
                'role' => 'Prodi',
                'jabatan' => 'Ketua Program Studi',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTEI->id,
                'prodi_id' => $prodiTI->id,
                'status' => 'aktif',
                'must_change_password' => false,
            ]
        );

        User::updateOrCreate(
            ['email' => 'adminPTE@apjad.com'],
            [
                'nama' => 'Mas Bahliel',
                'password' => Hash::make('admin123'),
                'role' => 'Prodi',
                'jabatan' => 'Ketua Program Studi',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTEI->id,
                'prodi_id' => $prodiTE->id,
                'status' => 'aktif',
                'must_change_password' => false,
                'created_by' => $adminUser->id,
                'updated_by' => $adminUser->id,
            ]
        );

        // 3. Master Data Dosen (31 dosen saat ini)
        $dosens = [
            ['inisial' => 'MB', 'nama' => 'Martaleli Bettiza', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'NN', 'nama' => 'Nerfita Nikentari', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'NR', 'nama' => 'Nola Ritha', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'MRR', 'nama' => 'Muhamad Radzi Rathomi', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'NH', 'nama' => 'Nurul Hayaty', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'FI', 'nama' => 'Feri Irawan', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'NE', 'nama' => 'Nolan Efranda', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'FM', 'nama' => 'Fortia Magfira', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'MP', 'nama' => 'Marisha Pertiwi', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'NF', 'nama' => 'Nurfalinda', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'RH', 'nama' => 'Rifaldi Herikson', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'FC', 'nama' => 'Ferdi Chahyadi', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'TM', 'nama' => 'Tekad Matulatan', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'HK', 'nama' => 'Hendra Kurniawan', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'NFF', 'nama' => 'Novrizal Fattah Fahmitra', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'BES', 'nama' => 'Berta Erwin SLAM', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'MF', 'nama' => 'Muhamad Fadli', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'NW', 'nama' => 'Nancy Willian', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'RP', 'nama' => 'Rozef Pramana', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'SY', 'nama' => 'Sepli Yandri', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'PA', 'nama' => 'Pipin Armita', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'SM', 'nama' => 'Suparman Manjan', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'ZE', 'nama' => 'Zulfan Efendi', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'RBP', 'nama' => 'Robby Patria', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'MZ', 'nama' => 'Muzahar', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'DN', 'nama' => 'Deny Nusyirwan', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'FID', 'nama' => 'Fadliyah Idris', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'EP', 'nama' => 'Eko Prayetno', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'MFFF', 'nama' => 'Muhammad Fajar Fajri Fardilah', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'TK', 'nama' => 'Tety Kumalasari', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
            ['inisial' => 'TD', 'nama' => 'Thamrin Dahlan', 'jabatan' => 'Ketua & Anggota', 'prodi' => null, 'is_active' => true],
        ];

        foreach ($dosens as $d) {
            Dosen::updateOrCreate(
                ['nama' => $d['nama']],
                [
                    'inisial' => $d['inisial'],
                    'jabatan' => $d['jabatan'],
                    'prodi' => $d['prodi'],
                    'is_active' => $d['is_active'],
                ]
            );
        }

        // 4. Ruangan, Laboratorium, Kategori MK, Alokasi Prodi, dan Mata Kuliah
        $this->call([
            RuanganSeeder::class,
            FakultasModuleSeeder::class,
            MataKuliahSeeder::class,
        ]);

        // 5. Histori Generate Akun
        AccountGenerationHistory::updateOrCreate(
            ['idempotency_key' => 'accafdb6-7577-46bb-9417-f24a986d9f10'],
            [
                'user_id' => $adminUser->id,
                'actor_name' => 'Admin Akun',
                'actor_role' => 'Admin',
                'file_name' => 'template-generate-akun-apjad.xlsx',
                'password_method' => 'auto',
                'total_processed' => 5,
                'total_created' => 5,
                'total_failed' => 0,
                'count_fakultas' => 2,
                'count_jurusan' => 1,
                'count_prodi' => 2,
                'error_summary' => [],
                'created_accounts_summary' => [
                    ['id' => 13, 'nama' => 'Martaleli Ibet', 'role' => 'Fakultas', 'email' => 'martaleli@fttk.ac.id', 'no_hp' => '82177642122', 'nuptk' => '11223344', 'jabatan' => 'Dekan', 'prodi_nama' => '-', 'jurusan_nama' => '-', 'fakultas_nama' => 'Fakultas Teknik dan Teknologi Kemaritiman (FTTK)'],
                    ['id' => 14, 'nama' => 'Sitimah Laila', 'role' => 'Fakultas', 'email' => 'sitimah@fttk.ac.id', 'no_hp' => '82377564312', 'nuptk' => '73123790', 'jabatan' => 'Wakil Dekan', 'prodi_nama' => '-', 'jurusan_nama' => '-', 'fakultas_nama' => 'Fakultas Teknik dan Teknologi Kemaritiman (FTTK)'],
                    ['id' => 15, 'nama' => 'Rizal Ferdi', 'role' => 'Jurusan', 'email' => 'rizal@fttk.ac.id', 'no_hp' => '81289903321', 'nuptk' => '34562199', 'jabatan' => 'Ketua Jurusan', 'prodi_nama' => '-', 'jurusan_nama' => 'Teknik Elektro dan Teknik Informatika', 'fakultas_nama' => 'Fakultas Teknik dan Teknologi Kemaritiman (FTTK)'],
                    ['id' => 16, 'nama' => 'Feri Irawan', 'role' => 'Prodi', 'email' => 'feri@fttk.ac.id', 'no_hp' => '85231890716', 'nuptk' => '67784354', 'jabatan' => 'Ketua Program Studi', 'prodi_nama' => 'S1 Teknik Informatika', 'jurusan_nama' => 'Teknik Elektro dan Teknik Informatika', 'fakultas_nama' => 'Fakultas Teknik dan Teknologi Kemaritiman (FTTK)'],
                    ['id' => 17, 'nama' => 'Holland Budi', 'role' => 'Prodi', 'email' => 'holland@fttk.ac.id', 'no_hp' => '82288904366', 'nuptk' => '54378851', 'jabatan' => 'Ketua Program Studi', 'prodi_nama' => 'S1 Teknik Elektro', 'jurusan_nama' => 'Teknik Elektro dan Teknik Informatika', 'fakultas_nama' => 'Fakultas Teknik dan Teknologi Kemaritiman (FTTK)'],
                ],
            ]
        );

        AccountGenerationHistory::updateOrCreate(
            ['idempotency_key' => 'dummy-seed-batch-001'],
            [
                'user_id' => $superAdminUser->id,
                'actor_name' => 'Super Admin',
                'actor_role' => 'Super Admin',
                'file_name' => 'template-generate-akun-apjad-fttk.xlsx',
                'password_method' => 'auto',
                'total_processed' => 4,
                'total_created' => 4,
                'total_failed' => 0,
                'count_fakultas' => 1,
                'count_jurusan' => 1,
                'count_prodi' => 2,
                'error_summary' => [],
                'created_accounts_summary' => [
                    ['nama' => 'Martaleli Bettiza, S.Kom., M.Sc.', 'role' => 'Fakultas', 'email' => 'martaleli@fttk.ac.id', 'jabatan' => 'Dekan', 'prodi_nama' => '-', 'jurusan_nama' => '-', 'fakultas_nama' => 'Fakultas Teknik dan Teknologi Kemaritiman'],
                    ['nama' => 'Revi Aedrian, S.T., M.Kom.', 'role' => 'Jurusan', 'email' => 'randtian@gmail.com', 'jabatan' => 'Ketua Jurusan', 'prodi_nama' => '-', 'jurusan_nama' => 'Teknik Elektro dan Teknik Informatika', 'fakultas_nama' => 'Fakultas Teknik dan Teknologi Kemaritiman'],
                    ['nama' => 'Feri Irawan, S.Kom., M.T.', 'role' => 'Prodi', 'email' => 'prodi@apjad.com', 'jabatan' => 'Ketua Program Studi', 'prodi_nama' => 'S1 Teknik Informatika', 'jurusan_nama' => 'Teknik Elektro dan Teknik Informatika', 'fakultas_nama' => 'Fakultas Teknik dan Teknologi Kemaritiman'],
                    ['nama' => 'Ir. Tonny Suhendra, S.T., M.Cs.', 'role' => 'Prodi', 'email' => 'feri@fttk.ac.id', 'jabatan' => 'Ketua Program Studi', 'prodi_nama' => 'S1 Teknik Elektro', 'jurusan_nama' => 'Teknik Elektro dan Teknik Informatika', 'fakultas_nama' => 'Fakultas Teknik dan Teknologi Kemaritiman'],
                ],
            ]
        );

        // 6. Catatan Evaluasi Jadwal (non-jadwal-generated)
        CatatanEvaluasiJadwal::updateOrCreate(
            ['judul' => 'Peninjauan Kapasitas Ruang Kelas Semester 1'],
            [
                'jurusan_id' => $jurusanTEI->id,
                'prodi_id' => $prodiTI->id,
                'jadwal_id' => null,
                'user_id_pengirim' => $jurusanUser->id,
                'kategori' => 'Ketidaksesuaian ruangan',
                'catatan_rekomendasi' => 'Mohon periksa kembali kecukupan kursi untuk kelas paralel Kalkulus 1 pada hari Senin pagi.',
                'status' => 'Menunggu tanggapan',
                'tanggapan_prodi' => 'sudah',
                'user_id_penanggap' => $prodiTiUser->id,
                'ditanggapi_pada' => '2026-11-18 13:18:20',
            ]
        );

        CatatanEvaluasiJadwal::updateOrCreate(
            ['judul' => 'Verifikasi Distribusi Jam Mengajar Dosen Lab'],
            [
                'jurusan_id' => $jurusanTEI->id,
                'prodi_id' => $prodiTI->id,
                'jadwal_id' => null,
                'user_id_pengirim' => $jurusanUser->id,
                'kategori' => 'Permintaan pemeriksaan ulang',
                'catatan_rekomendasi' => 'Pastikan sesi praktikum Pemrograman memakai Laboratorium yang sudah dialokasikan Fakultas.',
                'status' => 'Ditanggapi',
                'tanggapan_prodi' => 'Sudah disesuaikan dengan alokasi Lab TI dan Lab Simulasi dari Fakultas.',
                'user_id_penanggap' => $prodiTiUser->id,
                'ditanggapi_pada' => '2026-11-23 00:47:19',
            ]
        );
    }
}
