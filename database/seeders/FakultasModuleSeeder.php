<?php

namespace Database\Seeders;

use App\Models\CourseCategory;
use App\Models\Fakultas;
use App\Models\Laboratory;
use App\Models\Prodi;
use App\Models\Room;
use App\Models\StudyProgramLaboratory;
use App\Models\StudyProgramRoom;
use Illuminate\Database\Seeder;

class FakultasModuleSeeder extends Seeder
{
    public function run(): void
    {
        $fttk = Fakultas::where('kode', 'FTTK')->firstOrFail();

        CourseCategory::updateOrCreate(
            ['code' => 'UNV'],
            [
                'name' => 'Mata Kuliah Wajib Universitas',
                'scope' => 'UNIVERSITY',
                'faculty_id' => null,
            ]
        );

        CourseCategory::updateOrCreate(
            ['code' => 'FST'],
            [
                'name' => 'Mata Kuliah Wajib Fakultas',
                'scope' => 'FACULTY',
                'faculty_id' => $fttk->id,
            ]
        );

        $prodisByKode = Prodi::pluck('id', 'kode');
        $roomsByKode = Room::pluck('id', 'kode');

        $labsData = [
            ['code' => 'LAB-01', 'name' => 'Lab TI', 'capacity' => 50, 'lab_type' => 'Komputer', 'scope' => 'PRODI', 'target_prodi_id' => $prodisByKode['TI'] ?? null, 'status' => 'ACTIVE'],
            ['code' => 'LAB-02', 'name' => 'Lab Simulasi', 'capacity' => 50, 'lab_type' => 'Simulasi & Jaringan', 'scope' => 'PRODI', 'target_prodi_id' => $prodisByKode['TI'] ?? null, 'status' => 'ACTIVE'],
            ['code' => null, 'name' => 'Lab Energi', 'capacity' => 30, 'lab_type' => 'Energi & Sistem Tenaga', 'scope' => 'PRODI', 'target_prodi_id' => $prodisByKode['TE'] ?? null, 'status' => 'ACTIVE'],
            ['code' => null, 'name' => 'Lab Elektro', 'capacity' => 30, 'lab_type' => 'Elektronika & Kendali', 'scope' => 'PRODI', 'target_prodi_id' => $prodisByKode['TE'] ?? null, 'status' => 'ACTIVE'],
            ['code' => 'LAB1', 'name' => 'Laboratorium 1', 'capacity' => 35, 'lab_type' => 'Komputer / Praktikum', 'scope' => 'FAKULTAS', 'target_prodi_id' => null, 'status' => 'ACTIVE'],
            ['code' => 'LAB2', 'name' => 'Laboratorium 2', 'capacity' => 35, 'lab_type' => 'Komputer / Praktikum', 'scope' => 'FAKULTAS', 'target_prodi_id' => null, 'status' => 'ACTIVE'],
        ];

        $labsByName = [];
        foreach ($labsData as $l) {
            $labsByName[$l['name']] = Laboratory::updateOrCreate(
                [
                    'faculty_id' => $fttk->id,
                    'name' => $l['name'],
                ],
                [
                    'code' => $l['code'],
                    'capacity' => $l['capacity'],
                    'lab_type' => $l['lab_type'],
                    'scope' => $l['scope'],
                    'target_prodi_id' => $l['target_prodi_id'],
                    'status' => $l['status'],
                ]
            );
        }

        $roomAllocations = [
            ['room_kode' => 'R-04', 'prodi_kode' => 'TI'],
            ['room_kode' => 'R-06', 'prodi_kode' => 'TI'],
            ['room_kode' => 'R-05', 'prodi_kode' => 'TI'],
            ['room_kode' => 'R-07', 'prodi_kode' => 'TI'],
        ];

        foreach ($roomAllocations as $alloc) {
            $roomId = $roomsByKode[$alloc['room_kode']] ?? null;
            $prodiId = $prodisByKode[$alloc['prodi_kode']] ?? null;
            if ($roomId && $prodiId) {
                StudyProgramRoom::firstOrCreate([
                    'room_id' => $roomId,
                    'study_program_id' => $prodiId,
                ]);
            }
        }

        $labAllocations = [
            ['lab_name' => 'Lab Energi', 'prodi_kode' => 'TE'],
            ['lab_name' => 'Lab Elektro', 'prodi_kode' => 'TE'],
            ['lab_name' => 'Lab TI', 'prodi_kode' => 'TI'],
            ['lab_name' => 'Lab Simulasi', 'prodi_kode' => 'TI'],
        ];

        foreach ($labAllocations as $alloc) {
            $lab = $labsByName[$alloc['lab_name']] ?? null;
            $prodiId = $prodisByKode[$alloc['prodi_kode']] ?? null;
            if ($lab && $prodiId) {
                StudyProgramLaboratory::firstOrCreate([
                    'laboratory_id' => $lab->id,
                    'study_program_id' => $prodiId,
                ]);
            }
        }
    }
}
