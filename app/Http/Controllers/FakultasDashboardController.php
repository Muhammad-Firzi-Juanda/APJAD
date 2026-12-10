<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Ruangan;
use App\Models\SavedSchedule;
use App\Models\StudyProgramRoom;
use Illuminate\Support\Facades\Auth;

class FakultasDashboardController extends Controller
{
    /**
     * Resolve the logged-in user's faculty_id strictly.
     */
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

    public function index()
    {
        $facultyId = $this->getFacultyId();
        $faculty = Fakultas::findOrFail($facultyId);

        $jadwalsFlat = Jadwal::with(['rombel.mataKuliah', 'dosen', 'ruangan'])
            ->where('is_active', true)
            ->whereHas('rombel.mataKuliah', function ($q) {
                $q->whereIn('kategori', ['MK Universitas', 'MK Fakultas'])
                    ->orWhere('kode_mk', 'like', 'UNV%')
                    ->orWhere('kode_mk', 'like', 'FST%')
                    ->orWhere('prodi', 'like', '%Universitas%')
                    ->orWhere('prodi', 'like', '%Fakultas%');
            })
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 ELSE 6 END")
            ->orderBy('jam_mulai')
            ->get();

        $totalAuditoriums = Ruangan::whereIn('tipe', ['Auditorium', 'Aula'])
            ->where(function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId)
                    ->orWhereNull('faculty_id');
            })
            ->count();

        $claimedByProdiIds = StudyProgramRoom::query()
            ->pluck('room_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $totalRegularRoomsClaimed = Ruangan::where('is_active', true)
            ->where('tipe', 'Ruang Kelas')
            ->where(function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId)
                    ->orWhereNull('faculty_id');
            })
            ->get()
            ->filter(fn ($r) => strtolower(trim((string) $r->prodi)) === 'fakultas' && ! in_array((int) $r->id, $claimedByProdiIds, true))
            ->count();

        $allCourses = Course::where('faculty_id', $facultyId)->get();
        $totalMkwu = Course::where('faculty_id', $facultyId)->mkwu()->count();
        $totalMkwf = Course::where('faculty_id', $facultyId)->mkwf()->count();
        $totalCourses = $totalMkwu + $totalMkwf;

        $totalManual = $jadwalsFlat->filter(fn ($j) => (bool) $j->is_manual)->count();
        $totalOtomatis = $jadwalsFlat->count() - $totalManual;
        $totalSks = $jadwalsFlat->sum(fn ($j) => (int) ($j->rombel?->mataKuliah?->sks ?? 0));

        $scheduledMkIds = $jadwalsFlat
            ->map(fn ($j) => $j->rombel?->mata_kuliah_detail_id)
            ->filter()
            ->unique()
            ->count();
        $coveragePercent = $totalCourses > 0
            ? min(100, (int) round(($scheduledMkIds / $totalCourses) * 100))
            : 0;

        $totalSavedArchives = SavedSchedule::where('scope_type', SavedSchedule::SCOPE_FAKULTAS)
            ->where('faculty_id', $facultyId)
            ->count();

        $latestSavedSchedules = SavedSchedule::where('scope_type', SavedSchedule::SCOPE_FAKULTAS)
            ->where('faculty_id', $facultyId)
            ->orderByDesc('created_at')
            ->limit(3)
            ->get();

        // KPI / Ringkasan Fakultas
        $stats = [
            'total_mkwu' => $totalMkwu,
            'total_mkwf' => $totalMkwf,
            'total_auditoriums' => $totalAuditoriums,
            'total_regular_rooms' => $totalRegularRoomsClaimed,
            'total_jadwal_fakultas' => $jadwalsFlat->count(),
            'total_manual' => $totalManual,
            'total_otomatis' => $totalOtomatis,
            'total_sks' => $totalSks,
            'scheduled_courses' => $scheduledMkIds,
            'total_courses' => $totalCourses,
            'coverage_percent' => $coveragePercent,
            'total_saved_archives' => $totalSavedArchives,
        ];

        $jadwals = $jadwalsFlat->groupBy('hari');

        // Data Grafik 1: Distribusi Jadwal per Hari (MKWU vs MKWF)
        $daysOrder = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        if ($jadwals->has('Sabtu')) {
            $daysOrder[] = 'Sabtu';
        }
        $chartByDay = [];
        $maxDayTotal = 1;
        foreach ($daysOrder as $dayName) {
            $items = $jadwals->get($dayName, collect());
            $mkwuDay = $items->filter(fn ($j) => str_starts_with(strtoupper((string) ($j->rombel?->mataKuliah?->kode_mk ?? '')), 'UNV')
                || ($j->rombel?->mataKuliah?->kategori ?? '') === 'MK Universitas')->count();
            $mkwfDay = $items->count() - $mkwuDay;
            $dayTotal = $items->count();
            if ($dayTotal > $maxDayTotal) {
                $maxDayTotal = $dayTotal;
            }
            $chartByDay[] = [
                'hari' => $dayName,
                'mkwu' => $mkwuDay,
                'mkwf' => $mkwfDay,
                'total' => $dayTotal,
            ];
        }

        // Data Grafik 2: Distribusi Mata Kuliah Fakultas per Semester (1-8)
        $chartBySemester = [];
        $maxSemesterTotal = 1;
        for ($s = 1; $s <= 8; $s++) {
            $semCourses = $allCourses->where('semester', $s);
            $semMkwu = $semCourses->filter(fn ($c) => str_starts_with(strtoupper((string) $c->kode_mk), 'UNV')
                || ($c->kategori ?? '') === 'MK Universitas')->count();
            $semMkwf = $semCourses->count() - $semMkwu;
            $semTotal = $semCourses->count();
            if ($semTotal > $maxSemesterTotal) {
                $maxSemesterTotal = $semTotal;
            }
            $chartBySemester[] = [
                'semester' => $s,
                'mkwu' => $semMkwu,
                'mkwf' => $semMkwf,
                'total' => $semTotal,
            ];
        }

        // Top 5 Ruangan / Auditorium paling aktif terpakai di jadwal Fakultas
        $topRooms = $jadwalsFlat
            ->filter(fn ($j) => $j->ruangan !== null)
            ->groupBy('ruangan_id')
            ->map(function ($group) {
                $r = $group->first()->ruangan;

                return [
                    'nama' => (string) ($r->nama ?? $r->kode ?? 'Ruangan'),
                    'tipe' => (string) ($r->tipe ?? 'Ruangan'),
                    'count' => $group->count(),
                ];
            })
            ->sortByDesc('count')
            ->take(5)
            ->values();

        return view('fakultas.dashboard', compact(
            'faculty',
            'stats',
            'jadwals',
            'chartByDay',
            'maxDayTotal',
            'chartBySemester',
            'maxSemesterTotal',
            'topRooms',
            'latestSavedSchedules'
        ));
    }
}
