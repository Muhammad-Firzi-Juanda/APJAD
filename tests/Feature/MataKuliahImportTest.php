<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MataKuliahImportService;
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

    private function prodiUser(): User
    {
        return User::where('role', 'Prodi')->firstOrFail();
    }

    public function test_super_admin_is_forbidden_from_academic_import(): void
    {
        $superAdmin = User::where('role', 'Super Admin')->firstOrFail();
        $file = UploadedFile::fake()->createWithContent('matkul.csv', "Kode MK,Nama MK,SKS,Semester\nTIF101,Test,3,1\n");

        $response = $this->actingAs($superAdmin)
            ->post(route('prodi.courses.import'), [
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

        $response = $this->actingAs($this->prodiUser())
            ->post(route('prodi.courses.import'), [
                'file' => $file,
            ]);

        $response->assertRedirect(route('prodi.courses.index'));
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'nama_mk' => 'Pemrograman Web',
            'sks' => 3,
            'semester' => 3,
        ]);

        $this->assertDatabaseHas('mata_kuliah', [
            'nama_mk' => 'Kalkulus',
            'sks' => 2,
            'semester' => 1,
        ]);
    }

    public function test_can_automatically_import_spreadsheet_with_title_rows_and_varied_headers(): void
    {
        $csvContent = "UNIVERSITAS MARITIM RAJA ALI HAJI\n";
        $csvContent .= "DAFTAR MATA KULIAH PRODI INFORMATIKA\n";
        $csvContent .= "\n";
        $csvContent .= "NO,KD MKK,MATA KULIAH,KREDIT SKS,SMSTR,DOSEN PENGAMPU\n";
        $csvContent .= "1,TIF301,Kecerdasan Buatan,3 SKS,5,Dr. John Doe\n";
        $csvContent .= "2,TIF302,Jaringan Komputer,3 SKS,5,Jane Smith\n";

        $file = UploadedFile::fake()->createWithContent('daftar_mk_prodi.csv', $csvContent);

        $response = $this->actingAs($this->prodiUser())
            ->post(route('prodi.courses.import'), [
                'file' => $file,
            ]);

        $response->assertRedirect(route('prodi.courses.index'));
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'nama_mk' => 'Kecerdasan Buatan',
            'sks' => 3,
            'semester' => 5,
            'tipe' => 'Wajib',
        ]);

        $this->assertDatabaseHas('mata_kuliah', [
            'nama_mk' => 'Jaringan Komputer',
            'sks' => 3,
            'semester' => 5,
        ]);
    }

    public function test_can_automatically_import_even_if_headers_are_minimal(): void
    {
        $csvContent = "Kode,Matakuliah\n";
        $csvContent .= "MK-101,Pengantar Teknologi Informasi\n";

        $file = UploadedFile::fake()->createWithContent('minimal.csv', $csvContent);

        $response = $this->actingAs($this->prodiUser())
            ->post(route('prodi.courses.import'), [
                'file' => $file,
            ]);

        $response->assertRedirect(route('prodi.courses.index'));
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'nama_mk' => 'Pengantar Teknologi Informasi',
            'sks' => 3,
            'semester' => 1,
            'tipe' => 'Wajib',
        ]);
    }

    public function test_can_automatically_import_semicolon_delimited_csv(): void
    {
        $csvContent = "Kode MK;Nama MK;SKS;Semester;Dosen\n";
        $csvContent .= "TIF201;Struktur Data;3;3;Budi Santoso\n";

        $file = UploadedFile::fake()->createWithContent('matkul_semicolon.csv', $csvContent);

        $response = $this->actingAs($this->prodiUser())
            ->post(route('prodi.courses.import'), [
                'file' => $file,
            ]);

        $response->assertRedirect(route('prodi.courses.index'));
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'nama_mk' => 'Struktur Data',
            'sks' => 3,
            'semester' => 3,
        ]);
    }

    public function test_can_download_excel_template_for_mata_kuliah(): void
    {
        $response = $this->actingAs($this->prodiUser())
            ->get(route('prodi.courses.template'));

        $response->assertOk();
        $response->assertHeader('content-disposition');
    }

    public function test_can_import_with_verified_items_edited_in_preview(): void
    {
        $verifiedItems = [
            [
                'kode_mk' => 'TIF401-A',
                'nama_mk' => 'Rekayasa Perangkat Lunak (Edited)',
                'sks' => 3,
                'semester' => 4,
                'kelas' => 'A',
                'tipe' => 'Wajib',
                'dosen_ketua' => 'Dr. Ahmad Fauzi',
                'dosen_anggota' => null,
            ],
            [
                'kode_mk' => 'TIF402-B',
                'nama_mk' => 'Pemrograman Mobile (Edited)',
                'sks' => 3,
                'semester' => 5,
                'kelas' => 'B',
                'tipe' => 'Pilihan',
                'dosen_ketua' => 'Dr. Hendra',
                'dosen_anggota' => null,
            ],
        ];

        $response = $this->actingAs($this->prodiUser())
            ->post(route('prodi.courses.import'), [
                'verified_items' => json_encode($verifiedItems),
            ]);

        $response->assertRedirect(route('prodi.courses.index'));
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'TIF401-A',
            'nama_mk' => 'Rekayasa Perangkat Lunak (Edited)',
            'sks' => 3,
            'semester' => 4,
        ]);

        $this->assertDatabaseHas('mata_kuliah', [
            'kode_mk' => 'TIF402-B',
            'nama_mk' => 'Pemrograman Mobile (Edited)',
            'sks' => 3,
            'semester' => 5,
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
            $importer = app(MataKuliahImportService::class);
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
