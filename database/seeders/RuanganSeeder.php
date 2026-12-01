<?php

namespace Database\Seeders;

use App\Models\Fakultas;
use App\Models\Ruangan;
use Illuminate\Database\Seeder;

class RuanganSeeder extends Seeder
{
    public function run(): void
    {
        $facultyId = Fakultas::where('kode', 'FTTK')->value('id');

        $items = [
            ['kode' => 'AUDIT-01-FTTK', 'nama' => 'Auditorium Kampus', 'tipe' => 'Aula', 'prodi' => NULL, 'kapasitas' => 200, 'gedung' => 'Utama', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'LAB1', 'nama' => 'Laboratorium 1', 'tipe' => 'Lab', 'prodi' => NULL, 'kapasitas' => 35, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'LAB2', 'nama' => 'Laboratorium 2', 'tipe' => 'Lab', 'prodi' => NULL, 'kapasitas' => 35, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'LAB-01', 'nama' => 'Lab TI', 'tipe' => 'Lab', 'prodi' => 'S1 Teknik Informatika', 'kapasitas' => 50, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'LAB-02', 'nama' => 'Lab Simulasi', 'tipe' => 'Lab', 'prodi' => 'S1 Teknik Informatika', 'kapasitas' => 50, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'LAB-LABENERGI', 'nama' => 'Lab Energi', 'tipe' => 'Lab', 'prodi' => 'S1 Teknik Elektro', 'kapasitas' => 30, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'LAB-LABELEKTRO', 'nama' => 'Lab Elektro', 'tipe' => 'Lab', 'prodi' => 'S1 Teknik Elektro', 'kapasitas' => 30, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'R-05', 'nama' => 'Room 5', 'tipe' => 'Ruang Kelas', 'prodi' => 'S1 Teknik Informatika', 'kapasitas' => 42, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'R-06', 'nama' => 'Room 6', 'tipe' => 'Ruang Kelas', 'prodi' => 'S1 Teknik Informatika', 'kapasitas' => 60, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'R-04', 'nama' => 'Room 4', 'tipe' => 'Ruang Kelas', 'prodi' => 'S1 Teknik Informatika', 'kapasitas' => 60, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'R-07', 'nama' => 'Room 7', 'tipe' => 'Ruang Kelas', 'prodi' => 'S1 Teknik Informatika', 'kapasitas' => 50, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'R-01', 'nama' => 'Room 1', 'tipe' => 'Ruang Kelas', 'prodi' => NULL, 'kapasitas' => 35, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'R-02', 'nama' => 'Room 2', 'tipe' => 'Ruang Kelas', 'prodi' => NULL, 'kapasitas' => 42, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'R-03', 'nama' => 'Room 3', 'tipe' => 'Ruang Kelas', 'prodi' => NULL, 'kapasitas' => 42, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'R-08', 'nama' => 'Room 8', 'tipe' => 'Ruang Kelas', 'prodi' => NULL, 'kapasitas' => 42, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'R-09', 'nama' => 'Room 9', 'tipe' => 'Ruang Kelas', 'prodi' => NULL, 'kapasitas' => 42, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'R-10', 'nama' => 'Room 10', 'tipe' => 'Ruang Kelas', 'prodi' => NULL, 'kapasitas' => 42, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
            ['kode' => 'R-11', 'nama' => 'Room 11', 'tipe' => 'Ruang Kelas', 'prodi' => NULL, 'kapasitas' => 42, 'gedung' => 'Teknik', 'lantai' => '1', 'is_active' => true],
        ];

        foreach ($items as $item) {
            Ruangan::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'faculty_id' => $facultyId,
                    'nama' => $item['nama'],
                    'tipe' => $item['tipe'],
                    'prodi' => $item['prodi'],
                    'kapasitas' => $item['kapasitas'],
                    'gedung' => $item['gedung'],
                    'lantai' => $item['lantai'],
                    'is_active' => $item['is_active'],
                ]
            );
        }
    }
}
