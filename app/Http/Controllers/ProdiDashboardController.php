<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\CatatanEvaluasiJadwal;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\SavedSchedule;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProdiDashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        if ($user->role === UserRole::ADMIN) {
            if (request()->filled('prodi_id')) {
                $prodi = Prodi::find((int) request('prodi_id'));
                if ($prodi) {
                    session(['admin_active_prodi_id' => $prodi->id]);
                }
            }
            $prodi = $prodi ?? (session('admin_active_prodi_id') ? Prodi::find((int) session('admin_active_prodi_id')) : null)
                ?? Prodi::where('status', 'ACTIVE')->orderBy('id')->first()
                ?? Prodi::orderBy('id')->first();
        } else {
            $prodi = $user->prodi;
        }
        $prodiName = $prodi?->nama ?? 'Teknik Informatika';
        $shortProdiName = trim(preg_replace('/^(S1|D3|D4|S2)\s+/i', '', $prodiName));
        $prodiNames = [$prodiName, $shortProdiName, 'S1 '.$shortProdiName];
        if (str_contains(strtolower($prodiName), 'informatik')) {
            $prodiNames = array_merge($prodiNames, ['Teknik Informatika', 'S1 Teknik Informatika', 'Teknik Informatik']);
        }
        if (str_contains(strtolower($prodiName), 'elektro')) {
            $prodiNames = array_merge($prodiNames, ['Teknik Elektro', 'S1 Teknik Elektro']);
        }
        $prodiNames = array_values(array_unique(array_filter($prodiNames)));

        $catatanList = $prodi ? CatatanEvaluasiJadwal::with(['pengirim', 'penanggap', 'jadwal.rombel.mataKuliah'])
            ->where('prodi_id', $prodi->id)
            ->latest()
            ->get() : collect();

        $catatanPendingCount = $catatanList->whereIn('status', [
            CatatanEvaluasiJadwal::STATUS_MENUNGGU,
            CatatanEvaluasiJadwal::STATUS_DITINJAU,
        ])->count();

        // Kumpulkan dosen aktif milik Prodi (baik dari kolom `dosens.prodi` maupun yang mengampu MK/Jadwal Prodi)
        $directDosenIds = Dosen::whereIn('prodi', $prodiNames)->where('is_active', true)->pluck('id')->all();
        $mkDosenIds = MataKuliahDetail::whereIn('prodi', $prodiNames)
            ->where('is_active', true)
            ->get(['dosen_ketua_id', 'dosen_anggota_id', 'dosen_anggota_2_id', 'dosen_anggota_3_id'])
            ->flatMap(fn ($mk) => [$mk->dosen_ketua_id, $mk->dosen_anggota_id, $mk->dosen_anggota_2_id, $mk->dosen_anggota_3_id])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();
        $jadwalDosenIds = Jadwal::whereHas('rombel.mataKuliah', fn ($q) => $q->whereIn('prodi', $prodiNames))
            ->where('is_active', true)
            ->get(['dosen_id', 'dosen_anggota_1_id', 'dosen_anggota_2_id', 'dosen_anggota_3_id'])
            ->flatMap(fn ($j) => [$j->dosen_id, $j->dosen_anggota_1_id, $j->dosen_anggota_2_id, $j->dosen_anggota_3_id])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();
        $prodiDosenIds = array_values(array_unique(array_merge($directDosenIds, $mkDosenIds, $jadwalDosenIds)));

        $totalDosenCount = empty($prodiDosenIds)
            ? 0
            : Dosen::whereIn('id', $prodiDosenIds)->where('is_active', true)->count();

        $totalRombelCount = Rombel::whereHas('mataKuliah', function ($q) use ($prodiNames) {
            $q->whereIn('prodi', $prodiNames);
        })->count();

        $mataKuliahFlat = MataKuliahDetail::whereIn('prodi', $prodiNames)
            ->where('is_active', true)
            ->orderBy('semester')
            ->orderBy('kode_mk')
            ->get(['id', 'semester', 'tipe', 'sks', 'kode_mk']);

        $jadwals = Jadwal::with([
            'rombel:id,mata_kuliah_detail_id',
            'rombel.mataKuliah:id,sks,tipe',
            'ruangan:id,nama,kode,tipe',
            'laboratory:id,name,code',
        ])
            ->whereHas('rombel.mataKuliah', function ($q) use ($prodiNames) {
                $q->whereIn('prodi', $prodiNames);
            })
            ->where('is_active', true)
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get(['id', 'rombel_id', 'ruangan_id', 'laboratory_id', 'hari', 'jam_mulai', 'is_manual']);

        $totalWajib = $mataKuliahFlat->filter(fn ($m) => strtolower((string) $m->tipe) === 'wajib')->count();
        $totalPilihan = $mataKuliahFlat->count() - $totalWajib;
        $totalManual = $jadwals->where('is_manual', true)->count();
        $totalOtomatis = $jadwals->where('is_manual', false)->count();
        $totalSks = (int) $jadwals->sum(fn ($j) => (int) ($j->rombel?->mataKuliah?->sks ?? 0));
        $scheduledCourses = $jadwals
            ->map(fn ($j) => $j->rombel?->mata_kuliah_detail_id)
            ->filter()
            ->unique()
            ->count();
        $coveragePercent = $mataKuliahFlat->count() > 0
            ? (int) min(100, round(($scheduledCourses / $mataKuliahFlat->count()) * 100))
            : 0;

        $stats = [
            'total_dosen' => $totalDosenCount,
            'total_mata_kuliah' => $mataKuliahFlat->count(),
            'total_wajib' => $totalWajib,
            'total_pilihan' => $totalPilihan,
            'total_rombel' => $totalRombelCount,
            'total_jadwal' => $jadwals->count(),
            'total_manual' => $totalManual,
            'total_otomatis' => $totalOtomatis,
            'total_sks' => $totalSks,
            'scheduled_courses' => $scheduledCourses,
            'coverage_percent' => $coveragePercent,
            'total_catatan' => $catatanList->count(),
            'total_catatan_pending' => $catatanPendingCount,
        ];

        // Grafik 1: Distribusi Jadwal Prodi per Hari (Wajib vs Pilihan)
        $chartDays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        if ($jadwals->contains(fn ($j) => $j->hari === 'Sabtu')) {
            $chartDays[] = 'Sabtu';
        }
        $chartByDay = [];
        foreach ($chartDays as $dayName) {
            $dayItems = $jadwals->where('hari', $dayName);
            $wajibCount = $dayItems->filter(fn ($j) => strtolower((string) ($j->rombel?->mataKuliah?->tipe ?? 'wajib')) === 'wajib')->count();
            $pilihanCount = $dayItems->count() - $wajibCount;
            $chartByDay[] = [
                'hari' => $dayName,
                'wajib' => $wajibCount,
                'pilihan' => $pilihanCount,
                'total' => $wajibCount + $pilihanCount,
            ];
        }
        $maxDayTotal = max(1, (int) collect($chartByDay)->max('total'));

        // Grafik 2: Sebaran Mata Kuliah Prodi per Semester (1..8)
        $chartBySemester = [];
        for ($s = 1; $s <= 8; $s++) {
            $semItems = $mataKuliahFlat->where('semester', $s);
            $wajibCount = $semItems->filter(fn ($m) => strtolower((string) $m->tipe) === 'wajib')->count();
            $pilihanCount = $semItems->count() - $wajibCount;
            $chartBySemester[] = [
                'semester' => $s,
                'wajib' => $wajibCount,
                'pilihan' => $pilihanCount,
                'total' => $wajibCount + $pilihanCount,
            ];
        }
        $maxSemesterTotal = max(1, (int) collect($chartBySemester)->max('total'));

        // Top 5 Utilisasi Ruangan & Laboratorium pada jadwal Prodi aktif
        $topRooms = $jadwals
            ->groupBy(fn ($j) => $j->ruangan_id ? 'id_'.$j->ruangan_id : 'nama_'.($j->lokasi ?: 'Belum Ditentukan'))
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'nama' => $first->ruangan?->nama ?? ($first->lokasi ?: 'Belum Ditentukan'),
                    'tipe' => $first->ruangan?->tipe ?? 'Ruangan',
                    'count' => $group->count(),
                ];
            })
            ->sortByDesc('count')
            ->take(5)
            ->values();

        // 3 Arsip Riwayat Jadwal Terbaru Prodi
        $latestSavedSchedules = $prodi
            ? SavedSchedule::where('scope_type', 'prodi')
                ->where('prodi_id', $prodi->id)
                ->latest()
                ->limit(3)
                ->get()
            : collect();

        return view('prodi.dashboard', compact(
            'stats', 'prodi', 'prodiName',
            'catatanList', 'catatanPendingCount',
            'chartByDay', 'maxDayTotal', 'chartBySemester', 'maxSemesterTotal',
            'topRooms', 'latestSavedSchedules'
        ));
    }
}
