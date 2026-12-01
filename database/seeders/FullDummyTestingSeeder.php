<?php

namespace Database\Seeders;

use App\Models\AccountGenerationHistory;
use App\Models\CatatanEvaluasiJadwal;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Jurusan;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\User;
use App\Services\SchedulerService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FullDummyTestingSeeder extends Seeder
{
    /**
     * Isi seluruh data dummy komprehensif untuk keperluan pengujian end-to-end semua role.
     */
    public function run(): void
    {
        // 1. Jalankan DatabaseSeeder utama (Master Data Organisasi, Akun Utama, RuanganSeeder, FakultasModuleSeeder)
        $this->call(DatabaseSeeder::class);

        $fakultas = Fakultas::where('kode', 'FTTK')->firstOrFail();
        $jurusanTEI = Jurusan::where('kode', 'TEI')->firstOrFail();
        $jurusanTIM = Jurusan::where('kode', 'TIM')->firstOrFail();
        $prodiTI = Prodi::where('kode', 'TI')->firstOrFail();
        $prodiTE = Prodi::where('kode', 'TE')->firstOrFail();

        // 2. Pastikan akun operasional memiliki jabatan & atribut lengkap (NUPTK, No HP) untuk diuji
        $operationalUsers = [
            [
                'email' => 'martaleli@fttk.ac.id',
                'nama' => 'Martaleli Bettiza, S.Kom., M.Sc.',
                'nuptk' => '112233445501',
                'no_hp' => '081270001101',
                'password' => Hash::make('password123'),
                'role' => 'Fakultas',
                'jabatan' => 'Dekan',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => null,
                'prodi_id' => null,
                'status' => 'aktif',
                'must_change_password' => false,
            ],
            [
                'email' => 'bdarell@gmail.com',
                'nama' => 'Brian Darell, S.T., M.T.',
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
            ],
            [
                'email' => 'randtian@gmail.com',
                'nama' => 'Revi Aedrian, S.T., M.Kom.',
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
            ],
            [
                'email' => 'rizal@fttk.ac.id',
                'nama' => 'Rizal Ferdi, S.T., M.T.',
                'nuptk' => '223344556602',
                'no_hp' => '081270002202',
                'password' => Hash::make('password123'),
                'role' => 'Jurusan',
                'jabatan' => 'Ketua Jurusan',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTIM->id,
                'prodi_id' => null,
                'status' => 'aktif',
                'must_change_password' => false,
            ],
            [
                'email' => 'prodi@apjad.com',
                'nama' => 'Feri Irawan, S.Kom., M.T.',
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
            ],
            [
                'email' => 'feri@fttk.ac.id',
                'nama' => 'Ir. Tonny Suhendra, S.T., M.Cs.',
                'nuptk' => '334455667702',
                'no_hp' => '081270003302',
                'password' => Hash::make('password123'),
                'role' => 'Prodi',
                'jabatan' => 'Ketua Program Studi',
                'fakultas_id' => $fakultas->id,
                'jurusan_id' => $jurusanTEI->id,
                'prodi_id' => $prodiTE->id,
                'status' => 'aktif',
                'must_change_password' => false,
            ],
        ];

        foreach ($operationalUsers as $uData) {
            User::updateOrCreate(['email' => $uData['email']], $uData);
        }

        // 3. Seed Dosen & Mata Kuliah Dasar (JadwalKuliahSchedulerSeeder)
        $this->call(JadwalKuliahSchedulerSeeder::class);

        // Pastikan seluruh ruangan bawaan tetap aktif setelah JadwalKuliahSchedulerSeeder
        $this->call(RuanganSeeder::class);

        // 4. Lengkapi atribut NIDN, Inisial, Email, dan Telepon Dosen Teknik Informatika & Teknik Elektro
        $dosenLengkap = [
            ['nip' => 'NIP001', 'nidn' => '1001018501', 'inisial' => 'BS', 'nama' => 'Dr. Budi Santoso, S.T., M.T.', 'jabatan' => 'Ketua', 'prodi' => 'Teknik Informatika', 'email' => 'budi.santoso@fttk.ac.id', 'telepon' => '081210000001'],
            ['nip' => 'NIP002', 'nidn' => '1002028602', 'inisial' => 'RW', 'nama' => 'Rina Wijaya, S.T., M.Kom.', 'jabatan' => 'Ketua', 'prodi' => 'Teknik Informatika', 'email' => 'rina.wijaya@fttk.ac.id', 'telepon' => '081210000002'],
            ['nip' => 'NIP003', 'nidn' => '1003038703', 'inisial' => 'AP', 'nama' => 'Agus Pratama, S.Kom., M.Cs.', 'jabatan' => 'Anggota', 'prodi' => 'Teknik Informatika', 'email' => 'agus.pratama@fttk.ac.id', 'telepon' => '081210000003'],
            ['nip' => 'NIP004', 'nidn' => '1004048804', 'inisial' => 'DL', 'nama' => 'Dewi Lestari, S.T., M.T.', 'jabatan' => 'Anggota', 'prodi' => 'Teknik Informatika', 'email' => 'dewi.lestari@fttk.ac.id', 'telepon' => '081210000004'],
            ['nip' => 'NIP005', 'nidn' => '1005058905', 'inisial' => 'FH', 'nama' => 'Fajar Hidayat, S.Kom., M.M.', 'jabatan' => 'Anggota', 'prodi' => 'Teknik Informatika', 'email' => 'fajar.hidayat@fttk.ac.id', 'telepon' => '081210000005'],
            ['nip' => 'NIP006', 'nidn' => '1006068406', 'inisial' => 'SA', 'nama' => 'Siti Aminah, S.T., M.Eng.', 'jabatan' => 'Ketua', 'prodi' => 'Teknik Informatika', 'email' => 'siti.aminah@fttk.ac.id', 'telepon' => '081210000006'],
            ['nip' => 'NIP007', 'nidn' => '1007079007', 'inisial' => 'AS', 'nama' => 'Andi Saputra, S.Kom.', 'jabatan' => 'Anggota', 'prodi' => 'Teknik Informatika', 'email' => 'andi.saputra@fttk.ac.id', 'telepon' => '081210000007'],
            ['nip' => 'NIP008', 'nidn' => '1008089108', 'inisial' => 'MP', 'nama' => 'Maya Puspita, S.T., M.T.', 'jabatan' => 'Anggota', 'prodi' => 'Teknik Informatika', 'email' => 'maya.puspita@fttk.ac.id', 'telepon' => '081210000008'],
            // Dosen Teknik Elektro
            ['nip' => 'NIP101', 'nidn' => '1011018301', 'inisial' => 'RP', 'nama' => 'Rozef Pramana, S.T., M.T.', 'jabatan' => 'Ketua', 'prodi' => 'Teknik Elektro', 'email' => 'rozef.pramana@fttk.ac.id', 'telepon' => '081220000001'],
            ['nip' => 'NIP102', 'nidn' => '1012028502', 'inisial' => 'SY', 'nama' => 'Sepli Yandri, S.T., M.T.', 'jabatan' => 'Ketua', 'prodi' => 'Teknik Elektro', 'email' => 'sepli.yandri@fttk.ac.id', 'telepon' => '081220000002'],
            ['nip' => 'NIP103', 'nidn' => '1013038803', 'inisial' => 'HAK', 'nama' => 'Hollanda Arief Kusuma, S.T., M.Si.', 'jabatan' => 'Anggota', 'prodi' => 'Teknik Elektro', 'email' => 'hollanda.kusuma@fttk.ac.id', 'telepon' => '081220000003'],
            ['nip' => 'NIP104', 'nidn' => '1014049004', 'inisial' => 'TS', 'nama' => 'Tonny Suhendra, S.T., M.Cs.', 'jabatan' => 'Anggota', 'prodi' => 'Teknik Elektro', 'email' => 'tonny.suhendra@fttk.ac.id', 'telepon' => '081220000004'],
        ];

        foreach ($dosenLengkap as $d) {
            Dosen::updateOrCreate(
                ['nip' => $d['nip']],
                array_merge($d, ['is_active' => true])
            );
        }

        // 5. Tambahkan Mata Kuliah Dummy untuk S1 Teknik Elektro
        $dosenMap = Dosen::pluck('id', 'nip');
        $mkElektro = [
            ['TE1101', 'Rangkaian Listrik I', 3, 1, 'Wajib', 'NIP101', 'NIP103', 2, 30, 0],
            ['TE1102', 'Dasar Sistem Tenaga Listrik', 3, 1, 'Wajib', 'NIP102', 'NIP104', 1, 30, 1],
            ['TE2301', 'Elektronika Daya', 3, 3, 'Wajib', 'NIP101', 'NIP104', 1, 30, 1],
            ['TE2302', 'Sistem Kendali Otomatis', 3, 3, 'Wajib', 'NIP102', 'NIP103', 1, 30, 0],
            ['TE3501', 'Mikrokontroler & IoT', 3, 5, 'Wajib', 'NIP103', 'NIP104', 1, 30, 1],
            ['TE3502', 'Transmisi & Distribusi Daya', 2, 5, 'Pilihan', 'NIP101', null, 1, 30, 0],
        ];

        foreach ($mkElektro as [$kode, $nama, $sks, $sem, $tipe, $ketua, $anggota, $jml, $kap, $lab]) {
            MataKuliahDetail::updateOrCreate(
                ['kode_mk' => $kode],
                [
                    'nama_mk' => $nama,
                    'sks' => $sks,
                    'semester' => $sem,
                    'tipe' => $tipe,
                    'prodi' => 'Teknik Elektro',
                    'dosen_ketua_id' => $dosenMap[$ketua] ?? null,
                    'dosen_anggota_id' => $dosenMap[$anggota] ?? null,
                    'jumlah_kelas' => $jml,
                    'kapasitas_per_kelas' => $kap,
                    'butuh_lab' => $lab,
                    'is_active' => 1,
                ]
            );
        }

        // 6. Generate Jadwal Otomatis untuk Semester 1, 3, 5, 7 (Teknik Informatika & Teknik Elektro)
        /** @var SchedulerService $scheduler */
        $scheduler = app(SchedulerService::class);
        foreach ([1, 3, 5, 7] as $sem) {
            $scheduler->generate($sem, 'Teknik Informatika');
        }
        foreach ([1, 3, 5] as $sem) {
            $scheduler->generate($sem, 'Teknik Elektro');
        }

        // 7. Buat Contoh Catatan Evaluasi Jadwal (Monitoring Jurusan -> Prodi)
        $userJurusan = User::where('email', 'randtian@gmail.com')->first();
        $userProdi = User::where('email', 'prodi@apjad.com')->first();
        $firstJadwalTI = Jadwal::whereHas('rombel.mataKuliah', function ($q) {
            $q->where('prodi', 'Teknik Informatika');
        })->first();

        if ($userJurusan && $firstJadwalTI) {
            CatatanEvaluasiJadwal::updateOrCreate(
                [
                    'jurusan_id' => $jurusanTEI->id,
                    'prodi_id' => $prodiTI->id,
                    'judul' => 'Peninjauan Kapasitas Ruang Kelas Semester 1',
                ],
                [
                    'jadwal_id' => $firstJadwalTI->id,
                    'user_id_pengirim' => $userJurusan->id,
                    'kategori' => CatatanEvaluasiJadwal::KATEGORI_KETIDAKSESUAIAN_RUANGAN,
                    'catatan_rekomendasi' => 'Mohon periksa kembali kecukupan kursi untuk kelas paralel Kalkulus 1 pada hari Senin pagi.',
                    'status' => CatatanEvaluasiJadwal::STATUS_MENUNGGU,
                ]
            );

            CatatanEvaluasiJadwal::updateOrCreate(
                [
                    'jurusan_id' => $jurusanTEI->id,
                    'prodi_id' => $prodiTI->id,
                    'judul' => 'Verifikasi Distribusi Jam Mengajar Dosen Lab',
                ],
                [
                    'jadwal_id' => $firstJadwalTI->id,
                    'user_id_pengirim' => $userJurusan->id,
                    'kategori' => CatatanEvaluasiJadwal::KATEGORI_PERMINTAAN_PEMERIKSAAN,
                    'catatan_rekomendasi' => 'Pastikan sesi praktikum Pemrograman memakai Laboratorium yang sudah dialokasikan Fakultas.',
                    'status' => CatatanEvaluasiJadwal::STATUS_DITANGGAPI,
                    'tanggapan_prodi' => 'Sudah disesuaikan dengan alokasi Lab TI dan Lab Simulasi dari Fakultas.',
                    'user_id_penanggap' => $userProdi?->id,
                    'ditanggapi_pada' => now()->subHours(2),
                ]
            );
        }

        // 8. Buat Contoh Riwayat Generate Akun Massal (AccountGenerationHistory)
        $superAdmin = User::where('role', 'Super Admin')->first();
        if ($superAdmin) {
            AccountGenerationHistory::updateOrCreate(
                ['idempotency_key' => 'dummy-seed-batch-001'],
                [
                    'user_id' => $superAdmin->id,
                    'actor_name' => $superAdmin->nama,
                    'actor_role' => $superAdmin->role,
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
                        [
                            'nama' => 'Martaleli Bettiza, S.Kom., M.Sc.',
                            'email' => 'martaleli@fttk.ac.id',
                            'jabatan' => 'Dekan',
                            'role' => 'Fakultas',
                            'fakultas_nama' => $fakultas->nama,
                            'jurusan_nama' => '-',
                            'prodi_nama' => '-',
                        ],
                        [
                            'nama' => 'Revi Aedrian, S.T., M.Kom.',
                            'email' => 'randtian@gmail.com',
                            'jabatan' => 'Ketua Jurusan',
                            'role' => 'Jurusan',
                            'fakultas_nama' => $fakultas->nama,
                            'jurusan_nama' => $jurusanTEI->nama,
                            'prodi_nama' => '-',
                        ],
                        [
                            'nama' => 'Feri Irawan, S.Kom., M.T.',
                            'email' => 'prodi@apjad.com',
                            'jabatan' => 'Ketua Program Studi',
                            'role' => 'Prodi',
                            'fakultas_nama' => $fakultas->nama,
                            'jurusan_nama' => $jurusanTEI->nama,
                            'prodi_nama' => $prodiTI->nama,
                        ],
                        [
                            'nama' => 'Ir. Tonny Suhendra, S.T., M.Cs.',
                            'email' => 'feri@fttk.ac.id',
                            'jabatan' => 'Ketua Program Studi',
                            'role' => 'Prodi',
                            'fakultas_nama' => $fakultas->nama,
                            'jurusan_nama' => $jurusanTEI->nama,
                            'prodi_nama' => $prodiTE->nama,
                        ],
                    ],
                ]
            );
        }
    }
}
