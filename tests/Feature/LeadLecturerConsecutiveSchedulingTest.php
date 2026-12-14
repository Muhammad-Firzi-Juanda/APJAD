<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\MataKuliahDetail;
use App\Models\Rombel;
use App\Models\Ruangan;
use App\Services\SchedulerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadLecturerConsecutiveSchedulingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Ruangan::create([
            'kode' => 'R-EFF-01',
            'nama' => 'Ruang Efisiensi 01',
            'kapasitas' => 45,
            'tipe' => 'Ruang Kelas',
            'is_active' => true,
        ]);

        Ruangan::create([
            'kode' => 'R-EFF-02',
            'nama' => 'Ruang Efisiensi 02',
            'kapasitas' => 45,
            'tipe' => 'Ruang Kelas',
            'is_active' => true,
        ]);
    }

    public function test_three_courses_with_same_dosen_ketua_are_scheduled_consecutively_back_to_back(): void
    {
        $ketua = Dosen::create([
            'nama' => 'Dr. Berderet Utama',
            'inisial' => 'DBU',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        foreach ([
            ['IF301-A', 'Pemrograman Web', 'A'],
            ['IF302-B', 'Basis Data Lanjut', 'B'],
            ['IF303-C', 'Rekayasa Perangkat Lunak', 'C'],
        ] as [$kode, $nama, $kelas]) {
            MataKuliahDetail::create([
                'kode_mk' => $kode,
                'nama_mk' => $nama,
                'sks' => 3,
                'semester' => 3,
                'kelas' => $kelas,
                'tipe' => 'Wajib',
                'prodi' => 'Teknik Informatika',
                'jumlah_kelas' => 1,
                'kapasitas_per_kelas' => 35,
                'butuh_lab' => false,
                'is_active' => true,
                'status_tawar' => true,
                'dosen_ketua_id' => $ketua->id,
            ]);
        }

        $hasil = app(SchedulerService::class)->generate(3, 'Teknik Informatika', [
            'hari' => ['Senin', 'Selasa', 'Rabu'],
        ]);

        $this->assertSame(3, $hasil['jumlah_jadwal']);

        $jadwals = Jadwal::where('dosen_id', $ketua->id)
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        $this->assertCount(3, $jadwals);
        $this->assertCount(1, $jadwals->pluck('hari')->unique(), '3 MK dengan dosen ketua sama harus ditempatkan berderet pada hari yang sama.');
        $this->assertSame(['07:30', '10:00', '13:00'], $jadwals->pluck('jam_mulai')->all());
    }

    public function test_same_dosen_ketua_moves_to_next_day_instead_of_leaving_far_gap_when_adjacent_slot_is_blocked(): void
    {
        // Gunakan 1 ruangan saja agar slot 10:00 Senin terkunci oleh jadwal manual dosen lain
        Ruangan::where('kode', 'R-EFF-02')->delete();
        $ruang = Ruangan::where('kode', 'R-EFF-01')->firstOrFail();

        $ketuaA = Dosen::create([
            'nama' => 'Dr. Ketua Berderet',
            'inisial' => 'DKB',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);
        $ketuaBlocker = Dosen::create([
            'nama' => 'Dr. Blocker Manual',
            'inisial' => 'DBM',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        // Jadwal manual Ketua A di Senin 07:30-10:00
        $mk1 = MataKuliahDetail::create([
            'kode_mk' => 'IF401-A',
            'nama_mk' => 'Jaringan Komputer',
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
            'dosen_ketua_id' => $ketuaA->id,
        ]);
        $r1 = Rombel::create([
            'mata_kuliah_detail_id' => $mk1->id,
            'kode_rombel' => 'IF401-A',
            'nomor_rombel' => 1,
            'kelas' => 'A',
            'kapasitas' => 35,
            'ruangan_id' => $ruang->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'dosen_pengampu_id' => $ketuaA->id,
            'peran_dosen' => 'Ketua',
            'is_active' => true,
            'is_manual' => true,
        ]);
        Jadwal::create([
            'rombel_id' => $r1->id,
            'ruangan_id' => $ruang->id,
            'dosen_id' => $ketuaA->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '10:00',
            'is_active' => true,
            'is_manual' => true,
        ]);

        // Jadwal manual dosen lain memblokir Senin 10:00-12:30 (satu-satunya ruangan terpakai)
        $mkBlocker = MataKuliahDetail::create([
            'kode_mk' => 'IF402-B',
            'nama_mk' => 'Sistem Operasi',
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
            'dosen_ketua_id' => $ketuaBlocker->id,
        ]);
        $rBlocker = Rombel::create([
            'mata_kuliah_detail_id' => $mkBlocker->id,
            'kode_rombel' => 'IF402-B',
            'nomor_rombel' => 1,
            'kelas' => 'B',
            'kapasitas' => 35,
            'ruangan_id' => $ruang->id,
            'hari' => 'Senin',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:30',
            'dosen_pengampu_id' => $ketuaBlocker->id,
            'peran_dosen' => 'Ketua',
            'is_active' => true,
            'is_manual' => true,
        ]);
        Jadwal::create([
            'rombel_id' => $rBlocker->id,
            'ruangan_id' => $ruang->id,
            'dosen_id' => $ketuaBlocker->id,
            'hari' => 'Senin',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:30',
            'is_active' => true,
            'is_manual' => true,
        ]);

        // 2 MK otomatis tambahan untuk Ketua A: tidak bisa berderet di Senin 10:00,
        // jadi jangan ditaruh jauh di Senin 13:00/15:30 melainkan lanjut ke besoknya (Selasa 07:30 & 10:00 berderet!)
        foreach ([
            ['IF403-C', 'Keamanan Jaringan', 'C'],
            ['IF404-D', 'Komputasi Awan', 'D'],
        ] as [$kode, $nama, $kelas]) {
            MataKuliahDetail::create([
                'kode_mk' => $kode,
                'nama_mk' => $nama,
                'sks' => 3,
                'semester' => 3,
                'kelas' => $kelas,
                'tipe' => 'Wajib',
                'prodi' => 'Teknik Informatika',
                'jumlah_kelas' => 1,
                'kapasitas_per_kelas' => 35,
                'butuh_lab' => false,
                'is_active' => true,
                'status_tawar' => true,
                'dosen_ketua_id' => $ketuaA->id,
            ]);
        }

        $hasil = app(SchedulerService::class)->generate(3, 'Teknik Informatika', [
            'hari' => ['Senin', 'Selasa', 'Rabu'],
        ]);

        $this->assertSame(4, $hasil['jumlah_jadwal']);

        $jadwalAutoKetuaA = Jadwal::where('dosen_id', $ketuaA->id)
            ->where('is_manual', false)
            ->orderBy('jam_mulai')
            ->get();

        $this->assertCount(2, $jadwalAutoKetuaA);
        $this->assertSame(['Selasa', 'Selasa'], $jadwalAutoKetuaA->pluck('hari')->all(), 'Jika slot bersebelahan di Senin penuh, MK dosen ketua sama harus lanjut ke besoknya (Selasa).');
        $this->assertSame(['07:30', '10:00'], $jadwalAutoKetuaA->pluck('jam_mulai')->all(), 'Dua MK di hari Selasa harus disusun berderet (07:30 dan 10:00).');
    }

    public function test_optimizer_shifts_far_gap_same_dosen_ketua_class_to_next_day_when_same_day_blocked(): void
    {
        Ruangan::where('kode', 'R-EFF-02')->delete();
        $ruang = Ruangan::where('kode', 'R-EFF-01')->firstOrFail();

        $ketua = Dosen::create([
            'nama' => 'Dr. Optimizer NextDay',
            'inisial' => 'DON',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);
        $blocker = Dosen::create([
            'nama' => 'Dr. Tengah Manual',
            'inisial' => 'DTM',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        $makeManualOrAuto = function (string $kode, string $nama, string $kelas, Dosen $dosen, string $hari, string $mulai, string $selesai, bool $isManual) use ($ruang): Jadwal {
            $mk = MataKuliahDetail::create([
                'kode_mk' => $kode,
                'nama_mk' => $nama,
                'sks' => 3,
                'semester' => 3,
                'kelas' => $kelas,
                'tipe' => 'Wajib',
                'prodi' => 'Teknik Informatika',
                'jumlah_kelas' => 1,
                'kapasitas_per_kelas' => 35,
                'butuh_lab' => false,
                'is_active' => true,
                'status_tawar' => true,
                'dosen_ketua_id' => $dosen->id,
            ]);
            $rombel = Rombel::create([
                'mata_kuliah_detail_id' => $mk->id,
                'kode_rombel' => $kode,
                'nomor_rombel' => 1,
                'kelas' => $kelas,
                'kapasitas' => 35,
                'ruangan_id' => $ruang->id,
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
                'ruangan_id' => $ruang->id,
                'dosen_id' => $dosen->id,
                'hari' => $hari,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'is_active' => true,
                'is_manual' => $isManual,
            ]);
        };

        $j1 = $makeManualOrAuto('IF501-A', 'MK Satu', 'A', $ketua, 'Senin', '07:30', '10:00', true);
        $jMid = $makeManualOrAuto('IF502-B', 'MK Tengah Manual', 'B', $blocker, 'Senin', '10:00', '12:30', true);
        $j2 = $makeManualOrAuto('IF503-C', 'MK Jauh', 'C', $ketua, 'Senin', '13:00', '15:30', false);

        $moves = app(SchedulerService::class)->optimasiKedekatanDosenKetua(
            [$j2->id],
            ['hari' => ['Senin', 'Selasa', 'Rabu']]
        );

        $this->assertGreaterThan(0, $moves);

        $j1->refresh();
        $jMid->refresh();
        $j2->refresh();

        $this->assertSame('Senin', $j1->hari);
        $this->assertSame('Senin', $jMid->hari);
        $this->assertSame('Selasa', $j2->hari, 'Optimizer harus memindahkan jadwal yang berjarak jauh ke besoknya (Selasa) saat slot tengah terkunci manual.');
        $this->assertSame('07:30', $j2->jam_mulai);
    }

    public function test_five_courses_with_same_dosen_ketua_chain_on_first_day_and_roll_over_to_next_day(): void
    {
        $ketua = Dosen::create([
            'nama' => 'Dr. Lima Kelas',
            'inisial' => 'DLK',
            'jabatan' => 'Ketua & Anggota',
            'prodi' => 'Teknik Informatika',
            'is_active' => true,
        ]);

        foreach (['A', 'B', 'C', 'D', 'E'] as $idx => $kelas) {
            MataKuliahDetail::create([
                'kode_mk' => "IF60{$idx}-{$kelas}",
                'nama_mk' => "Mata Kuliah {$kelas}",
                'sks' => 3,
                'semester' => 5,
                'kelas' => $kelas,
                'tipe' => 'Wajib',
                'prodi' => 'Teknik Informatika',
                'jumlah_kelas' => 1,
                'kapasitas_per_kelas' => 35,
                'butuh_lab' => false,
                'is_active' => true,
                'status_tawar' => true,
                'dosen_ketua_id' => $ketua->id,
            ]);
        }

        $hasil = app(SchedulerService::class)->generate(5, 'Teknik Informatika', [
            'hari' => ['Senin', 'Selasa', 'Rabu'],
        ]);

        $this->assertSame(5, $hasil['jumlah_jadwal']);

        $jadwals = Jadwal::where('dosen_id', $ketua->id)
            ->orderBy('jam_mulai')
            ->get()
            ->groupBy('hari');

        // 4 MK berderet di Senin (07:30, 10:00, 13:00, 15:30), MK ke-5 berlanjut ke besoknya (Selasa 07:30)
        $this->assertSame(['07:30', '10:00', '13:00', '15:30'], $jadwals->get('Senin', collect())->pluck('jam_mulai')->all());
        $this->assertSame(['07:30'], $jadwals->get('Selasa', collect())->pluck('jam_mulai')->all());
    }
}
