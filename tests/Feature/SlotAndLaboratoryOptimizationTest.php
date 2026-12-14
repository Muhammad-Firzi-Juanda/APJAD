<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Laboratory;
use App\Models\MataKuliahDetail;
use App\Models\Rombel;
use App\Models\Ruangan;
use App\Services\SchedulerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlotAndLaboratoryOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $fakultas = Fakultas::create([
            'kode' => 'FTTK',
            'nama' => 'Fakultas Teknik dan Teknologi Kemaritiman',
        ]);

        $dosen1 = Dosen::create([
            'nama' => 'Dosen Utama',
            'inisial' => 'DU',
            'email' => 'utama@kampus.ac.id',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        $dosen2 = Dosen::create([
            'nama' => 'Dosen Pendamping',
            'inisial' => 'DP',
            'email' => 'pendamping@kampus.ac.id',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        Ruangan::create([
            'kode' => 'R01-FTTK',
            'nama' => 'Ruang Teori 01',
            'tipe' => 'Ruang Kelas',
            'kapasitas' => 50,
            'is_active' => true,
        ]);

        Ruangan::create([
            'kode' => 'R02-FTTK',
            'nama' => 'Ruang Teori 02',
            'tipe' => 'Ruang Kelas',
            'kapasitas' => 50,
            'is_active' => true,
        ]);

        Laboratory::create([
            'faculty_id' => $fakultas->id,
            'code' => 'LAB-KOMP-01',
            'name' => 'Laboratorium Komputer Terpadu',
            'capacity' => 45,
            'lab_type' => 'Praktikum Komputer',
            'status' => 'ACTIVE',
        ]);
    }

    public function test_mandatory_course_prioritized_in_morning_slot(): void
    {
        $dosen = Dosen::first();

        // Buat MK Wajib 3 SKS
        MataKuliahDetail::create([
            'kode_mk' => 'IF301',
            'nama_mk' => 'Pemrograman Berorientasi Objek',
            'sks' => 3,
            'semester' => 3,
            'tipe' => 'Wajib',
            'prodi' => 'Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $dosen->id,
        ]);

        $service = app(SchedulerService::class);
        $hasil = $service->generate(3, 'Informatika');

        $this->assertSame(1, $hasil['jumlah_jadwal']);
        $logStr = implode("\n", $hasil['log']);

        // MK Wajib dimulai dari pagi hari (07:30)
        $this->assertStringContainsString('07:30', $logStr);
    }

    public function test_friday_prayer_hour_is_strictly_protected(): void
    {
        $service = app(SchedulerService::class);
        $slotsJumat3Sks = $service->getModularSlotMulaiForSks(3, 'Jumat');

        // Untuk MK 3 SKS (150 menit), jam 10:00 akan selesai jam 12:30 (menabrak sholat Jumat 11:50 - 12:50)
        // Maka jam 10:00 tidak boleh masuk ke slot valid hari Jumat
        $this->assertNotContains('10:00', $slotsJumat3Sks, 'Slot 10:00 Jumat harus diblokir karena menabrak sholat Jumat.');

        // Jam 07:30 selesai 10:00 (sebelum 11:50) dan jam 13:00/15:30 (setelah 12:50) diizinkan
        $this->assertContains('07:30', $slotsJumat3Sks);
    }

    public function test_special_courses_ulang_kp_skripsi_kukerta_kkn_and_pps_are_excluded_from_auto_generate(): void
    {
        $dosen = Dosen::firstOrFail();

        // 1. MK Reguler (harus dijadwalkan)
        $mkReguler = MataKuliahDetail::create([
            'kode_mk' => 'IF501',
            'nama_mk' => 'Pemrograman Web',
            'sks' => 3,
            'semester' => 5,
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $dosen->id,
        ]);

        // 2. MK yang wajib dikecualikan: Ulang, KP, Skripsi, Kukerta/KKN, dan PPS
        $excludedCourses = [
            ['kode_mk' => 'IF502-ULANG', 'nama_mk' => 'Struktur Data (Ulang)', 'kelas' => 'ULANG'],
            ['kode_mk' => 'IF503', 'nama_mk' => 'Kerja Praktek (KP)', 'kelas' => 'A'],
            ['kode_mk' => 'IF504', 'nama_mk' => 'KP', 'kelas' => 'A'],
            ['kode_mk' => 'IF505', 'nama_mk' => 'Skripsi', 'kelas' => 'A'],
            ['kode_mk' => 'IF506', 'nama_mk' => 'Kukerta / KKN', 'kelas' => 'A'],
            ['kode_mk' => 'IF507', 'nama_mk' => 'Proyek Pengembangan Sistem (PPS)', 'kelas' => 'A'],
            ['kode_mk' => 'IF508', 'nama_mk' => 'Proyek Pengembangan Sistem', 'kelas' => 'A'],
            ['kode_mk' => 'IF509', 'nama_mk' => 'PPS', 'kelas' => 'A'],
        ];

        foreach ($excludedCourses as $ec) {
            $created = MataKuliahDetail::create([
                'kode_mk' => $ec['kode_mk'],
                'nama_mk' => $ec['nama_mk'],
                'sks' => 3,
                'semester' => 5,
                'kelas' => $ec['kelas'],
                'tipe' => 'Wajib',
                'prodi' => 'Teknik Informatika',
                'jumlah_kelas' => 1,
                'kapasitas_per_kelas' => 30,
                'butuh_lab' => false,
                'is_active' => true,
                'status_tawar' => true,
                'dosen_ketua_id' => $dosen->id,
            ]);
            $this->assertTrue($created->isDikecualikanGenerate(), "MK {$ec['nama_mk']} harus terdeteksi dikecualikan.");
        }

        $hasil = app(SchedulerService::class)->generate(5, 'Teknik Informatika');

        $this->assertSame(1, $hasil['jumlah_jadwal'], 'Hanya MK reguler yang boleh dijadwalkan.');
        $this->assertDatabaseHas('rombels', ['mata_kuliah_detail_id' => $mkReguler->id]);

        foreach ($excludedCourses as $ec) {
            $mkObj = MataKuliahDetail::where('kode_mk', $ec['kode_mk'])->firstOrFail();
            $this->assertDatabaseMissing('rombels', ['mata_kuliah_detail_id' => $mkObj->id]);
        }
    }

    public function test_lecturer_teaching_multiple_courses_is_scheduled_consecutively_and_never_conflicts_as_ketua_or_anggota(): void
    {
        $dosenA = Dosen::where('inisial', 'DU')->firstOrFail();
        $dosenB = Dosen::where('inisial', 'DP')->firstOrFail();

        // MK 1 (Kelas A): Dosen A sebagai Ketua, Dosen B sebagai Anggota
        $mk1 = MataKuliahDetail::create([
            'kode_mk' => 'IF310-A',
            'nama_mk' => 'Algoritma Pemrograman',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $dosenA->id,
            'dosen_anggota_id' => $dosenB->id,
        ]);

        // MK 2 (Kelas B - beda kelas/cohort agar bisa di jam yang sama jika tidak ada proteksi dosen anggota):
        // Dosen B sebagai Ketua pada Kelas B -> TIDAK BOLEH bentrok dengan MK 1 di mana Dosen B menjadi Anggota,
        // dan harus dijadwalkan berurutan (Senin 10:00 setelah Senin 07:30)
        $mk2 = MataKuliahDetail::create([
            'kode_mk' => 'IF311-B',
            'nama_mk' => 'Struktur Data Lanjut',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'B',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $dosenB->id,
        ]);

        $hasil = app(SchedulerService::class)->generate(3, 'Teknik Informatika');
        $this->assertSame(2, $hasil['jumlah_jadwal']);

        $rombel1 = $mk1->rombels()->firstOrFail();
        $rombel2 = $mk2->rombels()->firstOrFail();

        // Pastikan tidak bentrok di jam yang sama pada hari yang sama
        $this->assertFalse(
            $rombel1->hari === $rombel2->hari && $rombel1->jam_mulai === $rombel2->jam_mulai,
            'Dosen Anggota pada MK 1 tidak boleh bentrok dengan jadwal saat ia menjadi Dosen Ketua pada MK 2.'
        );

        // Pastikan disusun berurutan di hari yang sama (07:30-10:00 dilanjutkan 10:00-12:30)
        $this->assertSame($rombel1->hari, $rombel2->hari, 'Jadwal dosen yang sama diusahakan pada hari yang sama secara berurutan.');
        $this->assertSame('07:30', $rombel1->jam_mulai);
        $this->assertSame('10:00', $rombel2->jam_mulai);
    }

    public function test_laboratory_allocation_matches_each_prodi_requirement(): void
    {
        $dosenTI = Dosen::where('inisial', 'DU')->firstOrFail();
        $dosenTE = Dosen::where('inisial', 'DP')->firstOrFail();

        // Nonaktifkan lab umum dari setUp agar pengujian fokus pada Lab spesifik Prodi
        Laboratory::query()->delete();
        Ruangan::where('tipe', 'Lab')->delete();

        $labTI = Ruangan::create([
            'kode' => 'LAB-TI-01',
            'nama' => 'Lab Teknik Informatika',
            'tipe' => 'Lab',
            'prodi' => 'Teknik Informatika',
            'kapasitas' => 40,
            'is_active' => true,
        ]);

        $labTE = Ruangan::create([
            'kode' => 'LAB-TE-01',
            'nama' => 'Lab Teknik Elektro',
            'tipe' => 'Lab',
            'prodi' => 'Teknik Elektro',
            'kapasitas' => 40,
            'is_active' => true,
        ]);

        $mkLabTI = MataKuliahDetail::create([
            'kode_mk' => 'IF201',
            'nama_mk' => 'Praktikum Pemrograman',
            'sks' => 3,
            'semester' => 1,
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 30,
            'butuh_lab' => true,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $dosenTI->id,
        ]);

        $mkLabTE = MataKuliahDetail::create([
            'kode_mk' => 'TE201',
            'nama_mk' => 'Praktikum Rangkaian Listrik',
            'sks' => 3,
            'semester' => 1,
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Elektro',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 30,
            'butuh_lab' => true,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $dosenTE->id,
        ]);

        $scheduler = app(SchedulerService::class);
        $scheduler->generate(1, 'Teknik Informatika');
        $scheduler->generate(1, 'Teknik Elektro');

        $rombelTI = $mkLabTI->rombels()->firstOrFail();
        $rombelTE = $mkLabTE->rombels()->firstOrFail();

        $this->assertSame($labTI->id, $rombelTI->ruangan_id, 'MK Lab Teknik Informatika wajib menggunakan Lab Teknik Informatika.');
        $this->assertSame($labTE->id, $rombelTE->ruangan_id, 'MK Lab Teknik Elektro wajib menggunakan Lab Teknik Elektro.');
    }

    public function test_same_day_same_dosen_ketua_swaps_with_middle_lecturer_to_minimize_wait_gap(): void
    {
        // Gunakan 1 ruang kelas saja agar skenario benar-benar menguji pertukaran slot (swap)
        Ruangan::where('kode', 'R02-FTTK')->delete();
        $ruang = Ruangan::where('kode', 'R01-FTTK')->firstOrFail();

        $fadil = Dosen::create([
            'nama' => 'Fadil',
            'inisial' => 'FDL',
            'email' => 'fadil@kampus.ac.id',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        $marteleli = Dosen::create([
            'nama' => 'Marteleli',
            'inisial' => 'MRT',
            'email' => 'marteleli@kampus.ac.id',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        $mkA = MataKuliahDetail::create([
            'kode_mk' => 'IF201-A',
            'nama_mk' => 'Matematika Diskrit',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $fadil->id,
        ]);

        $mkB = MataKuliahDetail::create([
            'kode_mk' => 'IF201-B',
            'nama_mk' => 'Matematika Diskrit',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'B',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $marteleli->id,
        ]);

        $mkC = MataKuliahDetail::create([
            'kode_mk' => 'IF201-C',
            'nama_mk' => 'Matematika Diskrit',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'C',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 40,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $fadil->id,
        ]);

        // Kondisi awal persis seperti skenario user:
        // Selasa 07:30-10:00 Fadil | Selasa 10:00-12:30 Marteleli | Selasa 13:00-15:30 Fadil
        $rA = Rombel::create([
            'mata_kuliah_detail_id' => $mkA->id,
            'kode_rombel' => 'IF201-A',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 40,
            'ruangan_id' => $ruang->id,
            'hari' => 'Selasa',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'dosen_pengampu_id' => $fadil->id,
            'peran_dosen' => 'Ketua',
            'is_active' => true,
            'is_manual' => false,
        ]);
        $jA = Jadwal::create([
            'rombel_id' => $rA->id,
            'ruangan_id' => $ruang->id,
            'dosen_id' => $fadil->id,
            'hari' => 'Selasa',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'is_active' => true,
            'is_manual' => false,
        ]);

        $rB = Rombel::create([
            'mata_kuliah_detail_id' => $mkB->id,
            'kode_rombel' => 'IF201-B',
            'nomor_rombel' => 1,
            'kelas' => 'B',
            'kapasitas' => 40,
            'ruangan_id' => $ruang->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:30',
            'dosen_pengampu_id' => $marteleli->id,
            'peran_dosen' => 'Ketua',
            'is_active' => true,
            'is_manual' => false,
        ]);
        $jB = Jadwal::create([
            'rombel_id' => $rB->id,
            'ruangan_id' => $ruang->id,
            'dosen_id' => $marteleli->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:30',
            'is_active' => true,
            'is_manual' => false,
        ]);

        $rC = Rombel::create([
            'mata_kuliah_detail_id' => $mkC->id,
            'kode_rombel' => 'IF201-C',
            'nomor_rombel' => 1,
            'kelas' => 'C',
            'kapasitas' => 40,
            'ruangan_id' => $ruang->id,
            'hari' => 'Selasa',
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:30',
            'dosen_pengampu_id' => $fadil->id,
            'peran_dosen' => 'Ketua',
            'is_active' => true,
            'is_manual' => false,
        ]);
        $jC = Jadwal::create([
            'rombel_id' => $rC->id,
            'ruangan_id' => $ruang->id,
            'dosen_id' => $fadil->id,
            'hari' => 'Selasa',
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:30',
            'is_active' => true,
            'is_manual' => false,
        ]);

        $moves = app(SchedulerService::class)->optimasiKedekatanDosenKetua(
            [$jA->id, $jB->id, $jC->id],
            ['hari' => ['Selasa']]
        );

        $this->assertGreaterThan(0, $moves, 'Optimizer harus menukar slot agar jadwal Fadil saling berdekatan.');

        $jA->refresh();
        $jB->refresh();
        $jC->refresh();
        $rB->refresh();
        $rC->refresh();

        $this->assertSame('07:30', $jA->jam_mulai);
        $this->assertSame('10:00', $jC->jam_mulai, 'Kelas Fadil kedua harus dipindahkan ke 10:00-12:30 agar langsung berurutan setelah 07:30-10:00.');
        $this->assertSame('12:30', $jC->jam_selesai);
        $this->assertSame('13:00', $jB->jam_mulai, 'Kelas Marteleli harus bergeser bersih ke 13:00-15:30.');
        $this->assertSame('15:30', $jB->jam_selesai);

        // Pastikan tabel rombels ikut tersinkronisasi
        $this->assertSame('10:00', $rC->jam_mulai);
        $this->assertSame('13:00', $rB->jam_mulai);
    }

    public function test_auto_generate_places_same_dosen_ketua_classes_adjacently_on_same_day(): void
    {
        Ruangan::where('kode', 'R02-FTTK')->delete();

        $fadil = Dosen::create([
            'nama' => 'Fadil',
            'inisial' => 'FDL',
            'email' => 'fadil2@kampus.ac.id',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        $marteleli = Dosen::create([
            'nama' => 'Marteleli',
            'inisial' => 'MRT',
            'email' => 'marteleli2@kampus.ac.id',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        // Urutan kelas A (Fadil), B (Marteleli), C (Fadil) di 1 hari dan 1 ruangan
        $mkA = MataKuliahDetail::create([
            'kode_mk' => 'IF301-A',
            'nama_mk' => 'Matematika Diskrit',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $fadil->id,
        ]);

        $mkB = MataKuliahDetail::create([
            'kode_mk' => 'IF301-B',
            'nama_mk' => 'Matematika Diskrit',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'B',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $marteleli->id,
        ]);

        $mkC = MataKuliahDetail::create([
            'kode_mk' => 'IF301-C',
            'nama_mk' => 'Matematika Diskrit',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'C',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $fadil->id,
        ]);

        $hasil = app(SchedulerService::class)->generate(3, 'Teknik Informatika', [
            'hari' => ['Selasa'],
        ]);

        $this->assertSame(3, $hasil['jumlah_jadwal']);

        $jadwalFadil = Jadwal::where('dosen_id', $fadil->id)
            ->orderBy('jam_mulai')
            ->get();
        $jadwalMarteleli = Jadwal::where('dosen_id', $marteleli->id)->firstOrFail();

        $this->assertCount(2, $jadwalFadil);
        $this->assertSame('07:30', $jadwalFadil[0]->jam_mulai);
        $this->assertSame('10:00', $jadwalFadil[1]->jam_mulai, 'Generate otomatis harus menempatkan dua kelas Fadil secara berurutan (07:30 & 10:00).');
        $this->assertSame('13:00', $jadwalMarteleli->jam_mulai);
    }

    public function test_cross_semester_optimizer_compacts_same_dosen_ketua_and_protects_manual_schedules(): void
    {
        Ruangan::where('kode', 'R02-FTTK')->delete();
        $ruang = Ruangan::where('kode', 'R01-FTTK')->firstOrFail();

        $fadil = Dosen::create([
            'nama' => 'Fadil',
            'inisial' => 'FDL3',
            'email' => 'fadil3@kampus.ac.id',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        $marteleli = Dosen::create([
            'nama' => 'Marteleli',
            'inisial' => 'MRT3',
            'email' => 'marteleli3@kampus.ac.id',
            'jabatan' => 'Ketua & Anggota',
            'is_active' => true,
        ]);

        $mkSem1 = MataKuliahDetail::create([
            'kode_mk' => 'IF101',
            'nama_mk' => 'Matematika Diskrit I',
            'sks' => 3,
            'semester' => 1,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $fadil->id,
        ]);

        $mkSem3 = MataKuliahDetail::create([
            'kode_mk' => 'IF301',
            'nama_mk' => 'Sistem Operasi',
            'sks' => 3,
            'semester' => 3,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $marteleli->id,
        ]);

        $mkSem5 = MataKuliahDetail::create([
            'kode_mk' => 'IF501',
            'nama_mk' => 'Matematika Diskrit Lanjut',
            'sks' => 3,
            'semester' => 5,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 35,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $fadil->id,
        ]);

        $r1 = Rombel::create([
            'mata_kuliah_detail_id' => $mkSem1->id,
            'kode_rombel' => 'IF101-A',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 35,
            'ruangan_id' => $ruang->id,
            'hari' => 'Selasa',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'dosen_pengampu_id' => $fadil->id,
            'peran_dosen' => 'Ketua',
            'is_active' => true,
            'is_manual' => false,
        ]);
        $j1 = Jadwal::create([
            'rombel_id' => $r1->id,
            'ruangan_id' => $ruang->id,
            'dosen_id' => $fadil->id,
            'hari' => 'Selasa',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'is_active' => true,
            'is_manual' => false,
        ]);

        // Jadwal Marteleli di 10:00-12:30 awalnya MANUAL -> tidak boleh dipindahkan!
        $r3 = Rombel::create([
            'mata_kuliah_detail_id' => $mkSem3->id,
            'kode_rombel' => 'IF301-A',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 35,
            'ruangan_id' => $ruang->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:30',
            'dosen_pengampu_id' => $marteleli->id,
            'peran_dosen' => 'Ketua',
            'is_active' => true,
            'is_manual' => true,
        ]);
        $j3 = Jadwal::create([
            'rombel_id' => $r3->id,
            'ruangan_id' => $ruang->id,
            'dosen_id' => $marteleli->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:30',
            'is_active' => true,
            'is_manual' => true,
        ]);

        $r5 = Rombel::create([
            'mata_kuliah_detail_id' => $mkSem5->id,
            'kode_rombel' => 'IF501-A',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 35,
            'ruangan_id' => $ruang->id,
            'hari' => 'Selasa',
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:30',
            'dosen_pengampu_id' => $fadil->id,
            'peran_dosen' => 'Ketua',
            'is_active' => true,
            'is_manual' => false,
        ]);
        $j5 = Jadwal::create([
            'rombel_id' => $r5->id,
            'ruangan_id' => $ruang->id,
            'dosen_id' => $fadil->id,
            'hari' => 'Selasa',
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:30',
            'is_active' => true,
            'is_manual' => false,
        ]);

        // 1. Saat j3 bersifat MANUAL dan slot hanya 07:30, 10:00, 13:00, optimizer tidak boleh menyentuh j3
        $movesWithManual = app(SchedulerService::class)->optimasiKedekatanDosenKetuaLintasSemester(
            [1, 3, 5],
            'Teknik Informatika',
            ['hari' => ['Selasa'], 'jam_mulai' => ['07:30', '10:00', '13:00']]
        );
        $j3->refresh();
        $this->assertSame(0, $movesWithManual);
        $this->assertSame('10:00', $j3->jam_mulai, 'Jadwal manual tidak boleh pernah dipindahkan oleh optimizer.');

        // 2. Saat j3 bukan manual (otomatis), optimizer lintas semester menukar j3 (10:00) <-> j5 (13:00)
        $j3->update(['is_manual' => false]);
        $r3->update(['is_manual' => false]);

        $movesAuto = app(SchedulerService::class)->optimasiKedekatanDosenKetuaLintasSemester(
            [1, 3, 5],
            'Teknik Informatika',
            ['hari' => ['Selasa'], 'jam_mulai' => ['07:30', '10:00', '13:00']]
        );

        $j1->refresh();
        $j3->refresh();
        $j5->refresh();

        $this->assertGreaterThan(0, $movesAuto);
        $this->assertSame('07:30', $j1->jam_mulai);
        $this->assertSame('10:00', $j5->jam_mulai, 'Jadwal Fadil Semester 5 harus naik ke 10:00 agar berurutan dengan Semester 1.');
        $this->assertSame('13:00', $j3->jam_mulai, 'Jadwal Marteleli Semester 3 bergeser ke 13:00.');
    }

    public function test_practicum_uses_150_minutes_per_sks_while_theory_uses_50_minutes_per_sks(): void
    {
        $dosen1 = Dosen::where('inisial', 'DU')->firstOrFail();
        $dosen2 = Dosen::where('inisial', 'DP')->firstOrFail();

        $mkPraktikum = MataKuliahDetail::create([
            'kode_mk' => 'IF190-A',
            'nama_mk' => 'Praktikum Basis Data',
            'sks' => 1,
            'semester' => 2,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 30,
            'butuh_lab' => true,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $dosen1->id,
        ]);

        $mkTeori = MataKuliahDetail::create([
            'kode_mk' => 'IF191-A',
            'nama_mk' => 'Pengantar Logika',
            'sks' => 1,
            'semester' => 2,
            'kelas' => 'A',
            'tipe' => 'Wajib',
            'prodi' => 'Teknik Informatika',
            'jumlah_kelas' => 1,
            'kapasitas_per_kelas' => 30,
            'butuh_lab' => false,
            'is_active' => true,
            'status_tawar' => true,
            'dosen_ketua_id' => $dosen2->id,
        ]);

        $service = app(SchedulerService::class);

        // Slot Jumat 10:00: 1 SKS Praktikum (150 menit -> 12:30) menabrak Sholat Jumat, sedangkan 1 SKS Teori (50 menit -> 10:50) aman
        $slotsJumatPraktikum = $service->getModularSlotMulaiForSks(1, 'Jumat', true);
        $slotsJumatTeori = $service->getModularSlotMulaiForSks(1, 'Jumat', false);
        $this->assertNotContains('10:00', $slotsJumatPraktikum);
        $this->assertContains('10:00', $slotsJumatTeori);

        $hasil = $service->generate(2, 'Teknik Informatika');
        $this->assertSame(2, $hasil['jumlah_jadwal']);

        $rombelPraktikum = $mkPraktikum->rombels()->firstOrFail();
        $rombelTeori = $mkTeori->rombels()->firstOrFail();

        $toMinutes = static function (string $hhmm): int {
            [$h, $m] = array_map('intval', explode(':', substr($hhmm, 0, 5)));

            return ($h * 60) + $m;
        };

        $this->assertSame(150, $toMinutes($rombelPraktikum->jam_selesai) - $toMinutes($rombelPraktikum->jam_mulai));
        $this->assertSame(50, $toMinutes($rombelTeori->jam_selesai) - $toMinutes($rombelTeori->jam_mulai));
    }
}
