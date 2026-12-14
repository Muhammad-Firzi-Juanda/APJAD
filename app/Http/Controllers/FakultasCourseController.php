<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Laboratory;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\Ruangan;
use App\Models\StudyProgramRoom;
use App\Services\SchedulerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
            'is_lintas_prodi' => 'nullable|boolean',
            'prodi_id' => 'nullable|integer|exists:prodi,id',
            'prodi_single_quota' => 'nullable|integer|min:1|max:500',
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

        if ($request->has('is_lintas_prodi')) {
            if ($request->boolean('is_lintas_prodi')) {
                if (count($prodiQuotas ?? []) < 2) {
                    return back()->withInput()->with(
                        'flash_error',
                        'Mata kuliah Lintas Prodi wajib memilih minimal 2 Program Studi beserta kuota masing-masing Prodi.'
                    );
                }
            } elseif (count($prodiQuotas ?? []) > 1) {
                return back()->withInput()->with(
                    'flash_error',
                    'Mata kuliah Non-Lintas Prodi hanya dapat dipilih untuk maksimal 1 Program Studi.'
                );
            }
        }

        $kapasitasPerKelas = $request->filled('kapasitas_per_kelas')
            ? (int) $validated['kapasitas_per_kelas']
            : (! empty($prodiQuotas) ? array_sum(array_column($prodiQuotas, 'kuota')) : 40);

        if (! empty($prodiQuotas)) {
            $totalProdiKuota = array_sum(array_column($prodiQuotas, 'kuota'));
            if ($kapasitasPerKelas < $totalProdiKuota) {
                return back()->withInput()->with('flash_error', "Total pembagian kuota Prodi ({$totalProdiKuota} kursi) melebihi kuota Auditorium/Ruangan ({$kapasitasPerKelas} kursi).");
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
            'is_lintas_prodi' => 'nullable|boolean',
            'prodi_id' => 'nullable|integer|exists:prodi,id',
            'prodi_single_quota' => 'nullable|integer|min:1|max:500',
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

        $wasLintasProdi = $course->is_gabungan_prodi;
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

        if (! $wasLintasProdi) {
            if (($request->has('is_lintas_prodi') && $request->boolean('is_lintas_prodi')) || count($prodiQuotas ?? []) > 1) {
                return back()->withInput()->with(
                    'flash_error',
                    'Penggabungan mata kuliah lintas Prodi hanya dapat dilakukan saat input awal mata kuliah baru.'
                );
            }
        } else {
            if (($request->has('is_lintas_prodi') && ! $request->boolean('is_lintas_prodi')) || ($hasProdiQuotaInput && count($prodiQuotas ?? []) < 2)) {
                return back()->withInput()->with(
                    'flash_error',
                    'Mata kuliah Gabungan Lintas Prodi tidak dapat diubah menjadi kelas mandiri setelah diinput dan wajib memiliki minimal 2 Program Studi.'
                );
            }
        }

        $kapasitasPerKelas = $request->filled('kapasitas_per_kelas')
            ? (int) $validated['kapasitas_per_kelas']
            : (! empty($prodiQuotas) ? array_sum(array_column($prodiQuotas, 'kuota')) : ($course->kapasitas_per_kelas ?? 40));

        if (! empty($prodiQuotas)) {
            $totalProdiKuota = array_sum(array_column($prodiQuotas, 'kuota'));
            if ($kapasitasPerKelas < $totalProdiKuota) {
                return back()->withInput()->with('flash_error', "Total pembagian kuota Prodi ({$totalProdiKuota} kursi) melebihi kuota Auditorium/Ruangan ({$kapasitasPerKelas} kursi).");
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
        $explicitMode = $request->has('is_lintas_prodi') ? $request->boolean('is_lintas_prodi') : null;

        if ($explicitMode === false) {
            if ($request->filled('prodi_id')) {
                $pId = (int) $request->input('prodi_id');
                $singleQuota = $request->filled('prodi_single_quota')
                    ? max(1, (int) $request->input('prodi_single_quota'))
                    : max(1, $defaultSingleQuota);
                if ($pId > 0) {
                    $rawPairs[$pId] = $singleQuota;
                }
            }
        } elseif (is_array($request->input('prodi_quotas'))) {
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
        } elseif ($explicitMode !== true && $request->filled('prodi_id')) {
            $pId = (int) $request->input('prodi_id');
            $singleQuota = $request->filled('prodi_single_quota')
                ? max(1, (int) $request->input('prodi_single_quota'))
                : max(1, $defaultSingleQuota);
            if ($pId > 0) {
                $rawPairs[$pId] = $singleQuota;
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
     * Tampilan Penjadwalan Kuliah Fakultas (MKWU & MKWF).
     */
    public function penjadwalanIndex(Request $request)
    {
        $facultyId = $this->getFacultyId();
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
            'availableKelas',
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
        $facultyId = $this->getFacultyId();
        $jadwal->load('rombel.mataKuliah');
        $this->assertFakultasCourse($jadwal->rombel?->mataKuliah, $facultyId);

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
        $facultyId = $this->getFacultyId();
        $jadwal->load('rombel.mataKuliah');
        $this->assertFakultasCourse($jadwal->rombel?->mataKuliah, $facultyId);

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
        $allLogs = [];
        $allPeringatan = [];

        foreach ($semesters as $sem) {
            $hasil = $scheduler->generate($sem, $prodiFilter, $options);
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
            'logs' => array_values($allLogs),
            'peringatan' => array_values(array_unique(array_filter($allPeringatan))),
        ]);

        $labelTarget = match ($target) {
            'UNV' => 'MKWU (Universitas)',
            'FST' => 'MKWF (Fakultas)',
            default => 'MKWU & MKWF',
        };

        $flashMessage = "Penjadwalan {$labelTarget} ({$judulPeriode}) berhasil di-generate! {$totalTerjadwal} kelas aktif terjadwal (termasuk jadwal manual yang dipertahankan).";
        if (! empty($allKegagalan)) {
            $flashMessage .= ' Terdapat '.count($allKegagalan).' MK belum ter-generate â€” lihat detail alasannya di tab Log.';
        } elseif (! empty($messages)) {
            $flashMessage .= ' Catatan: '.implode('; ', array_slice($messages, 0, 3));
        }

        return redirect()->route('fakultas.penjadwalan')->with('flash_success', $flashMessage);
    }

    /**
     * Hapus jadwal MK Fakultas dan MK Universitas sesuai cakupan reset (otomatis, manual, atau keduanya).
     */
    public function destroyJadwalFakultas(Request $request)
    {
        $request->validate([
            'reset_scope' => 'nullable|in:otomatis,manual,keduanya',
        ]);

        $resetScope = $request->input('reset_scope');
        if (! in_array($resetScope, ['otomatis', 'manual', 'keduanya'], true)) {
            $resetScope = $request->boolean('include_manual', false) ? 'keduanya' : 'otomatis';
        }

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

        $facultyId = $this->getFacultyId();
        if ($resetScope !== 'manual') {
            cache()->forget("fakultas_jadwal_report_{$facultyId}");
        }

        $info = match ($resetScope) {
            'keduanya' => "Berhasil mereset seluruh ({$count}) jadwal MK Fakultas & Universitas (input manual & otomatis).",
            'manual' => "Berhasil mereset {$count} jadwal input manual. Jadwal otomatis tetap dipertahankan aman.",
            default => "Berhasil mereset {$count} jadwal otomatis. Jadwal manual tetap dipertahankan aman.",
        };

        return redirect()->route('fakultas.penjadwalan')->with('flash_success', $info);
    }

    private function timeToMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }
}
