<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\MataKuliah;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Ruangan;
use App\Services\MataKuliahImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminCourseController extends Controller
{
    /**
     * Helper to get prodi aliases.
     *
     * @return list<string>
     */
    protected function getProdiNames(Prodi $prodi): array
    {
        $prodiName = $prodi->nama;
        $cleanName = trim(preg_replace('/^(S1|D3|D4|S2)\s+/i', '', $prodiName));
        $names = [$prodiName, $cleanName];

        if (str_contains(strtolower($prodiName), 'informatik')) {
            $names = array_merge($names, ['Teknik Informatika', 'S1 Teknik Informatika', 'Teknik Informatik']);
        }
        if (str_contains(strtolower($prodiName), 'elektro')) {
            $names = array_merge($names, ['Teknik Elektro', 'S1 Teknik Elektro']);
        }

        return array_values(array_unique(array_filter($names)));
    }

    /**
     * Halaman Pengelolaan Mata Kuliah per Program Studi untuk Admin.
     */
    public function prodiIndex(Prodi $prodi, Request $request): View
    {
        $prodi->load(['jurusan', 'fakultas']);
        $prodiNames = $this->getProdiNames($prodi);

        // Data dosen: dosen prodi ini + dosen master dari Data Dosen (prodi kosong/umum)
        $dosens = Dosen::where(function ($q) use ($prodiNames) {
            $q->whereIn('prodi', $prodiNames)
                ->orWhereNull('prodi')
                ->orWhere('prodi', '');
        })
            ->where('is_active', true)
            ->orderBy('nama')
            ->get();

        // Mata kuliah terdaftar untuk prodi ini
        $query = MataKuliahDetail::with(['dosenKetua', 'dosenAnggota', 'dosenAnggota2', 'dosenAnggota3'])
            ->whereIn('prodi', $prodiNames)
            ->where('is_active', true)
            ->orderBy('semester')
            ->orderBy('kode_mk');

        if ($request->filled('semester') && $request->semester !== 'all') {
            $query->where('semester', (int) $request->semester);
        }

        if ($request->filled('tipe') && $request->tipe !== 'all') {
            $query->where('tipe', $request->tipe);
        }

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('kode_mk', 'like', "%{$keyword}%")
                    ->orWhere('nama_mk', 'like', "%{$keyword}%");
            });
        }

        $allMks = $query->get();
        $mataKuliahs = $allMks->groupBy('semester');

        // Navigasi semua prodi aktif untuk selector / switcher
        $allProdis = Prodi::with('jurusan')
            ->where('status', 'ACTIVE')
            ->orderBy('nama')
            ->get();

        $stats = [
            'total_mk' => $allMks->count(),
            'total_sks' => $allMks->sum('sks'),
            'total_dosen' => $dosens->count(),
            'total_kelas' => $allMks->sum('jumlah_kelas'),
        ];

        return view('admin.mata-kuliah-prodi', compact(
            'prodi',
            'prodiNames',
            'dosens',
            'mataKuliahs',
            'allProdis',
            'stats'
        ));
    }

    /**
     * Simpan Mata Kuliah Baru untuk Program Studi tertentu.
     */
    public function prodiStore(Request $request, Prodi $prodi): RedirectResponse
    {
        $prodiNames = $this->getProdiNames($prodi);

        $validated = $request->validate([
            'kode_mk' => ['required', 'string', 'max:50'],
            'nama_mk' => ['required', 'string', 'max:150'],
            'sks' => ['required', 'integer', 'min:1', 'max:6'],
            'semester' => ['required', 'integer', 'min:1', 'max:8'],
            'tipe' => ['required', 'in:Wajib,Pilihan'],
            'jumlah_kelas' => ['required', 'integer', 'min:1', 'max:10'],
            'kapasitas_per_kelas' => ['required', 'integer', 'min:1', 'max:200'],
            'dosen_ketua_id' => ['nullable', 'exists:dosens,id'],
            'dosen_anggota_id' => ['nullable', 'exists:dosens,id'],
            'butuh_lab' => ['nullable', 'boolean'],
            'jenis_praktikum' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'kode_mk.required' => 'Kode Mata Kuliah wajib diisi!',
            'nama_mk.required' => 'Nama Mata Kuliah wajib diisi!',
            'sks.required' => 'SKS wajib diisi!',
            'semester.required' => 'Semester wajib dipilih!',
        ]);

        // Verifikasi dosen ketua & anggota (boleh dosen prodi ini atau dosen umum dari Data Dosen)
        if (! empty($validated['dosen_ketua_id'])) {
            $dosen = Dosen::find($validated['dosen_ketua_id']);
            if ($dosen && ! empty($dosen->prodi) && ! in_array($dosen->prodi, $prodiNames, true)) {
                return back()->withInput()
                    ->withErrors(['dosen_ketua_id' => 'Dosen Ketua yang dipilih bukan dosen dari Program Studi ini!'])
                    ->with('flash_error', 'Dosen Ketua yang dipilih bukan dosen dari Program Studi ini!');
            }
        }

        if (! empty($validated['dosen_anggota_id'])) {
            $dosen = Dosen::find($validated['dosen_anggota_id']);
            if ($dosen && ! empty($dosen->prodi) && ! in_array($dosen->prodi, $prodiNames, true)) {
                return back()->withInput()
                    ->withErrors(['dosen_anggota_id' => 'Dosen Anggota yang dipilih bukan dosen dari Program Studi ini!'])
                    ->with('flash_error', 'Dosen Anggota yang dipilih bukan dosen dari Program Studi ini!');
            }
        }

        $validated['faculty_id'] = $prodi->fakultas_id ?? $prodi->jurusan?->fakultas_id;
        $validated['prodi'] = $prodi->nama;
        $validated['kategori'] = 'MK Prodi '.$validated['tipe'];
        $validated['butuh_lab'] = $request->boolean('butuh_lab');
        $validated['jenis_praktikum'] = $validated['butuh_lab'] ? (trim((string) ($validated['jenis_praktikum'] ?? '')) ?: null) : null;
        $validated['is_active'] = true;
        $validated['status_tawar'] = true;

        MataKuliahDetail::create($validated);

        return redirect()->route('admin.mata-kuliah.prodi', ['prodi' => $prodi->id])
            ->with('flash_success', 'Mata kuliah '.$validated['nama_mk'].' berhasil ditambahkan ke '.$prodi->nama.'!');
    }

    /**
     * Update Mata Kuliah Program Studi.
     */
    public function prodiUpdate(Request $request, Prodi $prodi, MataKuliahDetail $mataKuliah): RedirectResponse
    {
        $prodiNames = $this->getProdiNames($prodi);

        $validated = $request->validate([
            'kode_mk' => ['required', 'string', 'max:50'],
            'nama_mk' => ['required', 'string', 'max:150'],
            'sks' => ['required', 'integer', 'min:1', 'max:6'],
            'semester' => ['required', 'integer', 'min:1', 'max:8'],
            'tipe' => ['required', 'in:Wajib,Pilihan'],
            'jumlah_kelas' => ['required', 'integer', 'min:1', 'max:10'],
            'kapasitas_per_kelas' => ['required', 'integer', 'min:1', 'max:200'],
            'dosen_ketua_id' => ['nullable', 'exists:dosens,id'],
            'dosen_anggota_id' => ['nullable', 'exists:dosens,id'],
            'butuh_lab' => ['nullable', 'boolean'],
            'jenis_praktikum' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($validated['dosen_ketua_id'])) {
            $dosen = Dosen::find($validated['dosen_ketua_id']);
            if ($dosen && ! empty($dosen->prodi) && ! in_array($dosen->prodi, $prodiNames, true)) {
                return back()->withInput()
                    ->withErrors(['dosen_ketua_id' => 'Dosen Ketua yang dipilih bukan dosen dari Program Studi ini!'])
                    ->with('flash_error', 'Dosen Ketua yang dipilih bukan dosen dari Program Studi ini!');
            }
        }

        if (! empty($validated['dosen_anggota_id'])) {
            $dosen = Dosen::find($validated['dosen_anggota_id']);
            if ($dosen && ! empty($dosen->prodi) && ! in_array($dosen->prodi, $prodiNames, true)) {
                return back()->withInput()
                    ->withErrors(['dosen_anggota_id' => 'Dosen Anggota yang dipilih bukan dosen dari Program Studi ini!'])
                    ->with('flash_error', 'Dosen Anggota yang dipilih bukan dosen dari Program Studi ini!');
            }
        }

        $validated['faculty_id'] = $prodi->fakultas_id ?? $prodi->jurusan?->fakultas_id ?? $mataKuliah->faculty_id;
        $validated['prodi'] = $prodi->nama;
        $validated['kategori'] = 'MK Prodi '.$validated['tipe'];
        $validated['butuh_lab'] = $request->boolean('butuh_lab');
        $validated['jenis_praktikum'] = $validated['butuh_lab'] ? (trim((string) ($validated['jenis_praktikum'] ?? '')) ?: null) : null;

        $mataKuliah->update($validated);

        return redirect()->route('admin.mata-kuliah.prodi', ['prodi' => $prodi->id])
            ->with('flash_success', 'Mata kuliah '.$validated['nama_mk'].' berhasil diperbarui!');
    }

    /**
     * Hapus Mata Kuliah Program Studi.
     */
    public function prodiDestroy(Request $request, Prodi $prodi, MataKuliahDetail $mataKuliah): RedirectResponse
    {
        $rombelIds = $mataKuliah->rombels()->pluck('id');
        if ($rombelIds->isNotEmpty()) {
            DB::table('jadwals')->whereIn('rombel_id', $rombelIds)->delete();
            DB::table('rombels')->whereIn('id', $rombelIds)->delete();
        }

        $namaMk = $mataKuliah->nama_mk;
        $mataKuliah->delete();

        return redirect()->route('admin.mata-kuliah.prodi', ['prodi' => $prodi->id])
            ->with('flash_success', 'Mata kuliah '.$namaMk.' berhasil dihapus.');
    }

    /**
     * Hapus massal Mata Kuliah Program Studi yang dipilih.
     */
    public function prodiBulkDestroy(Request $request, Prodi $prodi): RedirectResponse
    {
        $validated = $request->validate([
            'selected_ids' => ['required', 'array', 'min:1'],
            'selected_ids.*' => ['integer'],
        ], [
            'selected_ids.required' => 'Pilih minimal satu mata kuliah untuk dihapus.',
            'selected_ids.min' => 'Pilih minimal satu mata kuliah untuk dihapus.',
        ]);

        $prodiNames = $this->getProdiNames($prodi);
        $mks = MataKuliahDetail::whereIn('id', $validated['selected_ids'])
            ->whereIn('prodi', $prodiNames)
            ->get();

        if ($mks->isEmpty()) {
            return redirect()->route('admin.mata-kuliah.prodi', ['prodi' => $prodi->id])
                ->with('flash_error', 'Tidak ada mata kuliah yang valid untuk dihapus.');
        }

        $deletedCount = 0;
        DB::transaction(function () use ($mks, &$deletedCount) {
            foreach ($mks as $mk) {
                $rombelIds = $mk->rombels()->pluck('id');
                if ($rombelIds->isNotEmpty()) {
                    DB::table('jadwals')->whereIn('rombel_id', $rombelIds)->delete();
                    DB::table('rombels')->whereIn('id', $rombelIds)->delete();
                }
                $mk->delete();
                $deletedCount++;
            }
        });

        return redirect()->route('admin.mata-kuliah.prodi', ['prodi' => $prodi->id])
            ->with('flash_success', "{$deletedCount} mata kuliah berhasil dihapus dari {$prodi->nama}.");
    }

    /**
     * Unduh template Excel khusus Program Studi ini.
     */
    public function prodiDownloadTemplate(Prodi $prodi): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('mata_kuliah_prodi');

        $headers = MataKuliahImportService::HEADERS;
        $sheet->fromArray([$headers], null, 'A1');

        $kodePrefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $prodi->kode ?: 'MKP'));
        $sheet->fromArray([
            [$kodePrefix.'101', 'Algoritma dan Pemrograman', 3, 1, 'A', 'Wajib', $prodi->nama, 'Dr. Budi Santoso, M.Kom', '', 2, 40, 'Ya', 'Komputer'],
            [$kodePrefix.'102', 'Struktur Data', 3, 2, 'A', 'Wajib', $prodi->nama, 'Siti Aminah, M.Kom', '', 2, 40, 'Ya', 'Komputer'],
            [$kodePrefix.'501', 'Kecerdasan Buatan', 3, 5, 'A', 'Pilihan', $prodi->nama, 'Dr. Budi Santoso, M.Kom', '', 1, 35, 'Tidak', ''],
        ], null, 'A2');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0860BE'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];
        $sheet->getStyle('A1:M1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(24);

        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $safeSlug = preg_replace('/[^a-z0-9]+/i', '_', strtolower($prodi->nama));
        $filename = "template_mk_{$safeSlug}.xlsx";
        $path = tempnam(sys_get_temp_dir(), 'mk_prodi_tpl_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    /**
     * Preview file import Excel MK Prodi dengan deteksi otomatis.
     */
    public function prodiPreviewImport(Request $request, Prodi $prodi, MataKuliahImportService $importer): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $extension = strtolower($request->file('file')->getClientOriginalExtension());
        if (! in_array($extension, ['xlsx', 'xls', 'csv', 'ods', 'txt'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Format file tidak didukung. Harap gunakan file .xlsx, .xls, .csv, atau .ods.',
            ], 422);
        }

        try {
            $defaults = [
                'prodi' => $prodi->nama,
                'tipe' => 'Wajib',
            ];
            $path = $request->file('file')->getRealPath();
            $data = $importer->preview($path, $defaults);

            if (! empty($data['items'])) {
                $data['items'] = array_map(function ($it) use ($prodi) {
                    $tipe = in_array($it['tipe'] ?? '', ['Wajib', 'Pilihan'], true) ? $it['tipe'] : 'Wajib';
                    $it['prodi'] = $prodi->nama;
                    $it['pemilik'] = $prodi->nama;
                    $it['tipe'] = $tipe;
                    $it['kategori'] = 'MK Prodi '.$tipe;

                    return $it;
                }, $data['items']);
            }

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca spreadsheet: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Simpan hasil import MK Prodi dari Excel / verified preview.
     */
    public function prodiImport(Request $request, Prodi $prodi, MataKuliahImportService $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['nullable', 'file', 'max:10240'],
            'verified_items' => ['nullable', 'string'],
        ]);

        $defaults = [
            'prodi' => $prodi->nama,
            'tipe' => 'Wajib',
        ];

        $items = [];
        if ($request->filled('verified_items')) {
            $decoded = json_decode($request->verified_items, true);
            if (is_array($decoded) && ! empty($decoded)) {
                $items = $decoded;
            }
        }

        $path = $request->hasFile('file') ? $request->file('file')->getRealPath() : '';
        if (empty($items) && $path !== '') {
            $preview = $importer->preview($path, $defaults);
            $items = $preview['items'] ?? [];
        }

        if (empty($items)) {
            return redirect()->route('admin.mata-kuliah.prodi', ['prodi' => $prodi->id])
                ->with('flash_error', 'Tidak ada data mata kuliah yang valid untuk diimpor.');
        }

        $normalizedItems = array_map(function ($it) use ($prodi) {
            $tipe = in_array($it['tipe'] ?? '', ['Wajib', 'Pilihan'], true) ? $it['tipe'] : 'Wajib';
            $it['prodi'] = $prodi->nama;
            $it['pemilik'] = $prodi->nama;
            $it['tipe'] = $tipe;
            $it['kategori'] = 'MK Prodi '.$tipe;

            return $it;
        }, $items);

        $result = $importer->import($path, [], $defaults, $normalizedItems);

        return redirect()->route('admin.mata-kuliah.prodi', ['prodi' => $prodi->id])
            ->with('flash_success', "Import selesai untuk {$prodi->nama}: {$result['created']} ditambahkan, {$result['updated']} diperbarui.");
    }

    /**
     * Halaman Monitoring Jadwal Program Studi untuk Admin.
     */
    public function jadwalProdi(Prodi $prodi, Request $request): View
    {
        $prodi->load(['jurusan', 'fakultas']);
        $prodiNames = $this->getProdiNames($prodi);

        $jadwals = Jadwal::with(['rombel.mataKuliah', 'dosen', 'ruangan'])
            ->whereHas('rombel.mataKuliah', function ($q) use ($prodiNames) {
                $q->whereIn('prodi', $prodiNames);
            })
            ->where('is_active', true)
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $perHari = $jadwals->groupBy('hari');

        $allProdis = Prodi::with('jurusan')
            ->where('status', 'ACTIVE')
            ->orderBy('nama')
            ->get();

        $ruangans = Ruangan::where('is_active', true)->orderBy('kode')->get();
        $dosens = Dosen::whereIn('prodi', $prodiNames)->where('is_active', true)->orderBy('nama')->get();

        return view('admin.jadwal-prodi', compact(
            'prodi',
            'jadwals',
            'perHari',
            'hariList',
            'allProdis',
            'ruangans',
            'dosens'
        ));
    }
}
