<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Laboratory;
use App\Models\MataKuliah;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\Room;
use App\Models\Ruangan;
use App\Models\StudyProgramLaboratory;
use App\Models\StudyProgramRoom;
use App\Services\MataKuliahImportService;
use App\Services\SchedulerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProdiCourseController extends Controller
{
    private function isAdminAllProdiMode(): bool
    {
        return Auth::check() && Auth::user()->role === UserRole::ADMIN;
    }

    /**
     * @return \Illuminate\Support\Collection<int, Prodi>
     */
    private function getAllActiveProdis(): \Illuminate\Support\Collection
    {
        $prodis = Prodi::with(['jurusan', 'fakultas'])
            ->where('status', 'ACTIVE')
            ->orderBy('nama')
            ->get();

        if ($prodis->isEmpty()) {
            $prodis = Prodi::with(['jurusan', 'fakultas'])->orderBy('nama')->get();
        }

        return $prodis;
    }

    private function resolveProdiForCourse(?MataKuliahDetail $mataKuliah, \Illuminate\Support\Collection $prodis): ?Prodi
    {
        if (! $mataKuliah) {
            return null;
        }

        $mkProdi = strtolower(trim((string) $mataKuliah->prodi));
        if ($mkProdi === '') {
            return null;
        }

        foreach ($prodis as $p) {
            $names = array_map('strtolower', $this->getProdiNames($p));
            if (in_array($mkProdi, $names, true)) {
                return $p;
            }
        }

        return null;
    }

    private function buildGenerateReportPayload(
        string $judulPeriode,
        array $semesters,
        int $totalTerjadwal,
        array $kegagalan,
        array $dilewati,
        array $logs = [],
        array $peringatan = [],
        array $extra = []
    ): array {
        $ringkasanAlasan = [];
        foreach ($kegagalan as $gagal) {
            $kat = $gagal['kategori_alasan'] ?? 'Gagal Terjadwal';
            $ringkasanAlasan[$kat] = ($ringkasanAlasan[$kat] ?? 0) + 1;
        }

        return array_merge([
            'generated_at' => now()->format('d M Y, H:i'),
            'judul_periode' => $judulPeriode,
            'semesters' => $semesters,
            'total_terjadwal' => $totalTerjadwal,
            'total_gagal' => count($kegagalan),
            'total_dilewati' => count($dilewati),
            'kegagalan' => $kegagalan,
            'dilewati' => $dilewati,
            'ringkasan_alasan' => $ringkasanAlasan,
            'logs' => array_values($logs),
            'peringatan' => array_values(array_unique(array_filter($peringatan))),
        ], $extra);
    }

    private function removeMkFromCachedReport(string $reportKey, string $kodeMk): void
    {
        $existingReport = cache()->get($reportKey);
        if (! is_array($existingReport) || empty($existingReport['kegagalan'])) {
            return;
        }

        $remaining = array_values(array_filter(
            $existingReport['kegagalan'],
            fn ($item) => ($item['kode_mk'] ?? '') !== $kodeMk
        ));
        $ringkasan = [];
        foreach ($remaining as $item) {
            $kat = $item['kategori_alasan'] ?? 'Gagal Terjadwal';
            $ringkasan[$kat] = ($ringkasan[$kat] ?? 0) + 1;
        }
        $existingReport['kegagalan'] = $remaining;
        $existingReport['total_gagal'] = count($remaining);
        $existingReport['ringkasan_alasan'] = $ringkasan;
        cache()->forever($reportKey, $existingReport);
    }

    private function resolveProdi(): Prodi
    {
        $user = Auth::user();
        if (! $user) {
            abort(403, 'Akses ditolak.');
        }

        if ($user->role === UserRole::ADMIN) {
            if (request()->filled('prodi_id')) {
                $requested = Prodi::with(['jurusan', 'fakultas'])->find((int) request('prodi_id'));
                if ($requested) {
                    session(['admin_active_prodi_id' => $requested->id]);

                    return $requested;
                }
            }

            if (session('admin_active_prodi_id')) {
                $fromSession = Prodi::with(['jurusan', 'fakultas'])->find((int) session('admin_active_prodi_id'));
                if ($fromSession) {
                    return $fromSession;
                }
            }

            $fallback = Prodi::with(['jurusan', 'fakultas'])->where('status', 'ACTIVE')->orderBy('id')->first()
                ?? Prodi::with(['jurusan', 'fakultas'])->orderBy('id')->first();

            if (! $fallback) {
                abort(404, 'Belum ada Program Studi aktif di sistem.');
            }

            return $fallback;
        }

        if (! $user->prodi_id) {
            abort(403, 'Akses ditolak: Akun Prodi wajib memiliki Program Studi yang valid.');
        }

        $prodi = Prodi::with(['jurusan', 'fakultas'])->find($user->prodi_id);
        if (! $prodi) {
            abort(403, 'Program Studi tidak ditemukan.');
        }

        return $prodi;
    }

    /**
     * Daftar alias nama Prodi untuk mencocokkan kolom `mata_kuliah_details.prodi`.
     *
     * @return list<string>
     */
    private function getProdiNames(Prodi $prodi): array
    {
        $prodiName = $prodi->nama;
        $cleanName = trim(preg_replace('/^(S1|D3|D4|S2)\s+/i', '', $prodiName));
        $names = [$prodiName, $cleanName, 'S1 '.$cleanName];

        if (str_contains(strtolower($prodiName), 'informatik')) {
            $names = array_merge($names, ['Teknik Informatika', 'S1 Teknik Informatika', 'Teknik Informatik']);
        }
        if (str_contains(strtolower($prodiName), 'elektro')) {
            $names = array_merge($names, ['Teknik Elektro', 'S1 Teknik Elektro']);
        }

        return array_values(array_unique(array_filter($names)));
    }

    private function assertCourseBelongsToProdi(MataKuliahDetail $mataKuliah, Prodi $prodi): void
    {
        $prodiNames = array_map('strtolower', $this->getProdiNames($prodi));
        $mkProdi = strtolower(trim((string) $mataKuliah->prodi));

        if (! in_array($mkProdi, $prodiNames, true)) {
            abort(403, 'Anda tidak memiliki akses pada mata kuliah Program Studi lain.');
        }
    }

    private function assertJadwalBelongsToProdi(Jadwal $jadwal, Prodi $prodi): void
    {
        $mk = $jadwal->rombel?->mataKuliah;
        if (! $mk) {
            abort(403, 'Jadwal tidak memiliki mata kuliah yang valid.');
        }
        $this->assertCourseBelongsToProdi($mk, $prodi);
    }

    // =========================================================================
    // 1. MATA KULIAH PRODI (Tampilan & Fitur Setara MKWU)
    // =========================================================================

    public function index(Request $request): View
    {
        $prodi = $this->resolveProdi();
        $prodiNames = $this->getProdiNames($prodi);

        $query = MataKuliahDetail::with(['dosenKetua', 'dosenAnggota', 'dosenAnggota2', 'dosenAnggota3'])
            ->whereIn('prodi', $prodiNames);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('kode_mk', 'like', "%{$search}%")
                    ->orWhere('nama_mk', 'like', "%{$search}%");
            });
        }

        if ($request->filled('semester')) {
            $query->where('semester', (int) $request->semester);
        }

        if ($request->filled('type') && in_array($request->type, ['THEORY', 'PRACTICUM'], true)) {
            $query->where('butuh_lab', $request->type === 'PRACTICUM');
        }

        if ($request->filled('status') && in_array($request->status, ['ACTIVE', 'INACTIVE'], true)) {
            $query->where('is_active', $request->status === 'ACTIVE');
        }

        $courses = $query->orderBy('semester')->orderBy('kode_mk')->paginate(15)->withQueryString();
        $dosens = Dosen::where('is_active', true)->orderBy('nama')->get();
        $practicumTypes = Laboratory::getAvailablePracticumTypes($prodi->fakultas_id ?? $prodi->jurusan?->fakultas_id);

        return view('prodi.courses.index', compact('prodi', 'courses', 'dosens', 'practicumTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $prodi = $this->resolveProdi();

        $validated = $request->validate([
            'code' => 'required|string|max:30',
            'name' => 'required|string|max:255',
            'sks' => 'required|integer|min:1|max:6',
            'semester' => 'required|integer|min:1|max:8',
            'type' => 'required|in:THEORY,PRACTICUM',
            'jenis_praktikum' => 'nullable|string|max:100',
            'tipe' => 'nullable|in:Wajib,Pilihan',
            'status' => 'nullable|in:ACTIVE,INACTIVE',
            'kelas' => 'nullable|string|max:30',
            'kapasitas_per_kelas' => 'nullable|integer|min:1|max:300',
            'dosen_ketua_id' => 'nullable|exists:dosens,id',
            'nama_dosen_ketua_baru' => 'nullable|string|max:150',
            'dosen_anggota_id' => 'nullable|exists:dosens,id',
            'nama_dosen_anggota_baru' => 'nullable|string|max:150',
            'dosen_anggota_2_id' => 'nullable|exists:dosens,id',
            'nama_dosen_anggota_2_baru' => 'nullable|string|max:150',
            'dosen_anggota_3_id' => 'nullable|exists:dosens,id',
            'nama_dosen_anggota_3_baru' => 'nullable|string|max:150',
        ], [
            'code.required' => 'Kode mata kuliah wajib diisi.',
            'name.required' => 'Nama mata kuliah wajib diisi.',
            'sks.min' => 'SKS minimal 1.',
            'sks.max' => 'SKS maksimal 6.',
            'semester.min' => 'Semester minimal 1.',
            'semester.max' => 'Semester maksimal 8.',
            'type.in' => 'Jenis mata kuliah hanya boleh THEORY atau PRACTICUM.',
            'status.in' => 'Status hanya boleh ACTIVE atau INACTIVE.',
        ]);

        $codeUpper = strtoupper(trim($validated['code']));
        $cleanBaseCode = preg_replace('/-[A-Z]$/', '', $codeUpper);
        $kelasRaw = strtoupper(trim((string) ($validated['kelas'] ?? 'A')));
        if ($kelasRaw === '') {
            $kelasRaw = 'A';
        }
        $kelasParts = array_values(array_filter(array_map('trim', explode(',', $kelasRaw))));
        $jumlahKelas = max(1, count($kelasParts));

        $tipeMk = $validated['tipe'] ?? 'Wajib';
        $kategoriLabel = 'MK Prodi '.$tipeMk;

        $dosenKetuaId = $this->resolveDosenId($validated['dosen_ketua_id'] ?? null, $request->input('nama_dosen_ketua_baru'), $prodi->nama);
        $dosenAnggota1Id = $this->resolveDosenId($validated['dosen_anggota_id'] ?? null, $request->input('nama_dosen_anggota_baru'), $prodi->nama);
        $dosenAnggota2Id = $this->resolveDosenId($validated['dosen_anggota_2_id'] ?? null, $request->input('nama_dosen_anggota_2_baru'), $prodi->nama);
        $dosenAnggota3Id = $this->resolveDosenId($validated['dosen_anggota_3_id'] ?? null, $request->input('nama_dosen_anggota_3_baru'), $prodi->nama);

        MataKuliahDetail::create([
            'faculty_id' => $prodi->fakultas_id ?? $prodi->jurusan?->fakultas_id,
            'kode_mk' => $codeUpper,
            'nama_mk' => trim($validated['name']),
            'sks' => (int) $validated['sks'],
            'semester' => (int) $validated['semester'],
            'kelas' => $kelasRaw,
            'tipe' => $tipeMk,
            'kategori' => $kategoriLabel,
            'prodi' => $prodi->nama,
            'dosen_ketua_id' => $dosenKetuaId,
            'dosen_anggota_id' => $dosenAnggota1Id,
            'dosen_anggota_2_id' => $dosenAnggota2Id,
            'dosen_anggota_3_id' => $dosenAnggota3Id,
            'butuh_lab' => $validated['type'] === 'PRACTICUM',
            'jenis_praktikum' => $validated['type'] === 'PRACTICUM' ? (trim((string) ($validated['jenis_praktikum'] ?? '')) ?: null) : null,
            'is_active' => ($validated['status'] ?? 'ACTIVE') === 'ACTIVE',
            'status_tawar' => true,
            'jumlah_kelas' => $jumlahKelas,
            'kapasitas_per_kelas' => (int) ($validated['kapasitas_per_kelas'] ?? 40),
        ]);

        return redirect()->route('prodi.courses.index')
            ->with('flash_success', "Mata kuliah {$cleanBaseCode} ({$validated['name']}) berhasil ditambahkan ke {$prodi->nama}.");
    }

    public function update(Request $request, MataKuliahDetail $mataKuliah): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $this->assertCourseBelongsToProdi($mataKuliah, $prodi);

        $validated = $request->validate([
            'code' => 'required|string|max:30',
            'name' => 'required|string|max:255',
            'sks' => 'required|integer|min:1|max:6',
            'semester' => 'required|integer|min:1|max:8',
            'type' => 'required|in:THEORY,PRACTICUM',
            'jenis_praktikum' => 'nullable|string|max:100',
            'tipe' => 'nullable|in:Wajib,Pilihan',
            'status' => 'nullable|in:ACTIVE,INACTIVE',
            'kelas' => 'nullable|string|max:30',
            'kapasitas_per_kelas' => 'nullable|integer|min:1|max:300',
            'dosen_ketua_id' => 'nullable|exists:dosens,id',
            'nama_dosen_ketua_baru' => 'nullable|string|max:150',
            'dosen_anggota_id' => 'nullable|exists:dosens,id',
            'nama_dosen_anggota_baru' => 'nullable|string|max:150',
            'dosen_anggota_2_id' => 'nullable|exists:dosens,id',
            'nama_dosen_anggota_2_baru' => 'nullable|string|max:150',
            'dosen_anggota_3_id' => 'nullable|exists:dosens,id',
            'nama_dosen_anggota_3_baru' => 'nullable|string|max:150',
        ]);

        $newCode = strtoupper(trim($validated['code']));
        $cleanBaseCode = preg_replace('/-[A-Z]$/', '', $newCode);
        $kelasRaw = $request->has('kelas')
            ? (strtoupper(trim((string) $request->input('kelas'))) ?: 'A')
            : ($mataKuliah->kelas ?? 'A');
        $kelasParts = array_values(array_filter(array_map('trim', explode(',', $kelasRaw))));
        $jumlahKelas = max(1, count($kelasParts));

        $tipeMk = $validated['tipe'] ?? ($mataKuliah->tipe ?: 'Wajib');
        $kategoriLabel = 'MK Prodi '.$tipeMk;

        $dosenKetuaId = ($request->has('dosen_ketua_id') || $request->filled('nama_dosen_ketua_baru'))
            ? $this->resolveDosenId($validated['dosen_ketua_id'] ?? null, $request->input('nama_dosen_ketua_baru'), $prodi->nama)
            : $mataKuliah->dosen_ketua_id;
        $dosenAnggota1Id = ($request->has('dosen_anggota_id') || $request->filled('nama_dosen_anggota_baru'))
            ? $this->resolveDosenId($validated['dosen_anggota_id'] ?? null, $request->input('nama_dosen_anggota_baru'), $prodi->nama)
            : $mataKuliah->dosen_anggota_id;
        $dosenAnggota2Id = ($request->has('dosen_anggota_2_id') || $request->filled('nama_dosen_anggota_2_baru'))
            ? $this->resolveDosenId($validated['dosen_anggota_2_id'] ?? null, $request->input('nama_dosen_anggota_2_baru'), $prodi->nama)
            : $mataKuliah->dosen_anggota_2_id;
        $dosenAnggota3Id = ($request->has('dosen_anggota_3_id') || $request->filled('nama_dosen_anggota_3_baru'))
            ? $this->resolveDosenId($validated['dosen_anggota_3_id'] ?? null, $request->input('nama_dosen_anggota_3_baru'), $prodi->nama)
            : $mataKuliah->dosen_anggota_3_id;

        $mataKuliah->update([
            'faculty_id' => $prodi->fakultas_id ?? $prodi->jurusan?->fakultas_id ?? $mataKuliah->faculty_id,
            'kode_mk' => $newCode,
            'nama_mk' => trim($validated['name']),
            'sks' => (int) $validated['sks'],
            'semester' => (int) $validated['semester'],
            'kelas' => $kelasRaw,
            'tipe' => $tipeMk,
            'kategori' => $kategoriLabel,
            'prodi' => $prodi->nama,
            'jumlah_kelas' => $jumlahKelas,
            'kapasitas_per_kelas' => $request->filled('kapasitas_per_kelas')
                ? (int) $validated['kapasitas_per_kelas']
                : ($mataKuliah->kapasitas_per_kelas ?? 40),
            'dosen_ketua_id' => $dosenKetuaId,
            'dosen_anggota_id' => $dosenAnggota1Id,
            'dosen_anggota_2_id' => $dosenAnggota2Id,
            'dosen_anggota_3_id' => $dosenAnggota3Id,
            'butuh_lab' => $validated['type'] === 'PRACTICUM',
            'jenis_praktikum' => $validated['type'] === 'PRACTICUM' ? (trim((string) ($validated['jenis_praktikum'] ?? '')) ?: null) : null,
            'is_active' => $request->filled('status')
                ? ($validated['status'] === 'ACTIVE')
                : $mataKuliah->is_active,
        ]);

        return redirect()->route('prodi.courses.index')
            ->with('flash_success', "Data mata kuliah {$cleanBaseCode} berhasil diperbarui.");
    }

    public function toggleStatus(MataKuliahDetail $mataKuliah): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $this->assertCourseBelongsToProdi($mataKuliah, $prodi);

        $mataKuliah->is_active = ! $mataKuliah->is_active;
        $mataKuliah->save();

        $statusLabel = $mataKuliah->is_active ? 'ACTIVE' : 'INACTIVE';

        return redirect()->route('prodi.courses.index')
            ->with('flash_success', "Status mata kuliah {$mataKuliah->kode_mk} diubah menjadi {$statusLabel}.");
    }

    public function destroy(MataKuliahDetail $mataKuliah): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $this->assertCourseBelongsToProdi($mataKuliah, $prodi);

        $rombelIds = $mataKuliah->rombels()->pluck('id');
        if ($rombelIds->isNotEmpty()) {
            DB::table('jadwals')->whereIn('rombel_id', $rombelIds)->delete();
            DB::table('rombels')->whereIn('id', $rombelIds)->delete();
        }

        $code = preg_replace('/-[A-Z]$/', '', (string) $mataKuliah->kode_mk);
        $mataKuliah->delete();

        return redirect()->route('prodi.courses.index')
            ->with('flash_success', "Mata kuliah {$code} berhasil dihapus.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $prodiNames = $this->getProdiNames($prodi);

        $validated = $request->validate([
            'selected_ids' => 'required|array|min:1',
            'selected_ids.*' => 'integer',
        ]);

        $mks = MataKuliahDetail::whereIn('id', $validated['selected_ids'])
            ->whereIn('prodi', $prodiNames)
            ->get();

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

        return redirect()->route('prodi.courses.index')
            ->with('flash_success', "{$deletedCount} data mata kuliah {$prodi->nama} berhasil dihapus.");
    }

    /**
     * Unduh Template Excel (.xlsx) khusus Mata Kuliah Prodi (serupa MKWU, tanpa kolom dosen).
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        $prodi = $this->resolveProdi();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template_MK_Prodi');

        $headers = [
            'kode_mk',
            'nama_mk',
            'sks',
            'semester',
            'kelas',
            'tipe',
            'prodi',
            'jumlah_kelas',
            'kapasitas_per_kelas',
            'butuh_lab',
            'jenis_praktikum',
        ];
        $sheet->fromArray([$headers], null, 'A1');

        $sheet->getStyle('A1:K1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0860BE'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $safeSlug = preg_replace('/[^a-z0-9]+/i', '-', strtolower($prodi->nama));
        $filename = "template-mk-prodi-{$safeSlug}.xlsx";
        $path = tempnam(sys_get_temp_dir(), 'mk_prodi_tpl_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    /**
     * Preview Import Excel Mata Kuliah Prodi.
     */
    public function previewImport(Request $request, MataKuliahImportService $importer): JsonResponse
    {
        $prodi = $this->resolveProdi();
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
            $data = $importer->preview($request->file('file')->getRealPath(), $defaults);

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
     * Simpan hasil Import Mata Kuliah Prodi dari Excel / verified preview.
     */
    public function import(Request $request, MataKuliahImportService $importer): RedirectResponse
    {
        $prodi = $this->resolveProdi();

        $request->validate([
            'file' => 'nullable|file|max:10240',
            'verified_items' => 'nullable|string',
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

        if (empty($items) && $request->hasFile('file')) {
            $analysis = $importer->preview($request->file('file')->getRealPath(), $defaults);
            $items = $analysis['items'] ?? [];
        }

        if (empty($items)) {
            return redirect()->route('prodi.courses.index')
                ->with('flash_error', 'Tidak ada data mata kuliah yang valid untuk diimpor.');
        }

        $importedCount = 0;
        foreach ($items as $item) {
            $rawKode = trim((string) ($item['kode_mk'] ?? ''));
            $rawNama = trim((string) ($item['nama_mk'] ?? ''));
            if ($rawKode === '' || $rawNama === '') {
                continue;
            }

            $codeUpper = strtoupper($rawKode);
            $cleanBaseCode = preg_replace('/-[A-Z]$/', '', $codeUpper);
            $sks = max(1, min(6, (int) ($item['sks'] ?? 2)));
            $semester = max(1, min(8, (int) ($item['semester'] ?? 1)));
            $tipeMk = in_array($item['tipe'] ?? '', ['Wajib', 'Pilihan'], true) ? $item['tipe'] : 'Wajib';
            $kategoriLabel = 'MK Prodi '.$tipeMk;

            $jenisPraktikum = trim((string) ($item['jenis_praktikum'] ?? '')) ?: null;
            $isLab = (! empty($item['butuh_lab']) && in_array(strtolower((string) $item['butuh_lab']), ['1', 'ya', 'true', 'lab'], true))
                || $jenisPraktikum !== null;
            $type = ($item['type'] ?? '') === 'PRACTICUM' || $isLab ? 'PRACTICUM' : 'THEORY';

            $jumlahKelas = max(1, min(10, (int) ($item['jumlah_kelas'] ?? 1)));
            $kelasRaw = strtoupper(trim((string) ($item['kelas'] ?? '')));
            if ($kelasRaw === '') {
                $kelasRaw = implode(', ', array_slice(range('A', 'Z'), 0, $jumlahKelas));
            } else {
                $kelasParts = array_values(array_filter(array_map('trim', explode(',', $kelasRaw))));
                if (count($kelasParts) > $jumlahKelas) {
                    $jumlahKelas = min(10, count($kelasParts));
                }
            }

            // Hanya cocokkan Kode/Nama Dosen yang sudah terdaftar di Data Dosen (tidak auto-create)
            $dosenKetuaId = isset($item['dosen_ketua']) ? Dosen::findByCodeOrName((string) $item['dosen_ketua'])?->id : null;
            $dosenAnggotaId = isset($item['dosen_anggota']) ? Dosen::findByCodeOrName((string) $item['dosen_anggota'])?->id : null;

            $detailPayload = [
                'faculty_id' => $prodi->fakultas_id ?? $prodi->jurusan?->fakultas_id,
                'nama_mk' => $rawNama,
                'sks' => $sks,
                'semester' => $semester,
                'kelas' => $kelasRaw,
                'tipe' => $tipeMk,
                'kategori' => $kategoriLabel,
                'prodi' => $prodi->nama,
                'butuh_lab' => $type === 'PRACTICUM',
                'jenis_praktikum' => $type === 'PRACTICUM' ? $jenisPraktikum : null,
                'is_active' => true,
                'status_tawar' => true,
                'jumlah_kelas' => $jumlahKelas,
                'kapasitas_per_kelas' => max(10, min(200, (int) ($item['kapasitas_per_kelas'] ?? 40))),
            ];
            if ($dosenKetuaId !== null) {
                $detailPayload['dosen_ketua_id'] = $dosenKetuaId;
            }
            if ($dosenAnggotaId !== null) {
                $detailPayload['dosen_anggota_id'] = $dosenAnggotaId;
            }

            MataKuliahDetail::updateOrCreate(
                [
                    'kode_mk' => $codeUpper,
                    'prodi' => $prodi->nama,
                ],
                $detailPayload
            );

            $importedCount++;
        }

        return redirect()->route('prodi.courses.index')
            ->with('flash_success', "Berhasil mengimpor {$importedCount} mata kuliah untuk {$prodi->nama}!");
    }

    /**
     * Unduh Template Tim Dosen dinamis (0-3 anggota) khusus MK Prodi.
     */
    public function downloadTimDosenTemplate(Request $request): BinaryFileResponse
    {
        $prodi = $this->resolveProdi();
        $prodiNames = $this->getProdiNames($prodi);
        $anggotaCount = max(0, min(3, (int) $request->input('anggota_count', 1)));

        $headers = ['nama_mk', 'kelas', 'dosen_ketua'];
        for ($i = 1; $i <= $anggotaCount; $i++) {
            $headers[] = 'dosen_anggota_'.$i;
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Tim_Dosen_Prodi');
        $sheet->fromArray([$headers], null, 'A1');

        $existingDetails = MataKuliahDetail::with(['dosenKetua', 'dosenAnggota', 'dosenAnggota2', 'dosenAnggota3'])
            ->whereIn('prodi', $prodiNames)
            ->where('is_active', true)
            ->orderBy('nama_mk')
            ->orderBy('kelas')
            ->orderBy('kode_mk')
            ->get();

        $rows = [];
        foreach ($existingDetails as $detail) {
            $kelasLabel = trim((string) ($detail->kelas ?? ''));
            if ($kelasLabel === '' && preg_match('/-([A-Z])$/i', (string) $detail->kode_mk, $m)) {
                $kelasLabel = strtoupper($m[1]);
            }
            if ($kelasLabel === '') {
                $kelasLabel = 'A';
            }

            $row = [
                $detail->nama_mk,
                $kelasLabel,
                $detail->dosenKetua?->inisial ?? '',
            ];

            $anggotaList = [
                $detail->dosenAnggota?->inisial ?? '',
                $detail->dosenAnggota2?->inisial ?? '',
                $detail->dosenAnggota3?->inisial ?? '',
            ];
            for ($i = 0; $i < $anggotaCount; $i++) {
                $row[] = $anggotaList[$i] ?? '';
            }

            $rows[] = $row;
        }

        if (! empty($rows)) {
            $sheet->fromArray($rows, null, 'A2');
        }

        $lastColLetter = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastColLetter}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0F766E'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        for ($c = 1; $c <= count($headers); $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }

        $safeSlug = preg_replace('/[^a-z0-9]+/i', '-', strtolower($prodi->nama));
        $filename = "template-tim-dosen-{$safeSlug}-{$anggotaCount}anggota.xlsx";
        $path = tempnam(sys_get_temp_dir(), 'tim_dosen_prodi_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    /**
     * Preview Import Tim Dosen untuk Mata Kuliah Prodi.
     */
    public function previewTimDosenImport(Request $request): JsonResponse
    {
        $prodi = $this->resolveProdi();
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $extension = strtolower($request->file('file')->getClientOriginalExtension());
        if (! in_array($extension, ['xlsx', 'xls', 'csv', 'ods', 'txt'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Format file tidak didukung. Harap gunakan .xlsx, .xls, .csv, atau .ods.',
            ], 422);
        }

        try {
            $parsed = $this->parseTimDosenSpreadsheet(
                $request->file('file')->getRealPath(),
                $this->getProdiNames($prodi)
            );

            return response()->json([
                'success' => true,
                'data' => $parsed,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca spreadsheet tim dosen: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Simpan hasil Import Tim Dosen ke tabel Mata Kuliah Prodi berdasarkan Nama MK & Kelas.
     */
    public function importTimDosen(Request $request): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $prodiNames = $this->getProdiNames($prodi);

        $request->validate([
            'file' => ['nullable', 'file', 'max:10240'],
            'verified_items' => ['nullable', 'string'],
        ]);

        $items = [];
        if ($request->filled('verified_items')) {
            $decoded = json_decode($request->verified_items, true);
            if (is_array($decoded) && ! empty($decoded)) {
                $items = $decoded;
            }
        }

        if (empty($items) && $request->hasFile('file')) {
            $parsed = $this->parseTimDosenSpreadsheet($request->file('file')->getRealPath(), $prodiNames);
            $items = $parsed['items'] ?? [];
        }

        if (empty($items)) {
            return redirect()->route('prodi.courses.index')
                ->with('flash_error', 'Tidak ada baris data tim dosen yang valid untuk diimpor.');
        }

        $updatedCount = 0;
        $unmatchedCount = 0;

        foreach ($items as $item) {
            $detail = null;
            if (! empty($item['matched_detail_id'])) {
                $detail = MataKuliahDetail::where('id', (int) $item['matched_detail_id'])
                    ->whereIn('prodi', $prodiNames)
                    ->first();
            }

            if (! $detail) {
                $namaMk = trim((string) ($item['nama_mk'] ?? ''));
                $kelas = strtoupper(trim((string) ($item['kelas'] ?? '')));
                $detail = $this->findDetailByNamaAndKelas($prodiNames, $namaMk, $kelas);
            }

            if (! $detail) {
                $unmatchedCount++;

                continue;
            }

            $ketuaRaw = trim((string) ($item['dosen_ketua_raw'] ?? $item['dosen_ketua'] ?? ''));
            $ketuaId = $ketuaRaw !== '' ? (Dosen::findByCodeOrName($ketuaRaw)?->id ?? ($item['dosen_ketua_id'] ?? null)) : null;

            $anggota1Raw = trim((string) ($item['dosen_anggota_1_raw'] ?? $item['dosen_anggota_1'] ?? ''));
            $anggota1Id = $anggota1Raw !== '' ? (Dosen::findByCodeOrName($anggota1Raw)?->id ?? ($item['dosen_anggota_1_id'] ?? null)) : null;

            $anggota2Raw = trim((string) ($item['dosen_anggota_2_raw'] ?? $item['dosen_anggota_2'] ?? ''));
            $anggota2Id = $anggota2Raw !== '' ? (Dosen::findByCodeOrName($anggota2Raw)?->id ?? ($item['dosen_anggota_2_id'] ?? null)) : null;

            $anggota3Raw = trim((string) ($item['dosen_anggota_3_raw'] ?? $item['dosen_anggota_3'] ?? ''));
            $anggota3Id = $anggota3Raw !== '' ? (Dosen::findByCodeOrName($anggota3Raw)?->id ?? ($item['dosen_anggota_3_id'] ?? null)) : null;

            $usedIds = [];
            if ($ketuaId) {
                $usedIds[] = (int) $ketuaId;
            }
            foreach (['anggota1Id', 'anggota2Id', 'anggota3Id'] as $varName) {
                if ($$varName && in_array((int) $$varName, $usedIds, true)) {
                    $$varName = null;
                } elseif ($$varName) {
                    $usedIds[] = (int) $$varName;
                }
            }

            $detail->update([
                'dosen_ketua_id' => $ketuaId ? (int) $ketuaId : null,
                'dosen_anggota_id' => $anggota1Id ? (int) $anggota1Id : null,
                'dosen_anggota_2_id' => $anggota2Id ? (int) $anggota2Id : null,
                'dosen_anggota_3_id' => $anggota3Id ? (int) $anggota3Id : null,
            ]);
            $updatedCount++;
        }

        $msg = "Import Tim Dosen {$prodi->nama} selesai: {$updatedCount} kelas mata kuliah diperbarui.";
        if ($unmatchedCount > 0) {
            $msg .= " ({$unmatchedCount} baris tidak cocok dengan Nama MK & Kelas yang ada.)";
        }

        return redirect()->route('prodi.courses.index')->with('flash_success', $msg);
    }

    /**
     * @param  list<string>  $prodiNames
     */
    protected function findDetailByNamaAndKelas(array $prodiNames, string $namaMk, string $kelas): ?MataKuliahDetail
    {
        if ($namaMk === '') {
            return null;
        }

        $candidates = MataKuliahDetail::whereIn('prodi', $prodiNames)
            ->where('is_active', true)
            ->whereRaw('LOWER(TRIM(nama_mk)) = ?', [strtolower($namaMk)])
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        if ($kelas === '') {
            return $candidates->first();
        }

        foreach ($candidates as $cand) {
            $candKelas = strtoupper(trim((string) ($cand->kelas ?? '')));
            if ($candKelas === $kelas) {
                return $cand;
            }
            if (preg_match('/-([A-Z])$/i', (string) $cand->kode_mk, $m) && strtoupper($m[1]) === $kelas) {
                return $cand;
            }
            if ($candKelas === '' && $kelas === 'A') {
                return $cand;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $prodiNames
     * @return array{items: list<array<string, mixed>>, summary: array{total: int, cocok: int, tidak_ditemukan: int}}
     */
    protected function parseTimDosenSpreadsheet(string $path, array $prodiNames): array
    {
        $reader = IOFactory::createReaderForFile($path);
        if ($reader instanceof Csv) {
            $sample = file_get_contents($path, false, null, 0, 8192) ?: '';
            $commaCount = substr_count($sample, ',');
            $semicolonCount = substr_count($sample, ';');
            $tabCount = substr_count($sample, "\t");

            if ($semicolonCount > $commaCount && $semicolonCount > $tabCount) {
                $reader->setDelimiter(';');
            } elseif ($tabCount > $commaCount && $tabCount > $semicolonCount) {
                $reader->setDelimiter("\t");
            } else {
                $reader->setDelimiter(',');
            }
        }

        $spreadsheet = $reader->load($path);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        if (empty($rows)) {
            return ['items' => [], 'summary' => ['total' => 0, 'cocok' => 0, 'tidak_ditemukan' => 0]];
        }

        $namaAliases = ['nama_mk', 'nama mk', 'nama mata kuliah', 'mata kuliah', 'matakuliah', 'nama'];
        $kelasAliases = ['kelas', 'class', 'rombel', 'kls'];
        $ketuaAliases = ['dosen_ketua', 'dosen ketua', 'ketua', 'koordinator', 'pjmk'];

        $headerRowIndex = null;
        $colMap = ['nama_mk' => null, 'kelas' => null, 'dosen_ketua' => null, 'anggota' => []];

        $scanLimit = min(20, count($rows));
        for ($i = 0; $i < $scanLimit; $i++) {
            $row = $rows[$i] ?? [];
            $found = ['nama_mk' => null, 'kelas' => null, 'dosen_ketua' => null, 'anggota' => []];
            foreach ($row as $colIdx => $cell) {
                $norm = strtolower(trim(preg_replace('/[_\s]+/', ' ', (string) $cell)));
                if ($found['nama_mk'] === null && in_array($norm, $namaAliases, true)) {
                    $found['nama_mk'] = $colIdx;
                } elseif ($found['kelas'] === null && in_array($norm, $kelasAliases, true)) {
                    $found['kelas'] = $colIdx;
                } elseif ($found['dosen_ketua'] === null && in_array($norm, $ketuaAliases, true)) {
                    $found['dosen_ketua'] = $colIdx;
                } elseif (preg_match('/^(dosen\s*)?anggota(\s*[1-3])?$/i', $norm)) {
                    $found['anggota'][] = $colIdx;
                }
            }

            if ($found['nama_mk'] !== null && $found['kelas'] !== null) {
                $headerRowIndex = $i;
                $colMap = $found;
                break;
            }
        }

        if ($headerRowIndex === null) {
            $headerRowIndex = -1;
            $colMap = ['nama_mk' => 0, 'kelas' => 1, 'dosen_ketua' => 2, 'anggota' => [3, 4, 5]];
        }

        $items = [];
        $cocok = 0;
        $tidakDitemukan = 0;

        for ($r = $headerRowIndex + 1; $r < count($rows); $r++) {
            $row = $rows[$r] ?? [];
            $namaMk = trim((string) ($row[$colMap['nama_mk']] ?? ''));
            $kelas = strtoupper(trim((string) ($row[$colMap['kelas']] ?? '')));
            if ($namaMk === '' && $kelas === '') {
                continue;
            }

            $detail = $this->findDetailByNamaAndKelas($prodiNames, $namaMk, $kelas);
            $status = $detail ? 'cocok' : 'tidak_ditemukan';
            if ($detail) {
                $cocok++;
            } else {
                $tidakDitemukan++;
            }

            $ketuaRaw = $colMap['dosen_ketua'] !== null ? trim((string) ($row[$colMap['dosen_ketua']] ?? '')) : '';
            $ketuaModel = $ketuaRaw !== '' ? Dosen::findByCodeOrName($ketuaRaw) : null;

            $catatan = [];
            if (! $detail) {
                $catatan[] = 'MK & Kelas tidak ditemukan di tabel.';
            }
            if ($ketuaRaw !== '' && ! $ketuaModel) {
                $catatan[] = "Ketua '{$ketuaRaw}' tidak ada di Data Dosen.";
            }

            $anggotaData = [];
            for ($a = 0; $a < 3; $a++) {
                $aCol = $colMap['anggota'][$a] ?? null;
                $aRaw = $aCol !== null ? trim((string) ($row[$aCol] ?? '')) : '';
                $aModel = $aRaw !== '' ? Dosen::findByCodeOrName($aRaw) : null;
                if ($aRaw !== '' && ! $aModel) {
                    $catatan[] = 'Anggota '.($a + 1)." '{$aRaw}' tidak ada di Data Dosen.";
                }
                $anggotaData[$a + 1] = [
                    'raw' => $aRaw,
                    'id' => $aModel?->id,
                    'nama' => $aModel?->nama,
                ];
            }

            $items[] = [
                'nama_mk' => $namaMk,
                'kelas' => $kelas ?: 'A',
                'matched_detail_id' => $detail?->id,
                'matched_kode_mk' => $detail ? preg_replace('/-[A-Z]$/', '', (string) $detail->kode_mk) : null,
                'status' => $status,
                'dosen_ketua_raw' => $ketuaRaw,
                'dosen_ketua_id' => $ketuaModel?->id,
                'dosen_ketua_nama' => $ketuaModel?->nama,
                'dosen_anggota_1_raw' => $anggotaData[1]['raw'],
                'dosen_anggota_1_id' => $anggotaData[1]['id'],
                'dosen_anggota_1_nama' => $anggotaData[1]['nama'],
                'dosen_anggota_2_raw' => $anggotaData[2]['raw'],
                'dosen_anggota_2_id' => $anggotaData[2]['id'],
                'dosen_anggota_2_nama' => $anggotaData[2]['nama'],
                'dosen_anggota_3_raw' => $anggotaData[3]['raw'],
                'dosen_anggota_3_id' => $anggotaData[3]['id'],
                'dosen_anggota_3_nama' => $anggotaData[3]['nama'],
                'catatan' => $catatan,
            ];
        }

        return [
            'items' => $items,
            'summary' => [
                'total' => count($items),
                'cocok' => $cocok,
                'tidak_ditemukan' => $tidakDitemukan,
            ],
        ];
    }

    // =========================================================================
    // 2. PENJADWALAN KULIAH PRODI (Setara Penjadwalan Fakultas, Khusus Data Prodi)
    // =========================================================================

    /**
     * Sinkronkan dan ambil daftar Ruangan Kelas & Laboratorium yang dialokasikan
     * secara eksklusif ke Prodi ini di halaman Ruangan & Laboratorium.
     *
     * @return array{
     *   classrooms: \Illuminate\Support\Collection<int, Ruangan>,
     *   labs: \Illuminate\Support\Collection<int, Ruangan>,
     *   all: \Illuminate\Support\Collection<int, Ruangan>,
     *   strict: bool,
     *   allocated_room_count: int,
     *   allocated_lab_count: int
     * }
     */
    private function resolveAllocatedResourcesForProdi(Prodi $prodi): array
    {
        $facultyId = (int) ($prodi->fakultas_id ?? $prodi->jurusan?->fakultas_id ?? 1);
        $prodiNames = $this->getProdiNames($prodi);

        $roomAllocs = StudyProgramRoom::with('room')
            ->where('study_program_id', $prodi->id)
            ->get()
            ->filter(fn ($a) => $a->room && $a->room->is_active)
            ->values();

        $labAllocs = StudyProgramLaboratory::with('laboratory')
            ->where('study_program_id', $prodi->id)
            ->get()
            ->filter(fn ($a) => $a->laboratory && $a->laboratory->status === 'ACTIVE')
            ->values();

        $allocatedRoomIds = $roomAllocs->pluck('room_id')->unique()->values()->all();
        $classrooms = ! empty($allocatedRoomIds)
            ? Ruangan::whereIn('id', $allocatedRoomIds)->where('is_active', true)->orderBy('nama')->get()
            : collect();

        $labs = collect();
        foreach ($labAllocs as $alloc) {
            $labs->push(Ruangan::syncFromLaboratory($alloc->laboratory, $prodi->nama));
        }

        // Lab Fakultas (scope = FAKULTAS) dapat digunakan oleh seluruh Prodi di Fakultas tersebut
        $fakultasScopedLabs = Laboratory::where('faculty_id', $facultyId)
            ->where('status', 'ACTIVE')
            ->where('scope', Laboratory::SCOPE_FAKULTAS)
            ->get();
        foreach ($fakultasScopedLabs as $fLab) {
            $labs->push(Ruangan::syncFromLaboratory($fLab, null));
        }

        $labs = $labs->unique('id')->sortBy('nama')->values();

        $facultyUsesResourceTables = Room::where('faculty_id', $facultyId)
            ->where('is_active', true)
            ->whereNotIn('tipe', ['Lab', 'Aula'])
            ->exists()
            || Laboratory::where('faculty_id', $facultyId)->where('status', 'ACTIVE')->exists();

        $strict = $facultyUsesResourceTables || $classrooms->isNotEmpty() || $labs->isNotEmpty();

        if (! $strict) {
            // Fallback hanya untuk lingkungan lama/test yang belum memakai tabel `rooms`/`laboratories`
            $fallbackRooms = Ruangan::where('is_active', true)
                ->whereIn('prodi', $prodiNames)
                ->orderBy('nama')
                ->get();

            return [
                'classrooms' => $fallbackRooms->where('tipe', '!=', 'Lab')->values(),
                'labs' => $fallbackRooms->where('tipe', 'Lab')->values(),
                'all' => $fallbackRooms,
                'strict' => false,
                'allocated_room_count' => $fallbackRooms->where('tipe', '!=', 'Lab')->count(),
                'allocated_lab_count' => $fallbackRooms->where('tipe', 'Lab')->count(),
            ];
        }

        return [
            'classrooms' => $classrooms,
            'labs' => $labs,
            'all' => $classrooms->concat($labs)->values(),
            'strict' => true,
            'allocated_room_count' => $classrooms->count(),
            'allocated_lab_count' => $labs->count(),
        ];
    }

    public function penjadwalanIndex(Request $request): View
    {
        $isAdminAllProdiMode = $this->isAdminAllProdiMode();
        $prodisWithoutAllocation = [];
        $roomsByProdiId = [];
        $prodiLookupByName = [];

        if ($isAdminAllProdiMode) {
            $allProdis = $this->getAllActiveProdis();
            if ($allProdis->isEmpty()) {
                abort(404, 'Belum ada Program Studi aktif di sistem.');
            }
            $prodi = $allProdis->first();

            $allProdiNames = [];
            $uniqueClassrooms = collect();
            $uniqueLabs = collect();

            foreach ($allProdis as $p) {
                foreach ($this->getProdiNames($p) as $alias) {
                    $allProdiNames[] = $alias;
                    $prodiLookupByName[strtolower($alias)] = $p;
                }

                $alloc = $this->resolveAllocatedResourcesForProdi($p);
                $uniqueClassrooms = $uniqueClassrooms->concat($alloc['classrooms']);
                $uniqueLabs = $uniqueLabs->concat($alloc['labs']);
                $roomsByProdiId[(int) $p->id] = $alloc['strict']
                    ? $alloc['all']->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
                    : null;

                if ($alloc['strict'] && $alloc['all']->isEmpty()) {
                    $prodisWithoutAllocation[] = $p->nama;
                }
            }

            $allProdiNames = array_values(array_unique($allProdiNames));
            $uniqueClassrooms = $uniqueClassrooms->unique('id')->sortBy('nama')->values();
            $uniqueLabs = $uniqueLabs->unique('id')->sortBy('nama')->values();
            $allRooms = $uniqueClassrooms->concat($uniqueLabs)->unique('id')->sortBy('nama')->values();
            $allocatedRoomCount = $uniqueClassrooms->count();
            $allocatedLabCount = $uniqueLabs->count();
            $roomsReadyCount = $allRooms->count();
            $needsAllocationWarning = ! empty($prodisWithoutAllocation);

            $filterProdiId = $request->filled('filter_prodi_id') ? (int) $request->input('filter_prodi_id') : null;
            $selectedFilterProdi = $filterProdiId ? $allProdis->firstWhere('id', $filterProdiId) : null;
            $prodiNames = $selectedFilterProdi ? $this->getProdiNames($selectedFilterProdi) : $allProdiNames;
            $manualCourseProdiNames = $allProdiNames;
        } else {
            $prodi = $this->resolveProdi();
            $allProdis = collect([$prodi]);
            $prodiNames = $this->getProdiNames($prodi);
            foreach ($prodiNames as $alias) {
                $prodiLookupByName[strtolower($alias)] = $prodi;
            }
            $manualCourseProdiNames = $prodiNames;

            $allocated = $this->resolveAllocatedResourcesForProdi($prodi);
            $allRooms = $allocated['all'];
            $allocatedRoomCount = $allocated['allocated_room_count'];
            $allocatedLabCount = $allocated['allocated_lab_count'];
            $roomsReadyCount = $allRooms->count();
            $needsAllocationWarning = $allocated['strict'] && $roomsReadyCount === 0;
            $selectedFilterProdi = null;
        }

        // Cek kelas mana saja per MK Prodi yang sudah terjadwal agar MK kelas paralel tetap bisa dipilih selama masih ada kelas belum terjadwal
        $scheduledClassesByMk = [];
        $activeProdiJadwals = Jadwal::where('is_active', true)
            ->whereHas('rombel.mataKuliah', fn ($q) => $q->whereIn('prodi', $manualCourseProdiNames))
            ->with('rombel:id,mata_kuliah_detail_id,kelas')
            ->get();

        foreach ($activeProdiJadwals as $aj) {
            $mkId = $aj->rombel?->mata_kuliah_detail_id;
            if (! $mkId) {
                continue;
            }
            $cls = strtoupper(trim((string) ($aj->rombel?->kelas ?: 'A')));
            $scheduledClassesByMk[$mkId][$cls] = true;
        }

        $availableCourses = MataKuliahDetail::with(['dosenKetua', 'dosenAnggota', 'dosenAnggota2', 'dosenAnggota3'])
            ->whereIn('prodi', $manualCourseProdiNames)
            ->where('is_active', true)
            ->orderBy('prodi')
            ->orderBy('semester')
            ->orderBy('kode_mk')
            ->get()
            ->filter(function (MataKuliahDetail $mk) use ($scheduledClassesByMk) {
                $scheduledMap = $scheduledClassesByMk[$mk->id] ?? [];
                if (empty($scheduledMap)) {
                    return true;
                }
                $expectedClasses = collect(preg_split('/[\s,;]+/', strtoupper(trim((string) ($mk->kelas ?: 'A')))))
                    ->filter()
                    ->unique()
                    ->values();
                if ($expectedClasses->isEmpty()) {
                    $expectedClasses = collect(['A']);
                }

                return $expectedClasses->contains(fn ($cls) => ! isset($scheduledMap[$cls]));
            })
            ->map(function (MataKuliahDetail $mk) use ($prodiLookupByName) {
                $owner = $prodiLookupByName[strtolower(trim((string) $mk->prodi))] ?? null;
                $mk->setAttribute('resolved_prodi_id', $owner?->id);
                $mk->setAttribute('resolved_prodi_nama', $owner?->nama ?? $mk->prodi);

                return $mk;
            })
            ->values();

        // Ambil jadwal aktif milik scope Prodi (seluruh Prodi jika Admin, atau 1 Prodi jika role Prodi)
        $jadwalQuery = Jadwal::with(['rombel.mataKuliah', 'ruangan', 'dosen', 'dosenAnggota1', 'dosenAnggota2', 'dosenAnggota3'])
            ->where('is_active', true)
            ->whereHas('rombel.mataKuliah', fn ($q) => $q->whereIn('prodi', $prodiNames));

        $availableKelas = Jadwal::extractAvailableKelas((clone $jadwalQuery)->get());

        if ($request->filled('hari')) {
            $jadwalQuery->where('hari', $request->hari);
        }

        if ($request->filled('ruangan_id')) {
            $jadwalQuery->where('ruangan_id', $request->ruangan_id);
        }

        if ($request->filled('tipe_jadwal')) {
            if ($request->tipe_jadwal === 'manual') {
                $jadwalQuery->where('is_manual', true);
            } elseif ($request->tipe_jadwal === 'otomatis') {
                $jadwalQuery->where('is_manual', false);
            }
        }

        if ($request->filled('tipe_mk') && in_array($request->tipe_mk, ['Wajib', 'Pilihan'], true)) {
            $jadwalQuery->whereHas('rombel.mataKuliah', fn ($q) => $q->where('tipe', $request->tipe_mk));
        }

        if ($request->filled('q')) {
            $jadwalQuery->filterByKeyword($request->input('q'));
        }

        $jadwals = $jadwalQuery->orderByRaw("CASE 
            WHEN hari = 'Senin' THEN 1
            WHEN hari = 'Selasa' THEN 2
            WHEN hari = 'Rabu' THEN 3
            WHEN hari = 'Kamis' THEN 4
            WHEN hari = 'Jumat' THEN 5
            WHEN hari = 'Sabtu' THEN 6
            ELSE 7 END")
            ->orderBy('jam_mulai')
            ->get();

        $jadwals = Jadwal::filterCollectionByKelas($jadwals, $request->input('kelas'));

        // Statistik KPI
        $totalJadwal = $jadwals->count();
        $totalSks = $jadwals->sum(fn ($j) => $j->rombel->mataKuliah->sks ?? 0);
        $totalWajib = $jadwals->filter(fn ($j) => ($j->rombel->mataKuliah->tipe ?? 'Wajib') === 'Wajib')->count();
        $totalPilihan = $jadwals->filter(fn ($j) => ($j->rombel->mataKuliah->tipe ?? '') === 'Pilihan')->count();
        $totalManual = $jadwals->filter(fn ($j) => (bool) $j->is_manual)->count();
        $totalOtomatis = $jadwals->filter(fn ($j) => ! $j->is_manual)->count();

        $wajibCount = MataKuliahDetail::whereIn('prodi', $prodiNames)->where('is_active', true)->where('tipe', 'Wajib')->count();
        $pilihanCount = MataKuliahDetail::whereIn('prodi', $prodiNames)->where('is_active', true)->where('tipe', 'Pilihan')->count();

        $defaultTahun = date('Y').'/'.(date('Y') + 1);
        $defaultMeta = [
            'tahun_ajaran' => $defaultTahun,
            'semester_mode' => 'ganjil',
            'periode_label' => 'Ganjil',
            'judul' => "{$defaultTahun} Ganjil",
        ];
        $jadwalMeta = $isAdminAllProdiMode
            ? cache()->get('prodi_jadwal_meta_all', cache()->get("prodi_jadwal_meta_{$prodi->id}", $defaultMeta))
            : cache()->get("prodi_jadwal_meta_{$prodi->id}", $defaultMeta);

        $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        if ($jadwals->contains(fn ($j) => $j->hari === 'Sabtu')) {
            $hariList[] = 'Sabtu';
        }
        if ($request->filled('hari') && in_array($request->hari, $hariList, true)) {
            $hariList = [$request->hari];
        }

        $jadwalsPerSemester = $jadwals
            ->groupBy(fn ($j) => (int) ($j->rombel->mataKuliah->semester ?? 1))
            ->sortKeys();

        $generateReport = $isAdminAllProdiMode
            ? ($selectedFilterProdi
                ? cache()->get("prodi_jadwal_report_{$selectedFilterProdi->id}")
                : cache()->get('prodi_jadwal_report_all'))
            : cache()->get("prodi_jadwal_report_{$prodi->id}");

        // Daftar seluruh slot jadwal aktif untuk memfilter slot waktu yang sudah terpakai per hari & ruangan di input/edit manual
        $occupiedScheduleSlots = Jadwal::with('rombel.mataKuliah')
            ->where('is_active', true)
            ->get()
            ->map(fn (Jadwal $j) => [
                'id' => (int) $j->id,
                'hari' => (string) $j->hari,
                'ruangan_id' => $j->ruangan_id ? (int) $j->ruangan_id : null,
                'jam_mulai' => substr((string) $j->jam_mulai, 0, 5),
                'jam_selesai' => substr((string) $j->jam_selesai, 0, 5),
                'nama_mk' => $j->rombel?->mataKuliah?->nama_mk ?? 'MK',
            ])
            ->values()
            ->all();

        return view('prodi.penjadwalan', compact(
            'prodi',
            'isAdminAllProdiMode',
            'allProdis',
            'selectedFilterProdi',
            'prodiLookupByName',
            'prodisWithoutAllocation',
            'roomsByProdiId',
            'allRooms',
            'roomsReadyCount',
            'allocatedRoomCount',
            'allocatedLabCount',
            'needsAllocationWarning',
            'availableCourses',
            'availableKelas',
            'occupiedScheduleSlots',
            'jadwals',
            'jadwalsPerSemester',
            'hariList',
            'jadwalMeta',
            'generateReport',
            'totalJadwal',
            'totalSks',
            'totalWajib',
            'totalPilihan',
            'totalManual',
            'totalOtomatis',
            'wajibCount',
            'pilihanCount'
        ));
    }

    public function generateJadwal(Request $request, SchedulerService $scheduler): RedirectResponse
    {
        $request->validate([
            'tahun_ajaran' => 'required|string|max:30',
            'semester_mode' => 'required|in:ganjil,genap',
            'target_prodi_id' => 'nullable|string|max:20',
            'hari' => 'nullable|array',
            'hari.*' => 'string|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'nullable|array',
            'jam_mulai.*' => 'string',
        ], [
            'tahun_ajaran.required' => 'Tahun pelajaran wajib diisi sebelum generate jadwal!',
            'semester_mode.in' => 'Periode semester hanya dapat memilih Ganjil (1, 3, 5, 7) atau Genap (2, 4, 6, 8).',
        ]);

        $mode = $request->semester_mode;
        $semesters = $mode === 'ganjil' ? [1, 3, 5, 7] : [2, 4, 6, 8];
        $periodeLabel = $mode === 'ganjil' ? 'Ganjil' : 'Genap';
        $tahunAjaran = trim((string) $request->input('tahun_ajaran'));
        $judulPeriode = "{$tahunAjaran} {$periodeLabel}";

        $metaPayload = [
            'tahun_ajaran' => $tahunAjaran,
            'semester_mode' => $mode,
            'periode_label' => $periodeLabel,
            'judul' => $judulPeriode,
        ];

        // Mode Admin: langsung generate seluruh Program Studi aktif sekaligus (atau 1 Prodi jika dipilih pada dropdown form)
        if ($this->isAdminAllProdiMode()) {
            $allProdis = $this->getAllActiveProdis();
            if ($allProdis->isEmpty()) {
                return redirect()->route('prodi.penjadwalan')
                    ->with('flash_error', 'Belum ada Program Studi aktif di sistem.');
            }

            $targetParam = trim((string) $request->input('target_prodi_id', 'all')) ?: 'all';
            if ($targetParam !== 'all') {
                $selectedProdi = $allProdis->firstWhere('id', (int) $targetParam);
                if (! $selectedProdi) {
                    return redirect()->route('prodi.penjadwalan')
                        ->with('flash_error', 'Program Studi target tidak ditemukan.');
                }
                $targetProdis = collect([$selectedProdi]);
            } else {
                $targetProdis = $allProdis;
            }

            $grandTotalTerjadwal = 0;
            $grandKegagalan = [];
            $grandDilewati = [];
            $grandLogs = [];
            $grandPeringatan = [];
            $processedProdis = [];
            $skippedNoResource = [];

            foreach ($targetProdis as $targetProdi) {
                $allocated = $this->resolveAllocatedResourcesForProdi($targetProdi);
                if ($allocated['strict'] && $allocated['all']->isEmpty()) {
                    $skippedNoResource[] = $targetProdi->nama;

                    continue;
                }

                cache()->forever("prodi_jadwal_meta_{$targetProdi->id}", $metaPayload);

                $options = [
                    'hari' => $request->hari ?: ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
                    'jam_mulai' => $request->jam_mulai ?: ['07:30', '10:00', '13:00', '14:50', '15:30'],
                    'prodi_id' => $targetProdi->id,
                ];

                if ($allocated['strict']) {
                    $options['strict_prodi_allocation'] = true;
                    $options['allowed_classroom_ids'] = $allocated['classrooms']->pluck('id')->all();
                    $options['allowed_lab_ids'] = $allocated['labs']->pluck('id')->all();
                }

                $prodiTerjadwal = 0;
                $prodiKegagalan = [];
                $prodiLogs = [];
                $prodiPeringatan = [];

                foreach ($semesters as $sem) {
                    $hasil = $scheduler->generate($sem, $targetProdi->nama, $options);
                    $prodiTerjadwal += $hasil['jumlah_jadwal'] ?? ($hasil['terjadwal'] ?? 0);
                    foreach ($hasil['kegagalan'] ?? [] as $gagal) {
                        $gagal['prodi'] = $gagal['prodi'] ?? $targetProdi->nama;
                        $prodiKegagalan[] = $gagal;
                    }
                    foreach ($hasil['log'] ?? [] as $logLine) {
                        $prodiLogs[] = "[{$targetProdi->nama} | Smt {$sem}] {$logLine}";
                    }
                    if (! empty($hasil['catatan'])) {
                        $prodiLogs[] = "[{$targetProdi->nama} | Smt {$sem}] INFO   {$hasil['catatan']}";
                    }
                    foreach ($hasil['peringatan'] ?? [] as $warnLine) {
                        $prodiPeringatan[] = "[{$targetProdi->nama} | Smt {$sem}] {$warnLine}";
                    }
                }

                if (count($semesters) > 1) {
                    $scheduler->optimasiKedekatanDosenKetuaLintasSemester($semesters, $targetProdi->nama, $options);
                }

                $prodiNames = $this->getProdiNames($targetProdi);
                $prodiDilewati = [];
                $mkInSemesters = MataKuliahDetail::whereIn('prodi', $prodiNames)
                    ->where('is_active', true)
                    ->whereIn('semester', $semesters)
                    ->orderBy('semester')
                    ->orderBy('kode_mk')
                    ->get();

                foreach ($mkInSemesters as $mkRow) {
                    if (! $mkRow->status_tawar) {
                        $prodiDilewati[] = [
                            'kode_mk' => $mkRow->kode_mk,
                            'nama_mk' => $mkRow->nama_mk,
                            'prodi' => $targetProdi->nama,
                            'kelas' => $mkRow->kelas_label,
                            'semester' => $mkRow->semester,
                            'alasan' => 'Status Tawar tidak aktif (belum ditawarkan)',
                        ];
                    } elseif ($mkRow->isDikecualikanGenerate()) {
                        $prodiDilewati[] = [
                            'kode_mk' => $mkRow->kode_mk,
                            'nama_mk' => $mkRow->nama_mk,
                            'prodi' => $targetProdi->nama,
                            'kelas' => $mkRow->kelas_label,
                            'semester' => $mkRow->semester,
                            'alasan' => $mkRow->isUlang() ? 'Kelas Ulang (dikecualikan otomatis)' : 'MK Khusus (Skripsi / KP / KKN / PPS)',
                        ];
                    }
                }

                $prodiReportPayload = $this->buildGenerateReportPayload(
                    $judulPeriode,
                    $semesters,
                    $prodiTerjadwal,
                    $prodiKegagalan,
                    $prodiDilewati,
                    $prodiLogs,
                    $prodiPeringatan,
                    ['prodis_generated' => [$targetProdi->nama]]
                );
                cache()->forever("prodi_jadwal_report_{$targetProdi->id}", $prodiReportPayload);

                $grandTotalTerjadwal += $prodiTerjadwal;
                $grandKegagalan = array_merge($grandKegagalan, $prodiKegagalan);
                $grandDilewati = array_merge($grandDilewati, $prodiDilewati);
                $grandLogs = array_merge($grandLogs, $prodiLogs);
                $grandPeringatan = array_merge($grandPeringatan, $prodiPeringatan);
                $processedProdis[] = $targetProdi->nama;
            }

            if (empty($processedProdis) && ! empty($skippedNoResource)) {
                return redirect()->route('prodi.penjadwalan')
                    ->with('flash_error', 'Belum ada Ruangan atau Laboratorium yang dialokasikan untuk Prodi: '.implode(', ', $skippedNoResource).'. Silakan alokasikan ruangan/laboratorium terlebih dahulu!');
            }

            cache()->forever('prodi_jadwal_meta_all', $metaPayload);
            cache()->forever('prodi_jadwal_report_all', $this->buildGenerateReportPayload(
                $judulPeriode,
                $semesters,
                $grandTotalTerjadwal,
                $grandKegagalan,
                $grandDilewati,
                $grandLogs,
                $grandPeringatan,
                ['prodis_generated' => $processedProdis]
            ));

            $scopeLabel = $targetParam === 'all'
                ? 'Seluruh Program Studi ('.count($processedProdis).' Prodi: '.implode(', ', $processedProdis).')'
                : $processedProdis[0];

            $flashMessage = "Penjadwalan {$scopeLabel} ({$judulPeriode}) berhasil di-generate! {$grandTotalTerjadwal} kelas aktif terjadwal (jadwal manual tetap dipertahankan).";
            if (! empty($skippedNoResource)) {
                $flashMessage .= ' Dilewati (belum ada alokasi ruangan/lab): '.implode(', ', $skippedNoResource).'.';
            }
            if (! empty($grandKegagalan)) {
                $flashMessage .= ' Terdapat '.count($grandKegagalan).' MK belum ter-generate — lihat detail alasannya di tab Log.';
            }

            return redirect()->route('prodi.penjadwalan')->with('flash_success', $flashMessage);
        }

        // Mode Role Prodi: hanya generate MK milik Prodi sendiri
        $prodi = $this->resolveProdi();

        $allocated = $this->resolveAllocatedResourcesForProdi($prodi);
        if ($allocated['strict'] && $allocated['all']->isEmpty()) {
            return redirect()->route('prodi.penjadwalan')
                ->with('flash_error', "Belum ada Ruangan atau Laboratorium yang dialokasikan untuk {$prodi->nama}. Silakan ambil ruangan/laboratorium di menu Ruangan & Laboratorium terlebih dahulu!");
        }

        cache()->forever("prodi_jadwal_meta_{$prodi->id}", $metaPayload);

        $options = [
            'hari' => $request->hari ?: ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
            'jam_mulai' => $request->jam_mulai ?: ['07:30', '10:00', '13:00', '14:50', '15:30'],
            'prodi_id' => $prodi->id,
        ];

        if ($allocated['strict']) {
            $options['strict_prodi_allocation'] = true;
            $options['allowed_classroom_ids'] = $allocated['classrooms']->pluck('id')->all();
            $options['allowed_lab_ids'] = $allocated['labs']->pluck('id')->all();
        }

        $totalTerjadwal = 0;
        $messages = [];
        $allKegagalan = [];
        $allLogs = [];
        $allPeringatan = [];

        foreach ($semesters as $sem) {
            $hasil = $scheduler->generate($sem, $prodi->nama, $options);
            $totalTerjadwal += $hasil['jumlah_jadwal'] ?? ($hasil['terjadwal'] ?? 0);
            if (! empty($hasil['catatan'])) {
                $messages[] = "Semester {$sem}: {$hasil['catatan']}";
                $allLogs[] = "[Smt {$sem}] INFO   {$hasil['catatan']}";
            }
            foreach ($hasil['kegagalan'] ?? [] as $gagal) {
                $allKegagalan[] = $gagal;
            }
            foreach ($hasil['log'] ?? [] as $logLine) {
                $allLogs[] = "[Smt {$sem}] {$logLine}";
            }
            foreach ($hasil['peringatan'] ?? [] as $warnLine) {
                $allPeringatan[] = "[Smt {$sem}] {$warnLine}";
            }
        }

        // Optimasi lintas semester: rapatkan jadwal pada hari yang sama untuk Dosen Ketua yang sama
        if (count($semesters) > 1) {
            $scheduler->optimasiKedekatanDosenKetuaLintasSemester($semesters, $prodi->nama, $options);
        }

        // Kumpulkan MK di semester terpilih yang dilewati otomatis (belum ditawarkan / Skripsi / KP / KKN / PPS / Ulang)
        $prodiNames = $this->getProdiNames($prodi);
        $allDilewati = [];
        $mkInSemesters = MataKuliahDetail::whereIn('prodi', $prodiNames)
            ->where('is_active', true)
            ->whereIn('semester', $semesters)
            ->orderBy('semester')
            ->orderBy('kode_mk')
            ->get();

        foreach ($mkInSemesters as $mkRow) {
            if (! $mkRow->status_tawar) {
                $allDilewati[] = [
                    'kode_mk' => $mkRow->kode_mk,
                    'nama_mk' => $mkRow->nama_mk,
                    'kelas' => $mkRow->kelas_label,
                    'semester' => $mkRow->semester,
                    'alasan' => 'Status Tawar tidak aktif (belum ditawarkan)',
                ];
            } elseif ($mkRow->isDikecualikanGenerate()) {
                $allDilewati[] = [
                    'kode_mk' => $mkRow->kode_mk,
                    'nama_mk' => $mkRow->nama_mk,
                    'kelas' => $mkRow->kelas_label,
                    'semester' => $mkRow->semester,
                    'alasan' => $mkRow->isUlang() ? 'Kelas Ulang (dikecualikan otomatis)' : 'MK Khusus (Skripsi / KP / KKN / PPS)',
                ];
            }
        }

        $reportPayload = $this->buildGenerateReportPayload(
            $judulPeriode,
            $semesters,
            $totalTerjadwal,
            $allKegagalan,
            $allDilewati,
            $allLogs,
            $allPeringatan,
            ['prodis_generated' => [$prodi->nama]]
        );
        cache()->forever("prodi_jadwal_report_{$prodi->id}", $reportPayload);
        cache()->forever('prodi_jadwal_report_all', $reportPayload);

        $flashMessage = "Penjadwalan {$prodi->nama} ({$judulPeriode}) berhasil di-generate! {$totalTerjadwal} kelas aktif terjadwal (jadwal manual tetap dipertahankan).";
        if (! empty($allKegagalan)) {
            $flashMessage .= ' Terdapat '.count($allKegagalan).' MK belum ter-generate — lihat detail alasannya di tab Log.';
        } elseif (! empty($messages)) {
            $flashMessage .= ' Catatan: '.implode('; ', array_slice($messages, 0, 3));
        }

        return redirect()->route('prodi.penjadwalan')->with('flash_success', $flashMessage);
    }

    public function storeManualJadwal(Request $request): RedirectResponse
    {
        $isAdminAllProdi = $this->isAdminAllProdiMode();

        $validated = $request->validate([
            'mata_kuliah_detail_id' => 'required|exists:mata_kuliah,id',
            'kelas' => 'nullable|string|max:10',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'ruangan_id' => 'nullable|exists:ruangan,id',
            'kapasitas' => 'nullable|integer|min:1|max:300',
        ], [
            'mata_kuliah_detail_id.required' => 'Pilih mata kuliah terlebih dahulu.',
            'hari.required' => 'Pilih hari perkuliahan.',
            'jam_mulai.required' => 'Jam mulai perkuliahan wajib diisi.',
            'jam_selesai.required' => 'Jam selesai perkuliahan wajib diisi.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
        ]);

        $mk = MataKuliahDetail::findOrFail($validated['mata_kuliah_detail_id']);
        if ($isAdminAllProdi) {
            $prodi = $this->resolveProdiForCourse($mk, $this->getAllActiveProdis());
            if (! $prodi) {
                abort(403, 'Mata kuliah tersebut bukan merupakan MK Program Studi aktif.');
            }
        } else {
            $prodi = $this->resolveProdi();
            $this->assertCourseBelongsToProdi($mk, $prodi);
        }

        $dosenKetuaId = $mk->dosen_ketua_id;
        $dosenAnggota1Id = $mk->dosen_anggota_id;
        $dosenAnggota2Id = $mk->dosen_anggota_2_id;
        $dosenAnggota3Id = $mk->dosen_anggota_3_id;

        // Proteksi Sholat Jumat (11:50 - 12:50)
        $mulaiMenit = $this->timeToMinutes($validated['jam_mulai']);
        $selesaiMenit = $this->timeToMinutes($validated['jam_selesai']);
        if ($validated['hari'] === 'Jumat' && $mulaiMenit < 770 && $selesaiMenit > 710) {
            return back()->withInput()->with('flash_error', 'Jadwal hari Jumat tidak boleh bertabrakan dengan waktu Sholat Jumat (11:50 - 12:50).');
        }

        if (! empty($validated['ruangan_id'])) {
            $allocated = $this->resolveAllocatedResourcesForProdi($prodi);
            if ($allocated['strict'] && ! $allocated['all']->pluck('id')->contains((int) $validated['ruangan_id'])) {
                return back()->withInput()->with('flash_error', "Ruangan/Laboratorium tersebut belum dialokasikan untuk {$prodi->nama}. Pilih ruangan milik Prodi Anda.");
            }
        }

        // Cek bentrok Ruangan lintas seluruh jadwal aktif (termasuk MKWU/MKWF & prodi lain)
        if (! empty($validated['ruangan_id'])) {
            $conflict = Jadwal::with('rombel.mataKuliah')
                ->where('ruangan_id', $validated['ruangan_id'])
                ->where('hari', $validated['hari'])
                ->where('is_active', true)
                ->where(function ($q) use ($validated) {
                    $q->where('jam_mulai', '<', $validated['jam_selesai'])
                        ->where('jam_selesai', '>', $validated['jam_mulai']);
                })
                ->first();

            if ($conflict) {
                $namaMk = $conflict->rombel?->mataKuliah?->nama_mk ?? 'mata kuliah lain';

                return back()->withInput()->with('flash_error', "Bentrok Ruangan: Ruangan sudah terpakai oleh {$namaMk} pada {$validated['hari']} ({$conflict->jam_mulai} - {$conflict->jam_selesai}).");
            }
        }

        // Cek bentrok Dosen lintas seluruh tim dosen & seluruh jadwal aktif
        $allDosenToCheck = array_unique(array_filter([
            $dosenKetuaId,
            $dosenAnggota1Id,
            $dosenAnggota2Id,
            $dosenAnggota3Id,
        ]));

        foreach ($allDosenToCheck as $dId) {
            $dosenConflict = Jadwal::with('rombel.mataKuliah')
                ->where(function ($q) use ($dId) {
                    $q->where('dosen_id', $dId)
                        ->orWhere('dosen_anggota_1_id', $dId)
                        ->orWhere('dosen_anggota_2_id', $dId)
                        ->orWhere('dosen_anggota_3_id', $dId);
                })
                ->where('hari', $validated['hari'])
                ->where('is_active', true)
                ->where(function ($q) use ($validated) {
                    $q->where('jam_mulai', '<', $validated['jam_selesai'])
                        ->where('jam_selesai', '>', $validated['jam_mulai']);
                })
                ->first();

            if ($dosenConflict) {
                $dosenObj = Dosen::find($dId);
                $dosenNama = $dosenObj?->nama ?? 'Dosen';
                $namaMk = $dosenConflict->rombel?->mataKuliah?->nama_mk ?? 'mata kuliah lain';

                return back()->withInput()->with('flash_error', "Bentrok Dosen: {$dosenNama} sudah mengajar {$namaMk} pada {$validated['hari']} ({$dosenConflict->jam_mulai} - {$dosenConflict->jam_selesai}).");
            }
        }

        $defaultKelas = 'A';
        if (! empty($mk->kelas)) {
            $parts = array_values(array_filter(array_map('trim', explode(',', strtoupper($mk->kelas)))));
            if (! empty($parts)) {
                $scheduledKelas = Jadwal::whereHas('rombel', fn ($q) => $q->where('mata_kuliah_detail_id', $mk->id))
                    ->where('is_active', true)
                    ->with('rombel')
                    ->get()
                    ->map(fn ($j) => strtoupper((string) ($j->rombel?->kelas ?? '')))
                    ->filter()
                    ->toArray();

                $unscheduled = array_values(array_diff($parts, $scheduledKelas));
                $defaultKelas = $unscheduled[0] ?? $parts[0];
            }
        }
        $kelas = strtoupper(trim((string) ($validated['kelas'] ?? ''))) ?: $defaultKelas;

        $existingSameClass = Jadwal::whereHas('rombel', function ($q) use ($mk, $kelas) {
            $q->where('mata_kuliah_detail_id', $mk->id)
                ->where(function ($sub) use ($kelas) {
                    $sub->where('kelas', $kelas)
                        ->orWhere('kode_rombel', 'like', "%-{$kelas}");
                });
        })->where('is_active', true)->first();

        if ($existingSameClass) {
            return back()->withInput()->with('flash_error', "Kelas {$kelas} untuk mata kuliah {$mk->kode_mk} sudah memiliki jadwal terplot!");
        }

        $existingNomors = Rombel::where('mata_kuliah_detail_id', $mk->id)->pluck('nomor_rombel')->toArray();
        $nomorRombel = 1;
        while (in_array($nomorRombel, $existingNomors, true)) {
            $nomorRombel++;
        }

        $kodeRombel = $mk->kode_mk.'-'.$kelas;

        $rombel = Rombel::create([
            'mata_kuliah_detail_id' => $mk->id,
            'kode_rombel' => $kodeRombel,
            'nomor_rombel' => $nomorRombel,
            'kelas' => $kelas,
            'kapasitas' => $validated['kapasitas'] ?? $mk->kapasitas_per_kelas ?? 40,
            'ruangan_id' => $validated['ruangan_id'] ?? null,
            'hari' => $validated['hari'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'dosen_pengampu_id' => $dosenKetuaId,
            'dosen_anggota_1_id' => $dosenAnggota1Id,
            'dosen_anggota_2_id' => $dosenAnggota2Id,
            'dosen_anggota_3_id' => $dosenAnggota3Id,
            'peran_dosen' => 'Ketua',
            'is_active' => true,
            'is_manual' => true,
        ]);

        Jadwal::create([
            'rombel_id' => $rombel->id,
            'ruangan_id' => $validated['ruangan_id'] ?? null,
            'dosen_id' => $dosenKetuaId,
            'dosen_anggota_1_id' => $dosenAnggota1Id,
            'dosen_anggota_2_id' => $dosenAnggota2Id,
            'dosen_anggota_3_id' => $dosenAnggota3Id,
            'hari' => $validated['hari'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'is_active' => true,
            'is_manual' => true,
        ]);

        // Jika MK ini sebelumnya ada di daftar gagal generate, hapus dari laporan karena sudah dijadwalkan manual
        $this->removeMkFromCachedReport("prodi_jadwal_report_{$prodi->id}", (string) $mk->kode_mk);
        $this->removeMkFromCachedReport('prodi_jadwal_report_all', (string) $mk->kode_mk);

        return redirect()->route('prodi.penjadwalan')
            ->with('flash_success', "Jadwal manual {$mk->kode_mk} ({$mk->nama_mk} - Kelas {$kelas}) berhasil disimpan dan akan dipertahankan saat generate otomatis!");
    }

    public function updateJadwal(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $jadwal->load('rombel.mataKuliah');
        if ($this->isAdminAllProdiMode()) {
            $prodi = $this->resolveProdiForCourse($jadwal->rombel?->mataKuliah, $this->getAllActiveProdis());
            if (! $prodi) {
                abort(403, 'Jadwal ini bukan merupakan jadwal Program Studi aktif.');
            }
        } else {
            $prodi = $this->resolveProdi();
            $this->assertJadwalBelongsToProdi($jadwal, $prodi);
        }

        $validated = $request->validate([
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'ruangan_id' => 'nullable|exists:ruangan,id',
        ], [
            'hari.required' => 'Pilih hari perkuliahan.',
            'jam_mulai.required' => 'Jam mulai perkuliahan wajib diisi.',
            'jam_selesai.required' => 'Jam selesai perkuliahan wajib diisi.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
        ]);

        $mulaiMenit = $this->timeToMinutes($validated['jam_mulai']);
        $selesaiMenit = $this->timeToMinutes($validated['jam_selesai']);
        if ($validated['hari'] === 'Jumat' && $mulaiMenit < 770 && $selesaiMenit > 710) {
            return back()->withInput()->with('flash_error', 'Jadwal hari Jumat tidak boleh bertabrakan dengan waktu Sholat Jumat (11:50 - 12:50).');
        }

        if (! empty($validated['ruangan_id'])) {
            $allocated = $this->resolveAllocatedResourcesForProdi($prodi);
            if ($allocated['strict'] && ! $allocated['all']->pluck('id')->contains((int) $validated['ruangan_id'])) {
                return back()->withInput()->with('flash_error', "Ruangan/Laboratorium tersebut belum dialokasikan untuk {$prodi->nama}. Pilih ruangan milik Prodi Anda.");
            }
        }

        if (! empty($validated['ruangan_id'])) {
            $conflict = Jadwal::with('rombel.mataKuliah')
                ->where('id', '!=', $jadwal->id)
                ->where('ruangan_id', $validated['ruangan_id'])
                ->where('hari', $validated['hari'])
                ->where('is_active', true)
                ->where(function ($q) use ($validated) {
                    $q->where('jam_mulai', '<', $validated['jam_selesai'])
                        ->where('jam_selesai', '>', $validated['jam_mulai']);
                })
                ->first();

            if ($conflict) {
                $namaMk = $conflict->rombel?->mataKuliah?->nama_mk ?? 'mata kuliah lain';

                return back()->withInput()->with('flash_error', "Bentrok Ruangan: Ruangan sudah terpakai oleh {$namaMk} pada {$validated['hari']} ({$conflict->jam_mulai} - {$conflict->jam_selesai}).");
            }
        }

        $allDosenToCheck = array_unique(array_filter([
            $jadwal->dosen_id,
            $jadwal->dosen_anggota_1_id,
            $jadwal->dosen_anggota_2_id,
            $jadwal->dosen_anggota_3_id,
        ]));

        foreach ($allDosenToCheck as $dId) {
            $dosenConflict = Jadwal::with('rombel.mataKuliah')
                ->where('id', '!=', $jadwal->id)
                ->where(function ($q) use ($dId) {
                    $q->where('dosen_id', $dId)
                        ->orWhere('dosen_anggota_1_id', $dId)
                        ->orWhere('dosen_anggota_2_id', $dId)
                        ->orWhere('dosen_anggota_3_id', $dId);
                })
                ->where('hari', $validated['hari'])
                ->where('is_active', true)
                ->where(function ($q) use ($validated) {
                    $q->where('jam_mulai', '<', $validated['jam_selesai'])
                        ->where('jam_selesai', '>', $validated['jam_mulai']);
                })
                ->first();

            if ($dosenConflict) {
                $dosenObj = Dosen::find($dId);
                $dosenNama = $dosenObj?->nama ?? 'Dosen';
                $namaMk = $dosenConflict->rombel?->mataKuliah?->nama_mk ?? 'mata kuliah lain';

                return back()->withInput()->with('flash_error', "Bentrok Dosen: {$dosenNama} sudah mengajar {$namaMk} pada {$validated['hari']} ({$dosenConflict->jam_mulai} - {$dosenConflict->jam_selesai}).");
            }
        }

        $rombel = $jadwal->rombel;
        if ($rombel) {
            $rombel->update([
                'ruangan_id' => $validated['ruangan_id'] ?? null,
                'hari' => $validated['hari'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
                'is_manual' => true,
            ]);
        }

        $jadwal->update([
            'ruangan_id' => $validated['ruangan_id'] ?? null,
            'hari' => $validated['hari'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'is_manual' => true,
        ]);

        $mkKode = $jadwal->rombel?->mataKuliah?->kode_mk ?? 'Mata Kuliah';

        return redirect()->route('prodi.penjadwalan')
            ->with('flash_success', "Jadwal {$mkKode} berhasil diperbarui dan ditandai sebagai manual (aman dari reset saat generate otomatis)!");
    }

    public function destroySingleJadwal(Jadwal $jadwal): RedirectResponse
    {
        $jadwal->load('rombel.mataKuliah');
        if ($this->isAdminAllProdiMode()) {
            $ownerProdi = $this->resolveProdiForCourse($jadwal->rombel?->mataKuliah, $this->getAllActiveProdis());
            if (! $ownerProdi) {
                abort(403, 'Jadwal ini bukan merupakan jadwal Program Studi aktif.');
            }
        } else {
            $prodi = $this->resolveProdi();
            $this->assertJadwalBelongsToProdi($jadwal, $prodi);
        }

        $mkCode = $jadwal->rombel?->mataKuliah?->kode_mk ?? 'Jadwal';
        $isManual = (bool) $jadwal->is_manual;
        $rombel = $jadwal->rombel;

        $jadwal->delete();
        if ($rombel && $rombel->jadwals()->count() === 0) {
            $rombel->delete();
        }

        $tipeLabel = $isManual ? 'manual' : 'otomatis';

        return redirect()->route('prodi.penjadwalan')
            ->with('flash_success', "Jadwal {$tipeLabel} {$mkCode} berhasil dihapus.");
    }

    public function destroyJadwalProdi(Request $request): RedirectResponse
    {
        $request->validate([
            'reset_scope' => 'nullable|in:otomatis,manual,keduanya',
        ]);

        $resetScope = $request->input('reset_scope');
        if (! in_array($resetScope, ['otomatis', 'manual', 'keduanya'], true)) {
            $resetScope = $request->boolean('include_manual', false) ? 'keduanya' : 'otomatis';
        }

        if ($this->isAdminAllProdiMode()) {
            $allProdis = $this->getAllActiveProdis();
            $filterProdiId = $request->filled('filter_prodi_id') ? (int) $request->input('filter_prodi_id') : null;
            $targetProdis = $filterProdiId
                ? $allProdis->where('id', $filterProdiId)->values()
                : $allProdis;

            $prodiNames = [];
            foreach ($targetProdis as $p) {
                $prodiNames = array_merge($prodiNames, $this->getProdiNames($p));
                if ($resetScope !== 'manual') {
                    cache()->forget("prodi_jadwal_report_{$p->id}");
                }
            }
            $prodiNames = array_values(array_unique($prodiNames));
            if ($resetScope !== 'manual') {
                cache()->forget('prodi_jadwal_report_all');
            }

            $idsMk = ! empty($prodiNames)
                ? MataKuliahDetail::whereIn('prodi', $prodiNames)->pluck('id')
                : collect();
            $count = 0;

            if ($idsMk->isNotEmpty()) {
                $idsRombel = Rombel::whereIn('mata_kuliah_detail_id', $idsMk)->pluck('id');

                $queryJadwal = Jadwal::whereIn('rombel_id', $idsRombel);
                if ($resetScope === 'otomatis') {
                    $queryJadwal->where('is_manual', false);
                } elseif ($resetScope === 'manual') {
                    $queryJadwal->where('is_manual', true);
                }
                $count = $queryJadwal->count();
                $queryJadwal->delete();

                $queryRombel = Rombel::whereIn('mata_kuliah_detail_id', $idsMk)->whereDoesntHave('jadwals');
                if ($resetScope === 'otomatis') {
                    $queryRombel->where('is_manual', false);
                } elseif ($resetScope === 'manual') {
                    $queryRombel->where('is_manual', true);
                }
                $queryRombel->delete();
            }

            $scopeLabel = $filterProdiId && $targetProdis->isNotEmpty()
                ? $targetProdis->first()->nama
                : 'seluruh Program Studi';

            $info = match ($resetScope) {
                'keduanya' => "Berhasil mereset seluruh ({$count}) jadwal {$scopeLabel} (input manual & otomatis).",
                'manual' => "Berhasil mereset {$count} jadwal input manual {$scopeLabel}. Jadwal otomatis tetap dipertahankan aman.",
                default => "Berhasil mereset {$count} jadwal otomatis {$scopeLabel}. Jadwal manual tetap dipertahankan aman.",
            };

            return redirect()->route('prodi.penjadwalan')->with('flash_success', $info);
        }

        $prodi = $this->resolveProdi();
        $prodiNames = $this->getProdiNames($prodi);

        $idsMk = MataKuliahDetail::whereIn('prodi', $prodiNames)->pluck('id');
        $count = 0;

        if ($idsMk->isNotEmpty()) {
            $idsRombel = Rombel::whereIn('mata_kuliah_detail_id', $idsMk)->pluck('id');

            $queryJadwal = Jadwal::whereIn('rombel_id', $idsRombel);
            if ($resetScope === 'otomatis') {
                $queryJadwal->where('is_manual', false);
            } elseif ($resetScope === 'manual') {
                $queryJadwal->where('is_manual', true);
            }
            $count = $queryJadwal->count();
            $queryJadwal->delete();

            $queryRombel = Rombel::whereIn('mata_kuliah_detail_id', $idsMk)->whereDoesntHave('jadwals');
            if ($resetScope === 'otomatis') {
                $queryRombel->where('is_manual', false);
            } elseif ($resetScope === 'manual') {
                $queryRombel->where('is_manual', true);
            }
            $queryRombel->delete();
        }

        if ($resetScope !== 'manual') {
            cache()->forget("prodi_jadwal_report_{$prodi->id}");
        }

        $info = match ($resetScope) {
            'keduanya' => "Berhasil mereset seluruh ({$count}) jadwal {$prodi->nama} (input manual & otomatis).",
            'manual' => "Berhasil mereset {$count} jadwal input manual {$prodi->nama}. Jadwal otomatis tetap dipertahankan aman.",
            default => "Berhasil mereset {$count} jadwal otomatis {$prodi->nama}. Jadwal manual tetap dipertahankan aman.",
        };

        return redirect()->route('prodi.penjadwalan')->with('flash_success', $info);
    }

    private function resolveDosenId(?string $id, ?string $newName, string $prodiName): ?int
    {
        if (! empty($newName)) {
            $nama = trim($newName);
            if ($nama !== '') {
                $d = Dosen::firstOrCreate(
                    ['nama' => $nama],
                    [
                        'inisial' => Dosen::generateInisialFromName($nama),
                        'jabatan' => 'Ketua & Anggota',
                        'prodi' => $prodiName,
                        'is_active' => true,
                    ]
                );

                return (int) $d->id;
            }
        }

        return ! empty($id) ? (int) $id : null;
    }

    private function timeToMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }
}
