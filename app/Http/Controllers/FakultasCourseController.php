<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Laboratory;
use App\Models\MataKuliah;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\Room;
use App\Models\Ruangan;
use App\Models\StudyProgramRoom;
use App\Services\MataKuliahImportService;
use App\Services\SchedulerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FakultasCourseController extends Controller
{
    private function getFacultyId(): int
    {
        $user = Auth::user();
        if ($user && $user->role === UserRole::ADMIN) {
            $requestedFacultyId = request()->input('faculty_id') ?? request()->input('fakultas_id');
            if ($requestedFacultyId) {
                return (int) $requestedFacultyId;
            }

            return (int) (Fakultas::active()->orderBy('id')->value('id')
                ?? Fakultas::orderBy('id')->value('id')
                ?? 1);
        }

        if (! $user || ! $user->fakultas_id || $user->jurusan_id !== null || $user->prodi_id !== null) {
            abort(403, 'Akses ditolak: Akun Fakultas wajib memiliki scope Fakultas yang valid.');
        }

        return (int) $user->fakultas_id;
    }

    /**
     * Memastikan mata kuliah yang dikelola benar-benar MK Fakultas (MKWU/MKWF) milik fakultas terkait.
     */
    private function assertFakultasCourse(?MataKuliahDetail $mk, int $facultyId): void
    {
        if (! $mk) {
            abort(403, 'Mata kuliah tidak valid atau bukan milik Fakultas.');
        }

        $isFakultasScope = in_array($mk->kategori, ['MK Universitas', 'MK Fakultas'], true)
            || str_starts_with(strtoupper((string) $mk->kode_mk), 'UNV')
            || str_starts_with(strtoupper((string) $mk->kode_mk), 'FST')
            || stripos((string) $mk->prodi, 'Universitas') !== false
            || stripos((string) $mk->prodi, 'Fakultas') !== false;

        if (! $isFakultasScope) {
            abort(403, 'Akses ditolak: Jadwal/Mata kuliah ini bukan merupakan MKWU atau MKWF Fakultas.');
        }

        if ($mk->faculty_id !== null && (int) $mk->faculty_id !== $facultyId) {
            abort(403, 'Akses ditolak: Mata kuliah bukan milik Fakultas Anda.');
        }
    }

    /**
     * Halaman daftar MKWU (Kode Kategori: UNV).
     */
    public function mkwuIndex(Request $request)
    {
        $facultyId = $this->getFacultyId();
        $category = CourseCategory::firstOrCreate(
            ['code' => 'UNV'],
            ['name' => 'Mata Kuliah Wajib Universitas', 'scope' => 'UNIVERSITY', 'faculty_id' => null]
        );

        $query = Course::with(['category', 'dosenKetua', 'dosenAnggota', 'dosenAnggota2', 'dosenAnggota3'])
            ->where('faculty_id', $facultyId)
            ->where('course_category_id', $category->id);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('kode_mk', 'like', "%{$search}%")
                    ->orWhere('nama_mk', 'like', "%{$search}%");
            });
        }

        if ($request->filled('prodi_id')) {
            $filterProdiId = (int) $request->input('prodi_id');
            $query->where(function ($q) use ($filterProdiId) {
                $q->where('prodi_quotas', 'like', '%"prodi_id":'.$filterProdiId.',%')
                    ->orWhere('prodi_quotas', 'like', '%"prodi_id":'.$filterProdiId.'}%')
                    ->orWhere('prodi_quotas', 'like', '%"prodi_id": '.$filterProdiId.',%')
                    ->orWhere('prodi_quotas', 'like', '%"prodi_id": '.$filterProdiId.'}%');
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

        $courses = $query->orderBy('semester')->orderBy('kode_mk')->orderBy('kelas')->paginate(15)->withQueryString();
        $courseDetails = $courses->getCollection()->keyBy('id');
        $dosens = Dosen::where('is_active', true)->orderBy('nama')->get();
        $prodis = Prodi::where('fakultas_id', $facultyId)->where('status', 'ACTIVE')->orderBy('nama')->get();
        $practicumTypes = Laboratory::getAvailablePracticumTypes($facultyId);

        return view('fakultas.courses.mkwu', compact('courses', 'category', 'courseDetails', 'dosens', 'prodis', 'practicumTypes'));
    }

    /**
     * Halaman daftar MKWF (Kode Kategori: FST).
     */
    public function mkwfIndex(Request $request)
    {
        $facultyId = $this->getFacultyId();
        $category = CourseCategory::firstOrCreate(
            ['code' => 'FST'],
            ['name' => 'Mata Kuliah Wajib Fakultas', 'scope' => 'FACULTY', 'faculty_id' => $facultyId]
        );

        $query = Course::with(['category', 'dosenKetua', 'dosenAnggota', 'dosenAnggota2', 'dosenAnggota3'])
            ->where('faculty_id', $facultyId)
            ->where('course_category_id', $category->id);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('kode_mk', 'like', "%{$search}%")
                    ->orWhere('nama_mk', 'like', "%{$search}%");
            });
        }

        if ($request->filled('prodi_id')) {
            $filterProdiId = (int) $request->input('prodi_id');
            $query->where(function ($q) use ($filterProdiId) {
                $q->where('prodi_quotas', 'like', '%"prodi_id":'.$filterProdiId.',%')
                    ->orWhere('prodi_quotas', 'like', '%"prodi_id":'.$filterProdiId.'}%')
                    ->orWhere('prodi_quotas', 'like', '%"prodi_id": '.$filterProdiId.',%')
                    ->orWhere('prodi_quotas', 'like', '%"prodi_id": '.$filterProdiId.'}%');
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

        $courses = $query->orderBy('semester')->orderBy('kode_mk')->orderBy('kelas')->paginate(15)->withQueryString();
        $courseDetails = $courses->getCollection()->keyBy('id');
        $dosens = Dosen::where('is_active', true)->orderBy('nama')->get();
        $prodis = Prodi::where('fakultas_id', $facultyId)->where('status', 'ACTIVE')->orderBy('nama')->get();
        $practicumTypes = Laboratory::getAvailablePracticumTypes($facultyId);

        return view('fakultas.courses.mkwf', compact('courses', 'category', 'courseDetails', 'dosens', 'prodis', 'practicumTypes'));
    }

    /**
     * Tambah MKWU atau MKWF.
     */
    public function store(Request $request)
    {
        $facultyId = $this->getFacultyId();

        $validated = $request->validate([
            'category_code' => 'required|in:UNV,FST',
            'code' => [
                'required',
                'string',
                'max:30',
            ],
            'name' => 'required|string|max:255',
            'sks' => 'required|integer|min:1|max:6',
            'semester' => 'required|integer|min:1|max:8',
            'type' => 'required|in:THEORY,PRACTICUM',
            'jenis_praktikum' => 'nullable|string|max:100',
            'status' => 'nullable|in:ACTIVE,INACTIVE',
            'kelas' => 'nullable|string|max:30',
            'kapasitas_per_kelas' => 'nullable|integer|min:1|max:500',
            'prodi_id' => 'nullable|integer|exists:prodi,id',
            'prodi_ids' => 'nullable|array',
            'prodi_ids.*' => 'integer|exists:prodi,id',
            'prodi_quota_map' => 'nullable|array',
            'prodi_quotas' => 'nullable|array',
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
            'code.unique' => 'Kode mata kuliah sudah terdaftar pada fakultas ini.',
            'name.required' => 'Nama mata kuliah wajib diisi.',
            'sks.min' => 'SKS minimal 1.',
            'sks.max' => 'SKS maksimal 6.',
            'semester.min' => 'Semester minimal 1.',
            'semester.max' => 'Semester maksimal 8.',
            'type.in' => 'Jenis mata kuliah hanya boleh THEORY atau PRACTICUM.',
            'status.in' => 'Status hanya boleh ACTIVE atau INACTIVE.',
        ]);

        $category = CourseCategory::where('code', $validated['category_code'])->firstOrFail();

        $kategoriLabel = $validated['category_code'] === 'UNV' ? 'MK Universitas' : 'MK Fakultas';
        $pemilikLabel = $validated['category_code'] === 'UNV' ? 'Universitas' : 'Fakultas';
        $codeUpper = strtoupper(trim($validated['code']));

        $kelasRaw = strtoupper(trim((string) ($validated['kelas'] ?? 'A')));
        if ($kelasRaw === '') {
            $kelasRaw = 'A';
        }
        $kelasParts = array_values(array_filter(array_map('trim', explode(',', $kelasRaw))));
        $jumlahKelas = max(1, count($kelasParts));

        $dosenKetuaId = $this->resolveDosenId($validated['dosen_ketua_id'] ?? null, $request->input('nama_dosen_ketua_baru'));
        $dosenAnggota1Id = $this->resolveDosenId($validated['dosen_anggota_id'] ?? null, $request->input('nama_dosen_anggota_baru'));
        $dosenAnggota2Id = $this->resolveDosenId($validated['dosen_anggota_2_id'] ?? null, $request->input('nama_dosen_anggota_2_baru'));
        $dosenAnggota3Id = $this->resolveDosenId($validated['dosen_anggota_3_id'] ?? null, $request->input('nama_dosen_anggota_3_baru'));

        $defaultCap = $request->filled('kapasitas_per_kelas') ? (int) $validated['kapasitas_per_kelas'] : 40;
        $prodiQuotas = $this->extractProdiQuotasFromRequest($request, $facultyId, $defaultCap);
        $kapasitasPerKelas = $request->filled('kapasitas_per_kelas')
            ? (int) $validated['kapasitas_per_kelas']
            : (! empty($prodiQuotas) ? array_sum(array_column($prodiQuotas, 'kuota')) : 40);

        if (! empty($prodiQuotas)) {
            $totalProdiKuota = array_sum(array_column($prodiQuotas, 'kuota'));
            if ($kapasitasPerKelas < $totalProdiKuota) {
                return back()->withInput()->with('flash_error', "Total pembagian kuota Prodi ({$totalProdiKuota} kursi) melebihi kapasitas kelas ({$kapasitasPerKelas} kursi).");
            }
        }

        if ($this->hasDuplicateFakultasCourseClass($facultyId, $codeUpper, $kelasRaw, $prodiQuotas)) {
            return back()->withInput()->withErrors([
                'code' => "Mata kuliah {$codeUpper} Kelas {$kelasRaw} dengan prodi yang sama sudah terdaftar pada fakultas ini.",
            ]);
        }

        Course::create([
            'faculty_id' => $facultyId,
            'course_category_id' => $category->id,
            'kode_mk' => $codeUpper,
            'nama_mk' => trim($validated['name']),
            'sks' => $validated['sks'],
            'semester' => $validated['semester'],
            'kelas' => $kelasRaw,
            'tipe' => 'Wajib',
            'kategori' => $kategoriLabel,
            'prodi' => $pemilikLabel,
            'prodi_quotas' => $prodiQuotas,
            'dosen_ketua_id' => $dosenKetuaId,
            'dosen_anggota_id' => $dosenAnggota1Id,
            'dosen_anggota_2_id' => $dosenAnggota2Id,
            'dosen_anggota_3_id' => $dosenAnggota3Id,
            'butuh_lab' => $validated['type'] === 'PRACTICUM',
            'jenis_praktikum' => $validated['type'] === 'PRACTICUM' ? (trim((string) ($validated['jenis_praktikum'] ?? '')) ?: null) : null,
            'is_active' => ($validated['status'] ?? 'ACTIVE') === 'ACTIVE',
            'status_tawar' => true,
            'jumlah_kelas' => $jumlahKelas,
            'kapasitas_per_kelas' => $kapasitasPerKelas,
        ]);

        $redirectRoute = $validated['category_code'] === 'UNV' ? 'fakultas.mkwu' : 'fakultas.mkwf';
        $label = $validated['category_code'] === 'UNV' ? 'MKWU' : 'MKWF';

        return redirect()->route($redirectRoute)->with('flash_success', "Data {$label} berhasil ditambahkan.");
    }

    /**
     * Update MKWU atau MKWF.
     */
    public function update(Request $request, Course $course)
    {
        $facultyId = $this->getFacultyId();

        if ((int) $course->faculty_id !== (int) $facultyId) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah mata kuliah fakultas lain.');
        }

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
            ],
            'name' => 'required|string|max:255',
            'sks' => 'required|integer|min:1|max:6',
            'semester' => 'required|integer|min:1|max:8',
            'type' => 'required|in:THEORY,PRACTICUM',
            'jenis_praktikum' => 'nullable|string|max:100',
            'status' => 'nullable|in:ACTIVE,INACTIVE',
            'kelas' => 'nullable|string|max:30',
            'kapasitas_per_kelas' => 'nullable|integer|min:1|max:500',
            'prodi_id' => 'nullable|integer|exists:prodi,id',
            'prodi_ids' => 'nullable|array',
            'prodi_ids.*' => 'integer|exists:prodi,id',
            'prodi_quota_map' => 'nullable|array',
            'prodi_quotas' => 'nullable|array',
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
            'code.unique' => 'Kode mata kuliah sudah terdaftar pada fakultas ini.',
            'name.required' => 'Nama mata kuliah wajib diisi.',
            'sks.min' => 'SKS minimal 1.',
            'sks.max' => 'SKS maksimal 6.',
            'semester.min' => 'Semester minimal 1.',
            'semester.max' => 'Semester maksimal 8.',
            'type.in' => 'Jenis mata kuliah hanya boleh THEORY atau PRACTICUM.',
            'status.in' => 'Status hanya boleh ACTIVE atau INACTIVE.',
        ]);

        $newCode = strtoupper(trim($validated['code']));
        $categoryCode = $course->category->code ?? 'UNV';
        $kategoriLabel = $categoryCode === 'UNV' ? 'MK Universitas' : 'MK Fakultas';
        $pemilikLabel = $categoryCode === 'UNV' ? 'Universitas' : 'Fakultas';

        $kelasRaw = $request->has('kelas')
            ? (strtoupper(trim((string) $request->input('kelas'))) ?: 'A')
            : ($course->kelas ?? 'A');
        $kelasParts = array_values(array_filter(array_map('trim', explode(',', $kelasRaw))));
        $jumlahKelas = max(1, count($kelasParts));

        $hasProdiQuotaInput = $request->has('prodi_quotas_submitted')
            || $request->has('prodi_id')
            || $request->has('prodi_ids')
            || $request->has('prodi_quotas');
        $defaultEditCap = $request->filled('kapasitas_per_kelas')
            ? (int) $validated['kapasitas_per_kelas']
            : (int) ($course->kapasitas_per_kelas ?? 40);
        $prodiQuotas = $hasProdiQuotaInput
            ? $this->extractProdiQuotasFromRequest($request, $facultyId, $defaultEditCap)
            : $course->prodi_quotas;

        $kapasitasPerKelas = $request->filled('kapasitas_per_kelas')
            ? (int) $validated['kapasitas_per_kelas']
            : (! empty($prodiQuotas) ? array_sum(array_column($prodiQuotas, 'kuota')) : ($course->kapasitas_per_kelas ?? 40));

        if (! empty($prodiQuotas)) {
            $totalProdiKuota = array_sum(array_column($prodiQuotas, 'kuota'));
            if ($kapasitasPerKelas < $totalProdiKuota) {
                return back()->withInput()->with('flash_error', "Total pembagian kuota Prodi ({$totalProdiKuota} kursi) melebihi kapasitas kelas ({$kapasitasPerKelas} kursi).");
            }
        }

        if ($this->hasDuplicateFakultasCourseClass($facultyId, $newCode, $kelasRaw, $prodiQuotas, (int) $course->id)) {
            return back()->withInput()->withErrors([
                'code' => "Mata kuliah {$newCode} Kelas {$kelasRaw} dengan prodi yang sama sudah terdaftar pada fakultas ini.",
            ]);
        }

        $dosenKetuaId = ($request->has('dosen_ketua_id') || $request->filled('nama_dosen_ketua_baru'))
            ? $this->resolveDosenId($validated['dosen_ketua_id'] ?? null, $request->input('nama_dosen_ketua_baru'))
            : $course->dosen_ketua_id;
        $dosenAnggota1Id = ($request->has('dosen_anggota_id') || $request->filled('nama_dosen_anggota_baru'))
            ? $this->resolveDosenId($validated['dosen_anggota_id'] ?? null, $request->input('nama_dosen_anggota_baru'))
            : $course->dosen_anggota_id;
        $dosenAnggota2Id = ($request->has('dosen_anggota_2_id') || $request->filled('nama_dosen_anggota_2_baru'))
            ? $this->resolveDosenId($validated['dosen_anggota_2_id'] ?? null, $request->input('nama_dosen_anggota_2_baru'))
            : $course->dosen_anggota_2_id;
        $dosenAnggota3Id = ($request->has('dosen_anggota_3_id') || $request->filled('nama_dosen_anggota_3_baru'))
            ? $this->resolveDosenId($validated['dosen_anggota_3_id'] ?? null, $request->input('nama_dosen_anggota_3_baru'))
            : $course->dosen_anggota_3_id;

        $course->update([
            'kode_mk' => $newCode,
            'nama_mk' => trim($validated['name']),
            'sks' => $validated['sks'],
            'semester' => $validated['semester'],
            'kelas' => $kelasRaw,
            'kategori' => $kategoriLabel,
            'prodi' => $pemilikLabel,
            'prodi_quotas' => $prodiQuotas,
            'jumlah_kelas' => $jumlahKelas,
            'kapasitas_per_kelas' => $kapasitasPerKelas,
            'dosen_ketua_id' => $dosenKetuaId,
            'dosen_anggota_id' => $dosenAnggota1Id,
            'dosen_anggota_2_id' => $dosenAnggota2Id,
            'dosen_anggota_3_id' => $dosenAnggota3Id,
            'butuh_lab' => $validated['type'] === 'PRACTICUM',
            'jenis_praktikum' => $validated['type'] === 'PRACTICUM' ? (trim((string) ($validated['jenis_praktikum'] ?? '')) ?: null) : null,
            'is_active' => $request->filled('status')
                ? ($validated['status'] === 'ACTIVE')
                : (bool) $course->is_active,
        ]);

        $redirectRoute = $categoryCode === 'UNV' ? 'fakultas.mkwu' : 'fakultas.mkwf';
        $label = $categoryCode === 'UNV' ? 'MKWU' : 'MKWF';

        return redirect()->route($redirectRoute)->with('flash_success', "Data {$label} {$course->code} berhasil diperbarui.");
    }

    /**
     * Toggle status ACTIVE / INACTIVE.
     */
    public function toggleStatus(Course $course)
    {
        $facultyId = $this->getFacultyId();

        if ((int) $course->faculty_id !== (int) $facultyId) {
            abort(403, 'Anda tidak memiliki akses pada mata kuliah ini.');
        }

        $course->is_active = ! $course->is_active;
        $course->save();

        $categoryCode = $course->category->code ?? 'UNV';
        $redirectRoute = $categoryCode === 'UNV' ? 'fakultas.mkwu' : 'fakultas.mkwf';

        return redirect()->route($redirectRoute)->with('flash_success', "Status mata kuliah {$course->code} diubah menjadi {$course->status}.");
    }

    /**
     * Hapus MKWU atau MKWF.
     */
    public function destroy(Course $course)
    {
        $facultyId = $this->getFacultyId();

        if ((int) $course->faculty_id !== (int) $facultyId) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus mata kuliah ini.');
        }

        $categoryCode = $course->category->code ?? 'UNV';
        $code = $course->code;
        $course->delete();

        $redirectRoute = $categoryCode === 'UNV' ? 'fakultas.mkwu' : 'fakultas.mkwf';

        return redirect()->route($redirectRoute)->with('flash_success', "Mata kuliah {$code} berhasil dihapus.");
    }

    /**
     * Bulk Delete MKWU atau MKWF yang dipilih (Select All / Checkbox).
     */
    public function bulkDestroy(Request $request)
    {
        $facultyId = $this->getFacultyId();

        $validated = $request->validate([
            'selected_ids' => 'required|array|min:1',
            'selected_ids.*' => 'integer|exists:mata_kuliah,id',
            'category_code' => 'nullable|in:UNV,FST',
        ]);

        $deletedCount = Course::where('faculty_id', $facultyId)
            ->whereIn('id', $validated['selected_ids'])
            ->delete();

        $categoryCode = $validated['category_code'] ?? 'UNV';
        $redirectRoute = $categoryCode === 'UNV' ? 'fakultas.mkwu' : 'fakultas.mkwf';
        $label = $categoryCode === 'UNV' ? 'MKWU' : 'MKWF';

        return redirect()->route($redirectRoute)->with('flash_success', "{$deletedCount} data {$label} berhasil dihapus.");
    }

    /**
     * Cek apakah sudah ada MK dengan kode, kelas, dan kombinasi Prodi peserta yang persis sama pada fakultas ini.
     * Memperbolehkan kode MK sama untuk kelas berbeda (mis. Kelas A & Kelas B) maupun Prodi berbeda.
     */
    protected function hasDuplicateFakultasCourseClass(
        int $facultyId,
        string $kodeMk,
        string $kelas,
        ?array $prodiQuotas = null,
        ?int $ignoreId = null
    ): bool {
        $baseCode = preg_replace('/-[A-Z]$/', '', strtoupper(trim($kodeMk)));
        $kelasNorm = strtoupper(trim($kelas));
        $targetProdiIds = collect($prodiQuotas ?? [])
            ->pluck('prodi_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $candidates = Course::where('faculty_id', $facultyId)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where(function ($q) use ($kodeMk, $baseCode) {
                $q->where('kode_mk', $kodeMk)
                    ->orWhere('kode_mk', $baseCode)
                    ->orWhere('kode_mk', 'like', $baseCode.'-%');
            })
            ->get();

        foreach ($candidates as $cand) {
            $candBase = preg_replace('/-[A-Z]$/', '', strtoupper(trim((string) $cand->kode_mk)));
            if ($candBase !== $baseCode) {
                continue;
            }
            $candKelas = strtoupper(trim((string) ($cand->kelas ?: 'A')));
            if ($candKelas !== $kelasNorm) {
                continue;
            }

            $candProdiIds = collect($cand->getNormalizedProdiQuotas())
                ->pluck('prodi_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->sort()
                ->values()
                ->all();

            if ($candProdiIds === $targetProdiIds) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ekstrak daftar alokasi Prodi & kuota dari input form (`prodi_ids` + `prodi_quota_map` atau `prodi_quotas`).
     *
     * @return list<array{prodi_id: int, prodi_nama: string, kuota: int}>|null
     */
    protected function extractProdiQuotasFromRequest(Request $request, int $facultyId, int $defaultSingleQuota = 40): ?array
    {
        $rawPairs = [];

        if (is_array($request->input('prodi_quotas'))) {
            foreach ($request->input('prodi_quotas') as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $pId = isset($row['prodi_id']) ? (int) $row['prodi_id'] : 0;
                $kuota = isset($row['kuota']) ? (int) $row['kuota'] : 0;
                if ($pId > 0 && $kuota > 0) {
                    $rawPairs[$pId] = $kuota;
                }
            }
        } elseif (is_array($request->input('prodi_ids')) && ! empty(array_filter($request->input('prodi_ids')))) {
            $quotaMap = is_array($request->input('prodi_quota_map')) ? $request->input('prodi_quota_map') : [];
            foreach ($request->input('prodi_ids') as $rawId) {
                $pId = (int) $rawId;
                if ($pId <= 0) {
                    continue;
                }
                $kuota = isset($quotaMap[$pId]) ? (int) $quotaMap[$pId] : (isset($quotaMap[(string) $pId]) ? (int) $quotaMap[(string) $pId] : 0);
                if ($kuota <= 0) {
                    $kuota = max(1, $defaultSingleQuota);
                }
                $rawPairs[$pId] = $kuota;
            }
        } elseif ($request->filled('prodi_id')) {
            $pId = (int) $request->input('prodi_id');
            if ($pId > 0) {
                $rawPairs[$pId] = max(1, $defaultSingleQuota);
            }
        }

        if (empty($rawPairs)) {
            return null;
        }

        $prodisById = Prodi::where('fakultas_id', $facultyId)
            ->whereIn('id', array_keys($rawPairs))
            ->get()
            ->keyBy('id');

        $result = [];
        foreach ($rawPairs as $pId => $kuota) {
            $prodi = $prodisById->get($pId);
            if (! $prodi) {
                continue;
            }
            $result[] = [
                'prodi_id' => (int) $prodi->id,
                'prodi_nama' => (string) $prodi->nama,
                'kuota' => max(1, (int) $kuota),
            ];
        }

        return ! empty($result) ? $result : null;
    }

    /**
     * Gabungkan 2 atau lebih kelas MKWU (sesama UNV) atau MKWF (sesama FST) dari Prodi berbeda
     * menjadi 1 kelas gabungan yang berbagi 1 jadwal dengan pembagian kuota per Prodi.
     *
     * Aturan:
     * - MKWF hanya bisa digabung dengan MKWF; MKWU hanya bisa digabung dengan MKWU.
     * - Harus melibatkan minimal 2 Prodi berbeda.
     * - Dosen Ketua wajib sama (jika sama dipakai satu; Dosen Anggota unik digabung otomatis).
     */
    public function mergeCourses(Request $request)
    {
        $facultyId = $this->getFacultyId();

        $validated = $request->validate([
            'category_code' => 'required|in:UNV,FST',
            'course_ids' => 'required|array|min:2',
            'course_ids.*' => 'integer|exists:mata_kuliah,id',
            'merged_name' => 'nullable|string|max:255',
            'merged_kelas' => 'nullable|string|max:30',
            'kapasitas_per_kelas' => 'nullable|integer|min:1|max:500',
            'prodi_id' => 'nullable|integer|exists:prodi,id',
            'prodi_ids' => 'nullable|array',
            'prodi_ids.*' => 'integer|exists:prodi,id',
            'prodi_quota_map' => 'nullable|array',
            'prodi_quotas' => 'nullable|array',
        ], [
            'course_ids.required' => 'Pilih minimal 2 mata kuliah untuk digabungkan.',
            'course_ids.min' => 'Pilih minimal 2 mata kuliah untuk digabungkan.',
        ]);

        $categoryCode = $validated['category_code'];
        $redirectRoute = $categoryCode === 'UNV' ? 'fakultas.mkwu' : 'fakultas.mkwf';
        $label = $categoryCode === 'UNV' ? 'MKWU' : 'MKWF';

        $courseIds = array_values(array_unique(array_map('intval', $validated['course_ids'])));
        if (count($courseIds) < 2) {
            return redirect()->route($redirectRoute)->with('flash_error', 'Pilih minimal 2 mata kuliah berbeda untuk digabungkan.');
        }

        $courses = Course::with(['category', 'rombels.jadwals'])
            ->where('faculty_id', $facultyId)
            ->whereIn('id', $courseIds)
            ->get()
            ->sortBy(fn ($c) => array_search((int) $c->id, $courseIds, true))
            ->values();

        if ($courses->count() !== count($courseIds)) {
            return redirect()->route($redirectRoute)->with('flash_error', 'Sebagian mata kuliah yang dipilih tidak ditemukan atau bukan milik Fakultas Anda.');
        }

        // 1. Pastikan semua MK berada pada kategori yang sama (UNV dgn UNV, FST dgn FST)
        foreach ($courses as $c) {
            $cCode = $c->category?->code;
            if ($cCode !== $categoryCode) {
                return redirect()->route($redirectRoute)->with(
                    'flash_error',
                    'Penggabungan ditolak: MK Fakultas (MKWF) hanya dapat digabung dengan MK Fakultas, dan MK Universitas (MKWU) hanya dapat digabung dengan MK Universitas.'
                );
            }
        }

        // 2. Pastikan SKS sama agar jadwal gabungan memiliki durasi yang konsisten
        if ($courses->pluck('sks')->unique()->count() > 1) {
            return redirect()->route($redirectRoute)->with(
                'flash_error',
                'Penggabungan ditolak: Semua kelas yang digabung harus memiliki jumlah SKS yang sama.'
            );
        }

        // 3. Validasi Dosen Ketua HARUS sama
        $ketuaIds = $courses->pluck('dosen_ketua_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();
        if ($ketuaIds->count() > 1) {
            return redirect()->route($redirectRoute)->with(
                'flash_error',
                'Penggabungan ditolak: Dosen Ketua harus sama untuk menggabungkan kelas dari Prodi yang berbeda.'
            );
        }
        $mergedKetuaId = $ketuaIds->first();

        // 4. Gabungkan Dosen Anggota secara unik (jika sama pakai 1, jika beda ditambahkan hingga 3 anggota)
        $anggotaPool = [];
        foreach ($courses as $c) {
            foreach ([$c->dosen_anggota_id, $c->dosen_anggota_2_id, $c->dosen_anggota_3_id] as $aId) {
                if (! $aId) {
                    continue;
                }
                $aIdInt = (int) $aId;
                if ($mergedKetuaId && $aIdInt === $mergedKetuaId) {
                    continue;
                }
                if (! in_array($aIdInt, $anggotaPool, true)) {
                    $anggotaPool[] = $aIdInt;
                }
            }
        }

        // 5. Susun & validasi pembagian kuota Prodi (harus minimal 2 Prodi berbeda!)
        $submittedQuotas = $this->extractProdiQuotasFromRequest($request, $facultyId);

        if ($submittedQuotas !== null) {
            $mergedProdiQuotas = $submittedQuotas;
        } else {
            // Auto-kumpulkan dari prodi_quotas masing-masing MK sumber
            $byProdi = [];
            foreach ($courses as $c) {
                foreach ($c->getNormalizedProdiQuotas() as $pq) {
                    $key = $pq['prodi_id'] ? 'id:'.$pq['prodi_id'] : 'nama:'.strtolower($pq['prodi_nama']);
                    if (! isset($byProdi[$key])) {
                        $byProdi[$key] = $pq;
                    } else {
                        $byProdi[$key]['kuota'] += $pq['kuota'];
                    }
                }
            }
            $mergedProdiQuotas = array_values($byProdi);
        }

        if (count($mergedProdiQuotas) < 2) {
            return redirect()->route($redirectRoute)->with(
                'flash_error',
                'Penggabungan kelas hanya berlaku untuk minimal 2 Program Studi yang berbeda. Pilih Prodi dan tentukan pembagian kuota masing-masing Prodi.'
            );
        }

        // Jika sumber MK sudah punya prodi tunggal dan semuanya sama persis dengan tidak ada prodi lain
        $sourceProdiSets = $courses->map(fn ($c) => collect($c->getNormalizedProdiQuotas())->pluck('prodi_id')->filter()->sort()->values()->all());
        $allHaveSingleProdi = $sourceProdiSets->every(fn ($ids) => count($ids) === 1);
        if ($allHaveSingleProdi && $submittedQuotas === null) {
            $uniqueSingleIds = $sourceProdiSets->flatten()->unique();
            if ($uniqueSingleIds->count() < 2) {
                return redirect()->route($redirectRoute)->with(
                    'flash_error',
                    'Penggabungan ditolak: Kelas yang dipilih berasal dari Program Studi yang sama.'
                );
            }
        }

        $totalKuota = array_sum(array_column($mergedProdiQuotas, 'kuota'));
        $finalCapacity = $request->filled('kapasitas_per_kelas')
            ? (int) $validated['kapasitas_per_kelas']
            : $totalKuota;

        if ($finalCapacity < $totalKuota) {
            return redirect()->route($redirectRoute)->with(
                'flash_error',
                "Total pembagian kuota Prodi ({$totalKuota} kursi) melebihi kapasitas kelas ({$finalCapacity} kursi)."
            );
        }

        /** @var Course $primary */
        $primary = $courses->first();
        $secondaries = $courses->slice(1);

        DB::transaction(function () use ($primary, $secondaries, $validated, $mergedProdiQuotas, $finalCapacity, $mergedKetuaId, $anggotaPool) {
            $mergedName = trim((string) ($validated['merged_name'] ?? '')) ?: $primary->nama_mk;
            $mergedKelas = strtoupper(trim((string) ($validated['merged_kelas'] ?? ''))) ?: ($primary->kelas ?: 'A');

            $primary->update([
                'nama_mk' => $mergedName,
                'kelas' => $mergedKelas,
                'jumlah_kelas' => 1,
                'kapasitas_per_kelas' => $finalCapacity,
                'prodi_quotas' => $mergedProdiQuotas,
                'dosen_ketua_id' => $mergedKetuaId,
                'dosen_anggota_id' => $anggotaPool[0] ?? null,
                'dosen_anggota_2_id' => $anggotaPool[1] ?? null,
                'dosen_anggota_3_id' => $anggotaPool[2] ?? null,
            ]);

            // Sinkronkan rombel & jadwal milik MK utama jika sudah terjadwal
            foreach ($primary->rombels as $rombel) {
                $rombel->update([
                    'kelas' => $mergedKelas,
                    'kapasitas' => $finalCapacity,
                    'dosen_pengampu_id' => $mergedKetuaId,
                    'dosen_anggota_1_id' => $anggotaPool[0] ?? null,
                    'dosen_anggota_2_id' => $anggotaPool[1] ?? null,
                    'dosen_anggota_3_id' => $anggotaPool[2] ?? null,
                ]);
                foreach ($rombel->jadwals as $jadwal) {
                    $jadwal->update([
                        'dosen_id' => $mergedKetuaId,
                        'dosen_anggota_1_id' => $anggotaPool[0] ?? null,
                        'dosen_anggota_2_id' => $anggotaPool[1] ?? null,
                        'dosen_anggota_3_id' => $anggotaPool[2] ?? null,
                    ]);
                }
            }

            // Hapus MK sekunder beserta rombel & jadwal lamanya agar berbagi 1 jadwal bersama MK utama
            foreach ($secondaries as $sec) {
                foreach ($sec->rombels as $r) {
                    $r->jadwals()->delete();
                    $r->delete();
                }
                $sec->delete();
            }
        });

        $summaryStr = implode(', ', array_map(fn ($pq) => "{$pq['prodi_nama']} ({$pq['kuota']})", $mergedProdiQuotas));

        return redirect()->route($redirectRoute)->with(
            'flash_success',
            "Berhasil menggabungkan {$courses->count()} kelas {$label} menjadi 1 kelas gabungan ({$primary->fresh()->nama_mk} — {$summaryStr}, Total {$finalCapacity} kursi)."
        );
    }

    /**
     * Unduh Template Excel (.xlsx) khusus MKWU atau MKWF.
     */
    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $categoryCode = strtoupper(trim((string) $request->input('category', 'UNV')));
        $isMkwu = $categoryCode === 'UNV';

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($isMkwu ? 'Template_MKWU' : 'Template_MKWF');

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

        $filename = $isMkwu ? 'template-mkwu-universitas.xlsx' : 'template-mkwf-fakultas.xlsx';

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
        $sheet->getStyle('A1:K1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(26);

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $path = tempnam(sys_get_temp_dir(), 'mk_tpl_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    /**
     * Unduh Template Excel Tim Dosen (Dosen Ketua & Anggota dinamis) khusus MKWU / MKWF.
     */
    public function downloadTimDosenTemplate(Request $request): BinaryFileResponse
    {
        $categoryCode = strtoupper(trim((string) $request->input('category', 'UNV')));
        $isMkwu = $categoryCode === 'UNV';
        $anggotaCount = max(0, min(3, (int) $request->input('anggota_count', 1)));

        $headers = ['nama_mk', 'kelas', 'dosen_ketua'];
        for ($i = 1; $i <= $anggotaCount; $i++) {
            $headers[] = 'dosen_anggota_'.$i;
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($isMkwu ? 'Tim_Dosen_MKWU' : 'Tim_Dosen_MKWF');
        $sheet->fromArray([$headers], null, 'A1');

        // Pre-fill daftar MK & kelas yang sudah ada agar mudah diisi kode dosennya
        $kategoriLabel = $isMkwu ? 'MK Universitas' : 'MK Fakultas';
        $existingDetails = MataKuliahDetail::with(['dosenKetua', 'dosenAnggota', 'dosenAnggota2', 'dosenAnggota3'])
            ->where('kategori', $kategoriLabel)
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

        $filename = $isMkwu
            ? "template-tim-dosen-mkwu-{$anggotaCount}anggota.xlsx"
            : "template-tim-dosen-mkwf-{$anggotaCount}anggota.xlsx";
        $path = tempnam(sys_get_temp_dir(), 'tim_dosen_tpl_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    /**
     * Preview Import Tim Dosen (melacak kecocokan Nama MK + Kelas & resolusi Kode Dosen).
     */
    public function previewTimDosenImport(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'category_code' => ['required', 'in:UNV,FST'],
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
                strtoupper(trim((string) $request->input('category_code', 'UNV')))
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
     * Simpan hasil Import Tim Dosen ke tabel MKWU / MKWF sesuai Nama MK dan Kelas.
     */
    public function importTimDosen(Request $request)
    {
        $request->validate([
            'category_code' => ['required', 'in:UNV,FST'],
            'file' => ['nullable', 'file', 'max:10240'],
            'verified_items' => ['nullable', 'string'],
        ]);

        $categoryCode = strtoupper(trim((string) $request->input('category_code', 'UNV')));
        $redirectRoute = $categoryCode === 'UNV' ? 'fakultas.mkwu' : 'fakultas.mkwf';
        $label = $categoryCode === 'UNV' ? 'MKWU' : 'MKWF';

        $items = [];
        if ($request->filled('verified_items')) {
            $decoded = json_decode($request->verified_items, true);
            if (is_array($decoded) && ! empty($decoded)) {
                $items = $decoded;
            }
        }

        if (empty($items) && $request->hasFile('file')) {
            $parsed = $this->parseTimDosenSpreadsheet($request->file('file')->getRealPath(), $categoryCode);
            $items = $parsed['items'] ?? [];
        }

        if (empty($items)) {
            return redirect()->route($redirectRoute)
                ->with('flash_error', 'Tidak ada baris data tim dosen yang valid untuk diimpor.');
        }

        $kategoriLabel = $categoryCode === 'UNV' ? 'MK Universitas' : 'MK Fakultas';
        $updatedCount = 0;
        $unmatchedCount = 0;

        foreach ($items as $item) {
            $detail = null;
            if (! empty($item['matched_detail_id'])) {
                $detail = MataKuliahDetail::where('id', (int) $item['matched_detail_id'])
                    ->where('kategori', $kategoriLabel)
                    ->first();
            }

            if (! $detail) {
                $namaMk = trim((string) ($item['nama_mk'] ?? ''));
                $kelas = strtoupper(trim((string) ($item['kelas'] ?? '')));
                $detail = $this->findDetailByNamaAndKelas($kategoriLabel, $namaMk, $kelas);
            }

            if (! $detail) {
                $unmatchedCount++;

                continue;
            }

            // Boleh kosong untuk ketua maupun anggota; jika diisi, cocokkan dengan Data Dosen
            $ketuaRaw = trim((string) ($item['dosen_ketua_raw'] ?? $item['dosen_ketua'] ?? ''));
            $ketuaId = $ketuaRaw !== '' ? (Dosen::findByCodeOrName($ketuaRaw)?->id ?? ($item['dosen_ketua_id'] ?? null)) : null;

            $anggota1Raw = trim((string) ($item['dosen_anggota_1_raw'] ?? $item['dosen_anggota_1'] ?? ''));
            $anggota1Id = $anggota1Raw !== '' ? (Dosen::findByCodeOrName($anggota1Raw)?->id ?? ($item['dosen_anggota_1_id'] ?? null)) : null;

            $anggota2Raw = trim((string) ($item['dosen_anggota_2_raw'] ?? $item['dosen_anggota_2'] ?? ''));
            $anggota2Id = $anggota2Raw !== '' ? (Dosen::findByCodeOrName($anggota2Raw)?->id ?? ($item['dosen_anggota_2_id'] ?? null)) : null;

            $anggota3Raw = trim((string) ($item['dosen_anggota_3_raw'] ?? $item['dosen_anggota_3'] ?? ''));
            $anggota3Id = $anggota3Raw !== '' ? (Dosen::findByCodeOrName($anggota3Raw)?->id ?? ($item['dosen_anggota_3_id'] ?? null)) : null;

            // Cegah duplikasi dosen yang sama pada ketua/anggota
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

        $msg = "Import Tim Dosen {$label} selesai: {$updatedCount} kelas mata kuliah diperbarui.";
        if ($unmatchedCount > 0) {
            $msg .= " ({$unmatchedCount} baris tidak cocok dengan Nama MK & Kelas yang ada.)";
        }

        return redirect()->route($redirectRoute)->with('flash_success', $msg);
    }

    /**
     * Cari MataKuliahDetail berdasarkan Nama MK dan Kelas dalam kategori tertentu.
     */
    protected function findDetailByNamaAndKelas(string $kategoriLabel, string $namaMk, string $kelas): ?MataKuliahDetail
    {
        if ($namaMk === '') {
            return null;
        }

        $candidates = MataKuliahDetail::where('kategori', $kategoriLabel)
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
     * Parse file spreadsheet Tim Dosen (nama_mk, kelas, dosen_ketua, dosen_anggota_1..3).
     *
     * @return array{items: list<array<string, mixed>>, summary: array{total: int, cocok: int, tidak_ditemukan: int}}
     */
    protected function parseTimDosenSpreadsheet(string $path, string $categoryCode): array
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

        $kategoriLabel = $categoryCode === 'UNV' ? 'MK Universitas' : 'MK Fakultas';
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

            $detail = $this->findDetailByNamaAndKelas($kategoriLabel, $namaMk, $kelas);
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
                    $catatan[] = "Anggota ".($a + 1)." '{$aRaw}' tidak ada di Data Dosen.";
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

    /**
     * Preview file import Excel dengan verifikasi kolom.
     */
    public function previewImport(Request $request, MataKuliahImportService $importer)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'category_code' => ['nullable', 'in:UNV,FST'],
        ]);

        $extension = strtolower($request->file('file')->getClientOriginalExtension());
        if (! in_array($extension, ['xlsx', 'xls', 'csv', 'ods', 'txt'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Format file tidak didukung. Harap gunakan file .xlsx, .xls, .csv, atau .ods.',
            ], 422);
        }

        try {
            $categoryCode = strtoupper(trim((string) $request->input('category_code', 'UNV')));
            $defaults = [
                'prodi' => $categoryCode === 'UNV' ? 'Universitas' : 'Fakultas',
                'tipe' => 'Wajib',
            ];
            $path = $request->file('file')->getRealPath();
            $data = $importer->preview($path, $defaults);

            // Filter agar Fakultas HANYA mengimpor MKWU (UNV) atau MKWF (FST)
            if (! empty($data['items'])) {
                if ($categoryCode === 'UNV') {
                    $data['items'] = array_values(array_filter($data['items'], function ($it) {
                        $code = strtoupper(trim((string) ($it['kode_mk'] ?? '')));
                        $prodi = strtolower(trim((string) ($it['prodi'] ?? '')));

                        return str_starts_with($code, 'UNV') || str_contains($prodi, 'universitas');
                    }));
                } elseif ($categoryCode === 'FST') {
                    $data['items'] = array_values(array_filter($data['items'], function ($it) {
                        $code = strtoupper(trim((string) ($it['kode_mk'] ?? '')));
                        $prodi = strtolower(trim((string) ($it['prodi'] ?? '')));

                        return str_starts_with($code, 'FST') || str_contains($prodi, 'fakultas');
                    }));
                }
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
     * Simpan hasil import MKWU atau MKWF dari Excel / verified preview.
     */
    public function import(Request $request, MataKuliahImportService $importer)
    {
        $facultyId = $this->getFacultyId();

        $request->validate([
            'category_code' => 'required|in:UNV,FST',
            'file' => 'nullable|file|max:10240',
            'verified_items' => 'nullable|string',
            'redirect_to' => 'nullable|string',
        ]);

        $categoryCode = $request->category_code;
        $category = CourseCategory::where('code', $categoryCode)->firstOrFail();

        $items = [];
        if ($request->filled('verified_items')) {
            $decoded = json_decode($request->verified_items, true);
            if (is_array($decoded) && ! empty($decoded)) {
                $items = $decoded;
            }
        }

        if (empty($items) && $request->hasFile('file')) {
            $path = $request->file('file')->getRealPath();
            $defaults = [
                'prodi' => $categoryCode === 'UNV' ? 'Universitas' : 'Fakultas',
                'tipe' => 'Wajib',
            ];
            $analysis = $importer->preview($path, $defaults);
            $items = $analysis['items'] ?? [];
        }

        // Filter ketat: Fakultas HANYA mengelola MKWU (UNV) atau MKWF (FST)
        if ($categoryCode === 'UNV') {
            $items = array_values(array_filter($items, function ($it) {
                $code = strtoupper(trim((string) ($it['kode_mk'] ?? '')));
                $prodi = strtolower(trim((string) ($it['prodi'] ?? '')));

                return str_starts_with($code, 'UNV') || str_contains($prodi, 'universitas');
            }));
        } elseif ($categoryCode === 'FST') {
            $items = array_values(array_filter($items, function ($it) {
                $code = strtoupper(trim((string) ($it['kode_mk'] ?? '')));
                $prodi = strtolower(trim((string) ($it['prodi'] ?? '')));

                return str_starts_with($code, 'FST') || str_contains($prodi, 'fakultas');
            }));
        }

        if (empty($items)) {
            $redirect = $request->input('redirect_to') === 'penjadwalan'
                ? 'fakultas.penjadwalan'
                : ($categoryCode === 'UNV' ? 'fakultas.mkwu' : 'fakultas.mkwf');

            return redirect()->route($redirect)->with('flash_error', 'Tidak ada data mata kuliah yang sesuai dengan kategori ini.');
        }

        $importedCount = 0;
        foreach ($items as $item) {
            $rawKode = trim((string) ($item['kode_mk'] ?? ''));
            $rawNama = trim((string) ($item['nama_mk'] ?? ''));
            if ($rawKode === '' || $rawNama === '') {
                continue;
            }

            $codeUpper = strtoupper($rawKode);
            $sks = max(1, min(6, (int) ($item['sks'] ?? 2)));
            $semester = max(1, min(8, (int) ($item['semester'] ?? 1)));

            $jenisPraktikum = trim((string) ($item['jenis_praktikum'] ?? '')) ?: null;
            $isLab = (! empty($item['butuh_lab']) && in_array(strtolower((string) $item['butuh_lab']), ['1', 'ya', 'true', 'lab'], true))
                || $jenisPraktikum !== null;
            $type = ($item['type'] ?? '') === 'PRACTICUM' || $isLab ? 'PRACTICUM' : 'THEORY';

            $kategoriLabel = $categoryCode === 'UNV' ? 'MK Universitas' : 'MK Fakultas';
            $pemilikLabel = $categoryCode === 'UNV' ? 'Universitas' : 'Fakultas';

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

            $dosenKetuaId = isset($item['dosen_ketua']) ? Dosen::findByCodeOrName((string) $item['dosen_ketua'])?->id : null;
            $dosenAnggotaId = isset($item['dosen_anggota']) ? Dosen::findByCodeOrName((string) $item['dosen_anggota'])?->id : null;

            $detailPayload = [
                'course_category_id' => $category->id,
                'nama_mk' => $rawNama,
                'sks' => $sks,
                'semester' => $semester,
                'kelas' => $kelasRaw,
                'tipe' => 'Wajib',
                'kategori' => $kategoriLabel,
                'prodi' => $pemilikLabel,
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

            Course::updateOrCreate(
                [
                    'faculty_id' => $facultyId,
                    'kode_mk' => $codeUpper,
                ],
                $detailPayload
            );

            $importedCount++;
        }

        $label = $categoryCode === 'UNV' ? 'MKWU' : 'MKWF';
        $redirectTo = $request->input('redirect_to');
        if ($redirectTo === 'penjadwalan') {
            return redirect()->route('fakultas.penjadwalan')->with('flash_success', "Berhasil mengimpor {$importedCount} data {$label}!");
        }

        $redirectRoute = $categoryCode === 'UNV' ? 'fakultas.mkwu' : 'fakultas.mkwf';

        return redirect()->route($redirectRoute)->with('flash_success', "Berhasil mengimpor {$importedCount} data {$label}!");
    }

    /**
     * Pastikan seluruh Course aktif milik Fakultas (MKWU/MKWF) tersedia di mata_kuliah_details untuk penjadwalan.
     */
    private function syncFacultyCoursesToDetails(int $facultyId): void
    {
        $courses = Course::with('category')
            ->where('faculty_id', $facultyId)
            ->where('status', 'ACTIVE')
            ->get();

        foreach ($courses as $course) {
            $catCode = strtoupper((string) ($course->category?->code ?? ''));
            $kategoriLabel = $catCode === 'UNV' ? 'MK Universitas' : 'MK Fakultas';
            $pemilikLabel = $catCode === 'UNV' ? 'Universitas' : 'Fakultas';
            $codeUpper = strtoupper(trim((string) $course->code));

            if (MataKuliahDetail::where('kode_mk', $codeUpper)->exists()) {
                continue;
            }

            $masterMk = MataKuliah::firstOrCreate(
                ['kode' => $codeUpper],
                [
                    'nama' => $course->name,
                    'sks' => $course->sks,
                    'semester' => $course->semester,
                    'tipe' => 'Fakultas',
                    'kategori' => $kategoriLabel,
                    'pemilik' => $pemilikLabel,
                    'level_id' => 1,
                ]
            );

            MataKuliahDetail::create([
                'master_mk_id' => $masterMk->id,
                'kode_mk' => $codeUpper,
                'nama_mk' => $course->name,
                'sks' => $course->sks,
                'semester' => $course->semester,
                'tipe' => 'Wajib',
                'kategori' => $kategoriLabel,
                'prodi' => $pemilikLabel,
                'butuh_lab' => $course->type === 'PRACTICUM',
                'is_active' => true,
                'status_tawar' => true,
                'jumlah_kelas' => 1,
                'kapasitas_per_kelas' => 40,
            ]);
        }
    }

    /**
     * Pastikan mata kuliah atau jadwal berada dalam lingkup Fakultas/Universitas (bukan MK khusus Prodi).
     */
    private function ensureScheduleIsFacultyScope(?MataKuliahDetail $mk): void
    {
        if (! $mk) {
            abort(403, 'Akses ditolak: Mata kuliah tidak ditemukan dalam scope Fakultas.');
        }

        $kodeUpper = strtoupper(trim((string) $mk->kode_mk));
        $prodiLower = strtolower(trim((string) ($mk->prodi ?? '')));
        $isShared = in_array($mk->kategori, ['MK Universitas', 'MK Fakultas'], true)
            || str_starts_with($kodeUpper, 'UNV')
            || str_starts_with($kodeUpper, 'FST')
            || str_contains($prodiLower, 'universitas')
            || str_contains($prodiLower, 'fakultas');

        if (! $isShared) {
            abort(403, 'Akses ditolak: Akun Fakultas hanya dapat mengelola jadwal MKWU dan MKWF.');
        }
    }

    /**
     * Tampilan Penjadwalan Kuliah Fakultas (MKWU & MKWF).
     */
    public function penjadwalanIndex(Request $request)
    {
        $facultyId = $this->getFacultyId();
        $this->syncFacultyCoursesToDetails($facultyId);
        $faculty = Fakultas::find($facultyId);

        // Ambil data ruangan aktif Fakultas:
        // 1. Auditorium / Aula (utama Fakultas)
        // 2. Ruangan Kelas HANYA yang sudah diklaim oleh Fakultas (prodi = 'Fakultas' dan tidak dimiliki Prodi)
        // Laboratorium tidak diperlukan pada penjadwalan Fakultas.
        $claimedByProdiIds = StudyProgramRoom::query()
            ->pluck('room_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $auditoriumRooms = Ruangan::where('is_active', true)
            ->where(function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId)
                    ->orWhereNull('faculty_id');
            })
            ->whereIn('tipe', ['Aula', 'Auditorium'])
            ->orderBy('nama')
            ->get();

        $regularRooms = Ruangan::where('is_active', true)
            ->where(function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId)
                    ->orWhereNull('faculty_id');
            })
            ->where('tipe', 'Ruang Kelas')
            ->orderBy('nama')
            ->get()
            ->filter(fn ($r) => strtolower(trim((string) $r->prodi)) === 'fakultas' && ! in_array((int) $r->id, $claimedByProdiIds, true))
            ->values();

        $allRooms = $auditoriumRooms->concat($regularRooms)->values();
        $rooms = $allRooms;
        $dosens = Dosen::where('is_active', true)->orderBy('nama')->get();

        // Kumpulkan kelas yang sudah memiliki jadwal aktif per MK agar MK paralel tetap tampil jika masih ada kelas belum terjadwal
        $scheduledClassesByMk = Jadwal::where('is_active', true)
            ->whereHas('rombel')
            ->with('rombel:id,mata_kuliah_detail_id,kelas,kode_rombel')
            ->get()
            ->groupBy(fn ($j) => $j->rombel?->mata_kuliah_detail_id)
            ->map(function ($group) {
                return $group->map(function ($j) {
                    $kls = strtoupper(trim((string) ($j->rombel?->kelas ?? '')));
                    if ($kls === '' && preg_match('/-([A-Z])$/i', (string) ($j->rombel?->kode_rombel ?? ''), $m)) {
                        $kls = strtoupper($m[1]);
                    }

                    return $kls ?: 'A';
                })->unique()->values()->all();
            });

        // Ambil mata kuliah MKWU & MKWF yang masih memiliki kelas BELUM terjadwal untuk input manual
        $availableCourses = MataKuliahDetail::with(['dosenKetua', 'dosenAnggota', 'dosenAnggota2', 'dosenAnggota3'])
            ->where(function ($q) {
                $q->whereIn('kategori', ['MK Universitas', 'MK Fakultas'])
                    ->orWhere('kode_mk', 'like', 'UNV%')
                    ->orWhere('kode_mk', 'like', 'FST%')
                    ->orWhere('prodi', 'like', '%Universitas%')
                    ->orWhere('prodi', 'like', '%Fakultas%');
            })
            ->where('is_active', true)
            ->orderBy('semester')
            ->orderBy('kode_mk')
            ->get()
            ->filter(function (MataKuliahDetail $mk) use ($scheduledClassesByMk) {
                $scheduled = $scheduledClassesByMk->get($mk->id, []);
                if (empty($scheduled)) {
                    return true;
                }

                $definedParts = array_values(array_filter(array_map('trim', explode(',', strtoupper((string) ($mk->kelas ?? ''))))));
                if (empty($definedParts)) {
                    $jumlah = max(1, (int) ($mk->jumlah_kelas ?? 1));
                    $definedParts = array_slice(range('A', 'Z'), 0, $jumlah);
                }

                return count(array_diff($definedParts, $scheduled)) > 0;
            })
            ->values();

        // Ambil jadwal khusus MKWU (UNV) dan MKWF (FST)
        $jadwalQuery = Jadwal::with(['rombel.mataKuliah', 'ruangan', 'dosen', 'dosenAnggota1', 'dosenAnggota2', 'dosenAnggota3'])
            ->where('is_active', true)
            ->whereHas('rombel.mataKuliah', function ($q) {
                $q->whereIn('kategori', ['MK Universitas', 'MK Fakultas'])
                    ->orWhere('kode_mk', 'like', 'UNV%')
                    ->orWhere('kode_mk', 'like', 'FST%')
                    ->orWhere('prodi', 'like', '%Universitas%')
                    ->orWhere('prodi', 'like', '%Fakultas%');
            });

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

        if ($request->filled('kategori')) {
            if ($request->kategori === 'UNV') {
                $jadwalQuery->whereHas('rombel.mataKuliah', function ($q) {
                    $q->where('kategori', 'MK Universitas')
                        ->orWhere('kode_mk', 'like', 'UNV%')
                        ->orWhere('prodi', 'like', '%Universitas%');
                });
            } elseif ($request->kategori === 'FST') {
                $jadwalQuery->whereHas('rombel.mataKuliah', function ($q) {
                    $q->where('kategori', 'MK Fakultas')
                        ->orWhere('kode_mk', 'like', 'FST%')
                        ->orWhere('prodi', 'like', '%Fakultas%');
                });
            }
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

        // Hitung statistik
        $totalJadwal = $jadwals->count();
        $totalSks = $jadwals->sum(fn ($j) => $j->rombel->mataKuliah->sks ?? 0);
        $totalMkwu = $jadwals->filter(fn ($j) => str_starts_with($j->rombel->mataKuliah->kode_mk ?? '', 'UNV') || ($j->rombel->mataKuliah->kategori ?? '') === 'MK Universitas')->count();
        $totalMkwf = $jadwals->filter(fn ($j) => str_starts_with($j->rombel->mataKuliah->kode_mk ?? '', 'FST') || ($j->rombel->mataKuliah->kategori ?? '') === 'MK Fakultas')->count();
        $totalManual = $jadwals->filter(fn ($j) => (bool) $j->is_manual)->count();
        $totalOtomatis = $jadwals->filter(fn ($j) => ! $j->is_manual)->count();

        // Ambil info total MK aktif Fakultas
        $mkwuCount = Course::where('faculty_id', $facultyId)->whereHas('category', fn ($q) => $q->where('code', 'UNV'))->where('is_active', true)->count();
        $mkwfCount = Course::where('faculty_id', $facultyId)->whereHas('category', fn ($q) => $q->where('code', 'FST'))->where('is_active', true)->count();

        $defaultTahun = date('Y').'/'.(date('Y') + 1);
        $jadwalMeta = cache()->get("fakultas_jadwal_meta_{$facultyId}", [
            'tahun_ajaran' => $defaultTahun,
            'semester_mode' => 'ganjil',
            'periode_label' => 'Ganjil',
            'judul' => "{$defaultTahun} Ganjil",
        ]);

        $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        if ($jadwals->contains(fn ($j) => $j->hari === 'Sabtu')) {
            $hariList[] = 'Sabtu';
        }
        if ($request->filled('hari') && in_array($request->hari, $hariList, true)) {
            $hariList = [$request->hari];
        }
        $jadwalsPerHari = $jadwals->groupBy('hari');
        $jadwalsPerSemester = $jadwals
            ->groupBy(fn ($j) => (int) ($j->rombel->mataKuliah->semester ?? 1))
            ->sortKeys();

        $generateReport = cache()->get("fakultas_jadwal_report_{$facultyId}");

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

        return view('fakultas.penjadwalan', compact(
            'faculty',
            'rooms',
            'allRooms',
            'auditoriumRooms',
            'regularRooms',
            'dosens',
            'availableCourses',
            'occupiedScheduleSlots',
            'jadwals',
            'jadwalsPerHari',
            'jadwalsPerSemester',
            'hariList',
            'jadwalMeta',
            'generateReport',
            'totalJadwal',
            'totalSks',
            'totalMkwu',
            'totalMkwf',
            'totalManual',
            'totalOtomatis',
            'mkwuCount',
            'mkwfCount'
        ));
    }

    /**
     * Helper untuk menyelesaikan ID dosen dari pilihan dropdown atau pembuatan dosen baru langsung.
     */
    private function resolveDosenId(?string $id, ?string $newName): ?int
    {
        if (! empty($newName)) {
            $nama = trim($newName);
            if ($nama !== '') {
                $d = Dosen::firstOrCreate(
                    ['nama' => $nama],
                    [
                        'inisial' => Dosen::generateInisialFromName($nama),
                        'jabatan' => 'Ketua & Anggota',
                        'prodi' => 'Fakultas',
                        'is_active' => true,
                    ]
                );

                return (int) $d->id;
            }
        }

        return ! empty($id) ? (int) $id : null;
    }

    /**
     * Simpan Input Jadwal Manual oleh Akun Fakultas (MKWU / MKWF).
     */
    public function storeManualJadwal(Request $request)
    {
        $this->getFacultyId();

        $validated = $request->validate([
            'mata_kuliah_detail_id' => 'required|exists:mata_kuliah,id',
            'kelas' => 'nullable|string|max:10',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'ruangan_id' => 'nullable|exists:ruangan,id',
            'dosen_id' => 'nullable|exists:dosens,id',
            'nama_dosen_baru' => 'nullable|string|max:150',
            'dosen_anggota_1_id' => 'nullable|exists:dosens,id',
            'nama_dosen_anggota_1_baru' => 'nullable|string|max:150',
            'dosen_anggota_2_id' => 'nullable|exists:dosens,id',
            'nama_dosen_anggota_2_baru' => 'nullable|string|max:150',
            'dosen_anggota_3_id' => 'nullable|exists:dosens,id',
            'nama_dosen_anggota_3_baru' => 'nullable|string|max:150',
            'kapasitas' => 'nullable|integer|min:1|max:500',
        ], [
            'mata_kuliah_detail_id.required' => 'Pilih mata kuliah terlebih dahulu.',
            'mata_kuliah_detail_id.exists' => 'Mata kuliah tidak valid.',
            'hari.required' => 'Pilih hari perkuliahan.',
            'jam_mulai.required' => 'Jam mulai perkuliahan wajib diisi.',
            'jam_selesai.required' => 'Jam selesai perkuliahan wajib diisi.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'ruangan_id.exists' => 'Ruangan tidak valid.',
            'dosen_id.exists' => 'Dosen Ketua tidak valid.',
        ]);

        $facultyId = $this->getFacultyId();
        $mk = MataKuliahDetail::findOrFail($validated['mata_kuliah_detail_id']);
        $this->assertFakultasCourse($mk, $facultyId);

        $dosenKetuaId = ($request->has('dosen_id') || $request->filled('nama_dosen_baru'))
            ? $this->resolveDosenId($validated['dosen_id'] ?? null, $request->input('nama_dosen_baru'))
            : $mk->dosen_ketua_id;
        $dosenAnggota1Id = ($request->has('dosen_anggota_1_id') || $request->filled('nama_dosen_anggota_1_baru'))
            ? $this->resolveDosenId($validated['dosen_anggota_1_id'] ?? null, $request->input('nama_dosen_anggota_1_baru'))
            : $mk->dosen_anggota_id;
        $dosenAnggota2Id = ($request->has('dosen_anggota_2_id') || $request->filled('nama_dosen_anggota_2_baru'))
            ? $this->resolveDosenId($validated['dosen_anggota_2_id'] ?? null, $request->input('nama_dosen_anggota_2_baru'))
            : $mk->dosen_anggota_2_id;
        $dosenAnggota3Id = ($request->has('dosen_anggota_3_id') || $request->filled('nama_dosen_anggota_3_baru'))
            ? $this->resolveDosenId($validated['dosen_anggota_3_id'] ?? null, $request->input('nama_dosen_anggota_3_baru'))
            : $mk->dosen_anggota_3_id;

        // Proteksi Sholat Jumat (11:50 - 12:50)
        $mulaiMenit = $this->timeToMinutes($validated['jam_mulai']);
        $selesaiMenit = $this->timeToMinutes($validated['jam_selesai']);
        if ($validated['hari'] === 'Jumat' && $mulaiMenit < 770 && $selesaiMenit > 710) {
            return back()->withInput()->with('flash_error', 'Jadwal hari Jumat tidak boleh bertabrakan dengan waktu Sholat Jumat (11:50 - 12:50).');
        }

        // Cek bentrok Ruangan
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

        // Cek bentrok Dosen pada seluruh tim dosen (Ketua & Anggota)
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

<<<<<<< HEAD
        $mk = MataKuliahDetail::findOrFail($validated['mata_kuliah_detail_id']);
        $this->ensureScheduleIsFacultyScope($mk);

        $kelas = strtoupper(trim($validated['kelas']));
=======
        $defaultKelas = 'A';
        if (! empty($mk->kelas)) {
            $parts = array_values(array_filter(array_map('trim', explode(',', strtoupper($mk->kelas)))));
            if (! empty($parts)) {
                // Pilih kelas pertama dari MK yang belum memiliki jadwal aktif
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
>>>>>>> f6f968c (Update project)

        // Cek apakah kelas yang sama untuk MK ini sudah ada jadwalnya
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

        // Tentukan nomor rombel berikutnya yang belum terpakai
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

        $facultyId = $this->getFacultyId();
        $reportKey = "fakultas_jadwal_report_{$facultyId}";
        $existingReport = cache()->get($reportKey);
        if (is_array($existingReport) && ! empty($existingReport['kegagalan'])) {
            $remaining = array_values(array_filter(
                $existingReport['kegagalan'],
                fn ($item) => ($item['kode_mk'] ?? '') !== $mk->kode_mk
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

        return redirect()->route('fakultas.penjadwalan')->with('flash_success', "Jadwal manual {$mk->kode_mk} ({$mk->nama_mk} - Kelas {$kelas}) berhasil disimpan dan akan dipertahankan saat generate otomatis!");
    }

    /**
     * Update/Edit Jadwal Kuliah Spesifik (Mengubah jadwal otomatis/manual menjadi manual tersimpan).
     */
    public function updateJadwal(Request $request, Jadwal $jadwal)
    {
<<<<<<< HEAD
        $this->getFacultyId();
        $this->ensureScheduleIsFacultyScope($jadwal->rombel?->mataKuliah);
=======
        $facultyId = $this->getFacultyId();
        $jadwal->load('rombel.mataKuliah');
        $this->assertFakultasCourse($jadwal->rombel?->mataKuliah, $facultyId);
>>>>>>> f6f968c (Update project)

        $validated = $request->validate([
            'kelas' => 'nullable|string|max:10',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'ruangan_id' => 'nullable|exists:ruangan,id',
            'dosen_id' => 'nullable|exists:dosens,id',
            'nama_dosen_baru' => 'nullable|string|max:150',
            'dosen_anggota_1_id' => 'nullable|exists:dosens,id',
            'nama_dosen_anggota_1_baru' => 'nullable|string|max:150',
            'dosen_anggota_2_id' => 'nullable|exists:dosens,id',
            'nama_dosen_anggota_2_baru' => 'nullable|string|max:150',
            'dosen_anggota_3_id' => 'nullable|exists:dosens,id',
            'nama_dosen_anggota_3_baru' => 'nullable|string|max:150',
            'kapasitas' => 'nullable|integer|min:1|max:500',
        ], [
            'hari.required' => 'Pilih hari perkuliahan.',
            'jam_mulai.required' => 'Jam mulai perkuliahan wajib diisi.',
            'jam_selesai.required' => 'Jam selesai perkuliahan wajib diisi.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'ruangan_id.exists' => 'Ruangan tidak valid.',
            'dosen_id.exists' => 'Dosen Ketua tidak valid.',
        ]);

        $dosenKetuaId = ($request->has('dosen_id') || $request->filled('nama_dosen_baru'))
            ? $this->resolveDosenId($validated['dosen_id'] ?? null, $request->input('nama_dosen_baru'))
            : $jadwal->dosen_id;
        $dosenAnggota1Id = ($request->has('dosen_anggota_1_id') || $request->filled('nama_dosen_anggota_1_baru'))
            ? $this->resolveDosenId($validated['dosen_anggota_1_id'] ?? null, $request->input('nama_dosen_anggota_1_baru'))
            : $jadwal->dosen_anggota_1_id;
        $dosenAnggota2Id = ($request->has('dosen_anggota_2_id') || $request->filled('nama_dosen_anggota_2_baru'))
            ? $this->resolveDosenId($validated['dosen_anggota_2_id'] ?? null, $request->input('nama_dosen_anggota_2_baru'))
            : $jadwal->dosen_anggota_2_id;
        $dosenAnggota3Id = ($request->has('dosen_anggota_3_id') || $request->filled('nama_dosen_anggota_3_baru'))
            ? $this->resolveDosenId($validated['dosen_anggota_3_id'] ?? null, $request->input('nama_dosen_anggota_3_baru'))
            : $jadwal->dosen_anggota_3_id;

        // Proteksi Sholat Jumat (11:50 - 12:50)
        $mulaiMenit = $this->timeToMinutes($validated['jam_mulai']);
        $selesaiMenit = $this->timeToMinutes($validated['jam_selesai']);
        if ($validated['hari'] === 'Jumat' && $mulaiMenit < 770 && $selesaiMenit > 710) {
            return back()->withInput()->with('flash_error', 'Jadwal hari Jumat tidak boleh bertabrakan dengan waktu Sholat Jumat (11:50 - 12:50).');
        }

        // Cek bentrok Ruangan (kecuali jadwal saat ini)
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

        // Cek bentrok Dosen pada seluruh tim dosen (Ketua & Anggota) kecuali jadwal saat ini
        $allDosenToCheck = array_unique(array_filter([
            $dosenKetuaId,
            $dosenAnggota1Id,
            $dosenAnggota2Id,
            $dosenAnggota3Id,
        ]));

        foreach ($allDosenToCheck as $dId) {
            $dosenConflict = Jadwal::with(['rombel.mataKuliah', 'dosen'])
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
        $kelas = strtoupper(trim((string) ($validated['kelas'] ?? ''))) ?: ($rombel?->kelas ?? 'A');

        if ($rombel) {
            $mk = $rombel->mataKuliah;
            $kodeRombel = ($mk?->kode_mk ?? 'MK').'-'.$kelas;

            $rombel->update([
                'kelas' => $kelas,
                'kode_rombel' => $kodeRombel,
                'kapasitas' => $validated['kapasitas'] ?? $rombel->kapasitas ?? 40,
                'ruangan_id' => $validated['ruangan_id'] ?? null,
                'hari' => $validated['hari'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
                'dosen_pengampu_id' => $dosenKetuaId,
                'dosen_anggota_1_id' => $dosenAnggota1Id,
                'dosen_anggota_2_id' => $dosenAnggota2Id,
                'dosen_anggota_3_id' => $dosenAnggota3Id,
                'peran_dosen' => 'Ketua',
                'is_manual' => true, // Ditandai manual agar tidak terhapus saat auto-generate
            ]);
        }

        $jadwal->update([
            'ruangan_id' => $validated['ruangan_id'] ?? null,
            'dosen_id' => $dosenKetuaId,
            'dosen_anggota_1_id' => $dosenAnggota1Id,
            'dosen_anggota_2_id' => $dosenAnggota2Id,
            'dosen_anggota_3_id' => $dosenAnggota3Id,
            'hari' => $validated['hari'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'is_manual' => true, // Menjadi manual agar aman dari reset saat generate otomatis!
        ]);

        $mkKode = $jadwal->rombel?->mataKuliah?->kode_mk ?? 'Mata Kuliah';

        return redirect()->route('fakultas.penjadwalan')->with('flash_success', "Jadwal {$mkKode} (Kelas {$kelas}) berhasil diperbarui dan ditandai sebagai manual (aman dari reset saat generate otomatis)!");
    }

    /**
     * Hapus satu jadwal secara spesifik (manual / otomatis).
     */
    public function destroySingleJadwal(Jadwal $jadwal)
    {
<<<<<<< HEAD
        $this->getFacultyId();
        $this->ensureScheduleIsFacultyScope($jadwal->rombel?->mataKuliah);
=======
        $facultyId = $this->getFacultyId();
        $jadwal->load('rombel.mataKuliah');
        $this->assertFakultasCourse($jadwal->rombel?->mataKuliah, $facultyId);
>>>>>>> f6f968c (Update project)

        $mkCode = $jadwal->rombel?->mataKuliah?->kode_mk ?? 'Jadwal';
        $isManual = (bool) $jadwal->is_manual;
        $rombel = $jadwal->rombel;

        $jadwal->delete();
        if ($rombel && $rombel->jadwals()->count() === 0) {
            $rombel->delete();
        }

        $tipeLabel = $isManual ? 'manual' : 'otomatis';

        return redirect()->route('fakultas.penjadwalan')->with('flash_success', "Jadwal {$tipeLabel} {$mkCode} berhasil dihapus.");
    }

    /**
     * Generate Jadwal Otomatis untuk MKWU dan MKWF.
     */
    public function generateJadwal(Request $request, SchedulerService $scheduler)
    {
        $facultyId = $this->getFacultyId();
        $this->syncFacultyCoursesToDetails($facultyId);

        $request->validate([
            'tahun_ajaran' => 'required|string|max:30',
            'semester_mode' => 'required|in:ganjil,genap',
            'target_mk' => 'required|in:all,UNV,FST',
            'hari' => 'nullable|array',
            'hari.*' => 'string|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'nullable|array',
            'jam_mulai.*' => 'string',
        ], [
            'tahun_ajaran.required' => 'Tahun pelajaran wajib diisi sebelum generate jadwal!',
            'semester_mode.in' => 'Periode semester hanya dapat memilih Ganjil (1, 3, 5, 7) atau Genap (2, 4, 6, 8).',
        ]);

        $facultyId = $this->getFacultyId();
        $mode = $request->semester_mode;
        $semesters = $mode === 'ganjil' ? [1, 3, 5, 7] : [2, 4, 6, 8];
        $periodeLabel = $mode === 'ganjil' ? 'Ganjil' : 'Genap';
        $tahunAjaran = trim((string) $request->input('tahun_ajaran'));
        $judulPeriode = "{$tahunAjaran} {$periodeLabel}";

        cache()->forever("fakultas_jadwal_meta_{$facultyId}", [
            'tahun_ajaran' => $tahunAjaran,
            'semester_mode' => $mode,
            'periode_label' => $periodeLabel,
            'judul' => $judulPeriode,
        ]);

        $target = $request->target_mk;
        $prodiFilter = match ($target) {
            'UNV' => 'universitas',
            'FST' => 'fakultas',
            default => 'fakultas_all',
        };

        $options = [
            'hari' => $request->hari ?: ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
            'jam_mulai' => $request->jam_mulai ?: ['07:30', '10:00', '13:00', '14:50', '15:30'],
        ];

        $totalTerjadwal = 0;
        $messages = [];
        $allKegagalan = [];

        foreach ($semesters as $sem) {
            $hasil = $scheduler->generate($sem, $prodiFilter, $options);
            $totalTerjadwal += $hasil['jumlah_jadwal'] ?? ($hasil['terjadwal'] ?? 0);
            if (! empty($hasil['catatan'])) {
                $messages[] = "Semester {$sem}: {$hasil['catatan']}";
            }
            foreach ($hasil['kegagalan'] ?? [] as $gagal) {
                $allKegagalan[] = $gagal;
            }
        }

        // Optimasi lintas semester: rapatkan jadwal pada hari yang sama untuk Dosen Ketua yang sama
        if (count($semesters) > 1) {
            $scheduler->optimasiKedekatanDosenKetuaLintasSemester($semesters, $prodiFilter, $options);
        }

        $allDilewati = [];
        $mkQuerySkipped = MataKuliahDetail::where('is_active', true)->whereIn('semester', $semesters);
        $scheduler->applyProdiFilter($mkQuerySkipped, $prodiFilter);
        foreach ($mkQuerySkipped->orderBy('semester')->orderBy('kode_mk')->get() as $mkRow) {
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

        $ringkasanAlasan = [];
        foreach ($allKegagalan as $gagal) {
            $kat = $gagal['kategori_alasan'] ?? 'Gagal Terjadwal';
            $ringkasanAlasan[$kat] = ($ringkasanAlasan[$kat] ?? 0) + 1;
        }

        cache()->forever("fakultas_jadwal_report_{$facultyId}", [
            'generated_at' => now()->format('d M Y, H:i'),
            'judul_periode' => $judulPeriode,
            'semesters' => $semesters,
            'total_terjadwal' => $totalTerjadwal,
            'total_gagal' => count($allKegagalan),
            'total_dilewati' => count($allDilewati),
            'kegagalan' => $allKegagalan,
            'dilewati' => $allDilewati,
            'ringkasan_alasan' => $ringkasanAlasan,
        ]);

        $labelTarget = match ($target) {
            'UNV' => 'MKWU (Universitas)',
            'FST' => 'MKWF (Fakultas)',
            default => 'MKWU & MKWF',
        };

        $flashMessage = "Penjadwalan {$labelTarget} ({$judulPeriode}) berhasil di-generate! {$totalTerjadwal} kelas aktif terjadwal (termasuk jadwal manual yang dipertahankan).";
        if (! empty($allKegagalan)) {
            $flashMessage .= ' Terdapat '.count($allKegagalan).' MK belum ter-generate — lihat detail alasannya di tab Log.';
        } elseif (! empty($messages)) {
            $flashMessage .= ' Catatan: '.implode('; ', array_slice($messages, 0, 3));
        }

        return redirect()->route('fakultas.penjadwalan')->with('flash_success', $flashMessage);
    }

    /**
     * Hapus semua jadwal MK Fakultas dan MK Universitas.
     */
    public function destroyJadwalFakultas(Request $request)
    {
        $idsMk = MataKuliahDetail::where(function ($q) {
            $q->whereIn('kategori', ['MK Universitas', 'MK Fakultas'])
                ->orWhere('kode_mk', 'like', 'UNV%')
                ->orWhere('kode_mk', 'like', 'FST%')
                ->orWhere('prodi', 'like', '%Universitas%')
                ->orWhere('prodi', 'like', '%Fakultas%');
        })->pluck('id');

        $count = 0;
        if ($idsMk->isNotEmpty()) {
            $idsRombel = Rombel::whereIn('mata_kuliah_detail_id', $idsMk)->pluck('id');
            $includeManual = $request->boolean('include_manual', false);

            $queryJadwal = Jadwal::whereIn('rombel_id', $idsRombel);
            if (! $includeManual) {
                $queryJadwal->where('is_manual', false);
            }
            $count = $queryJadwal->count();
            $queryJadwal->delete();

            $queryRombel = Rombel::whereIn('mata_kuliah_detail_id', $idsMk)->whereDoesntHave('jadwals');
            if (! $includeManual) {
                $queryRombel->where('is_manual', false);
            }
            $queryRombel->delete();
        }

        $facultyId = $this->getFacultyId();
        cache()->forget("fakultas_jadwal_report_{$facultyId}");

        $info = $request->boolean('include_manual', false)
            ? "Berhasil menghapus seluruh ({$count}) jadwal MK Fakultas & Universitas."
            : "Berhasil mereset {$count} jadwal otomatis. Jadwal manual tetap dipertahankan aman.";

        return redirect()->route('fakultas.penjadwalan')->with('flash_success', $info);
    }

    private function timeToMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }
}
