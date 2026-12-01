<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MataKuliahImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function facultyUser(): User
    {
        return User::where('role', 'Fakultas')->firstOrFail();
    }

    public function test_super_admin_is_forbidden_from_academic_import(): void
    {
        $superAdmin = User::where('role', 'Super Admin')->firstOrFail();
        $file = UploadedFile::fake()->createWithContent('matkul.csv', "Kode MK,Nama MK,SKS,Semester\nTIF101,Test,3,1\n");

        $response = $this->actingAs($superAdmin)
            ->post('/penjadwalan/import', [
                'file' => $file,
            ]);

        $response->assertForbidden();
    }

    public function test_can_automatically_import_spreadsheet_with_standard_headers(): void
    {
        $csvContent = "Kode MK,Nama MK,SKS,Semester,Dosen\n";
        $csvContent .= "TIF101,Pemrograman Web,3,3,Budi Santoso\n";
        $csvContent .= "TIF102,Kalkulus,2,1,Siti Aminah\n";

        $file = UploadedFile::fake()->createWithContent('matkul.csv', $csvContent);

        $response = $this->actingAs($this->facultyUser())
            ->post('/penjadwalan/import', [
                'file' => $file,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'TIF101',
            'nama_mk' => 'Pemrograman Web',
            'sks' => 3,
            'semester' => 3,
        ]);

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'TIF102',
            'nama_mk' => 'Kalkulus',
            'sks' => 2,
            'semester' => 1,
        ]);
    }

    public function test_can_automatically_import_spreadsheet_with_title_rows_and_varied_headers(): void
    {
        // Simulasi file Excel kampus nyata dengan judul di baris 1-3 dan variasi nama kolom
        $csvContent = "UNIVERSITAS MARITIM RAJA ALI HAJI\n";
        $csvContent .= "DAFTAR MATA KULIAH PRODI INFORMATIKA\n";
        $csvContent .= "\n";
        $csvContent .= "NO,KD MKK,MATA KULIAH,KREDIT SKS,SMSTR,DOSEN PENGAMPU\n";
        $csvContent .= "1,TIF301,Kecerdasan Buatan,3 SKS,5,Dr. John Doe\n";
        $csvContent .= "2,TIF302,Jaringan Komputer,3 SKS,5,Jane Smith\n";

        $file = UploadedFile::fake()->createWithContent('daftar_mk_prodi.csv', $csvContent);

        $response = $this->actingAs($this->facultyUser())
            ->post('/penjadwalan/import', [
                'file' => $file,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'TIF301',
            'nama_mk' => 'Kecerdasan Buatan',
            'sks' => 3,
            'semester' => 5,
            'tipe' => 'Wajib',
            'prodi' => 'Informatika',
        ]);

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'TIF302',
            'nama_mk' => 'Jaringan Komputer',
            'sks' => 3,
            'semester' => 5,
        ]);
    }

    public function test_can_automatically_import_even_if_headers_are_minimal(): void
    {
        // Hanya ada kode dan nama mata kuliah, kolom lain otomatis terinferensi dan default aman
        $csvContent = "Kode,Matakuliah\n";
        $csvContent .= "MK-101,Pengantar Teknologi Informasi\n";

        $file = UploadedFile::fake()->createWithContent('minimal.csv', $csvContent);

        $response = $this->actingAs($this->facultyUser())
            ->post('/penjadwalan/import', [
                'file' => $file,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'MK-101',
            'nama_mk' => 'Pengantar Teknologi Informasi',
            'sks' => 3,
            'semester' => 1,
            'tipe' => 'Wajib',
            'prodi' => 'Informatika',
        ]);
    }

    public function test_can_automatically_import_semicolon_delimited_csv(): void
    {
        $csvContent = "Kode MK;Nama MK;SKS;Semester;Dosen\n";
        $csvContent .= "TIF201;Struktur Data;3;3;Budi Santoso\n";

        $file = UploadedFile::fake()->createWithContent('matkul_semicolon.csv', $csvContent);

        $response = $this->actingAs($this->facultyUser())
            ->post('/penjadwalan/import', [
                'file' => $file,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'TIF201',
            'nama_mk' => 'Struktur Data',
            'sks' => 3,
            'semester' => 3,
        ]);
    }

    public function test_can_download_excel_template_for_mata_kuliah(): void
    {
        $response = $this->actingAs($this->facultyUser())
            ->get('/penjadwalan/template');

        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename=template-mata-kuliah.xlsx');
    }

    public function test_can_import_with_verified_items_edited_in_preview(): void
    {
        $verifiedItems = [
            [
                'kode_mk' => 'UNV101-A',
                'nama_mk' => 'Pendidikan Agama Islam (Edited)',
                'sks' => 2,
                'semester' => 1,
                'kelas' => 'A',
                'tipe' => 'Wajib',
                'prodi' => 'Universitas',
                'kategori' => 'MK Universitas',
                'dosen_ketua' => 'Dr. Ahmad Fauzi',
                'dosen_anggota' => null,
            ],
            [
                'kode_mk' => 'FST101-B',
                'nama_mk' => 'Kalkulus I (Edited)',
                'sks' => 3,
                'semester' => 1,
                'kelas' => 'B',
                'tipe' => 'Wajib',
                'prodi' => 'Fakultas',
                'kategori' => 'MK Fakultas',
                'dosen_ketua' => 'Dr. Hendra',
                'dosen_anggota' => null,
            ],
        ];

        $response = $this->actingAs($this->facultyUser())
            ->post('/penjadwalan/import', [
                'verified_items' => json_encode($verifiedItems),
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'UNV101-A',
            'nama_mk' => 'Pendidikan Agama Islam (Edited)',
            'sks' => 2,
            'semester' => 1,
            'kategori' => 'MK Universitas',
        ]);

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'FST101-B',
            'nama_mk' => 'Kalkulus I (Edited)',
            'sks' => 3,
            'semester' => 1,
            'kategori' => 'MK Fakultas',
        ]);
    }

    public function test_fakultas_course_creation_syncs_with_mata_kuliah_details(): void
    {
        $response = $this->actingAs($this->facultyUser())
            ->post('/fakultas/courses', [
                'category_code' => 'UNV',
                'code' => 'UNV999',
                'name' => 'Kewarganegaraan Digital',
                'sks' => 2,
                'semester' => 1,
                'type' => 'THEORY',
                'status' => 'ACTIVE',
            ]);

        $response->assertRedirect(route('fakultas.mkwu'));
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'UNV999',
            'nama_mk' => 'Kewarganegaraan Digital',
            'sks' => 2,
            'semester' => 1,
            'kategori' => 'MK Universitas',
        ]);
    }

    public function test_importing_praktikum_type_does_not_misclassify_as_pilihan(): void
    {
        $csv = "kode_mk,nama_mk,sks,semester,kelas,tipe,prodi,kapasitas_per_kelas\n"
            ."INF201,Praktikum Sistem Basis Data,1,2,A,Praktikum,Teknik Informatika,35\n"
            ."INF501,Kecerdasan Buatan,3,5,A,Pilihan,Teknik Informatika,35\n"
            ."INF601,Pengolahan Citra (Pilihan),3,6,A,Teori,Teknik Informatika,35\n";

        $path = tempnam(sys_get_temp_dir(), 'mk_prak_').'.csv';
        file_put_contents($path, $csv);

        try {
            $importer = app(\App\Services\MataKuliahImportService::class);
            $result = $importer->import($path);

            $this->assertSame(3, $result['created']);

            $this->assertDatabaseHas('mata_kuliah', [
                'kode_mk' => 'INF201-A',
                'nama_mk' => 'Praktikum Sistem Basis Data',
                'tipe' => 'Wajib',
                'butuh_lab' => 1,
            ]);

            $this->assertDatabaseHas('mata_kuliah', [
                'kode_mk' => 'INF501-A',
                'nama_mk' => 'Kecerdasan Buatan',
                'tipe' => 'Pilihan',
                'butuh_lab' => 0,
            ]);

            $this->assertDatabaseHas('mata_kuliah', [
                'kode_mk' => 'INF601-A',
                'nama_mk' => 'Pengolahan Citra (Pilihan)',
                'tipe' => 'Pilihan',
                'kategori' => 'MK Prodi Pilihan',
                'butuh_lab' => 0,
            ]);
        } finally {
            @unlink($path);
        }
    }
}
