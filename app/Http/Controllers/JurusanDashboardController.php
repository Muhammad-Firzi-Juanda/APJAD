<?php

namespace App\Http\Controllers;

use App\Models\CatatanEvaluasiJadwal;
use App\Models\Jadwal;
use App\Models\SavedSchedule;
use App\Services\JurusanMonitoringService;
use App\Services\ScheduleExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class JurusanDashboardController extends Controller
{
    public function __construct(
        protected JurusanMonitoringService $monitoringService
    ) {}

    /**
     * Dashboard Utama Monitoring Jurusan.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $jurusan = $this->monitoringService->resolveJurusan(
            $user,
            $request->filled('jurusan_id') ? (int) $request->jurusan_id : null
        );

        $stats = $this->monitoringService->getJurusanStats($jurusan);
        $prodis = $this->monitoringService->getProdiList($jurusan);
        $conflicts = $this->monitoringService->detectCrossProdiConflicts($jurusan);

        $recentCatatan = CatatanEvaluasiJadwal::with(['prodi', 'jadwal.rombel.mataKuliah', 'pengirim', 'penanggap'])
            ->where('jurusan_id', $jurusan->id)
            ->latest()
            ->limit(5)
            ->get();

        // Data analitik jadwal Prodi vs Fakultas per hari
        $jadwalsProdi = $this->monitoringService->getFilteredJadwals($jurusan);
        $jadwalsFakultas = $this->monitoringService->getFilteredFakultasJadwals($jurusan);

        $chartDays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        if ($jadwalsProdi->contains(fn ($j) => $j->hari === 'Sabtu') || $jadwalsFakultas->contains(fn ($j) => $j->hari === 'Sabtu')) {
            $chartDays[] = 'Sabtu';
        }
        $chartByDay = [];
        foreach ($chartDays as $dayName) {
            $prodiCount = $jadwalsProdi->where('hari', $dayName)->count();
            $fakultasCount = $jadwalsFakultas->where('hari', $dayName)->count();
            $chartByDay[] = [
                'hari' => $dayName,
                'prodi' => $prodiCount,
                'fakultas' => $fakultasCount,
                'total' => $prodiCount + $fakultasCount,
            ];
        }
        $maxDayTotal = max(1, (int) collect($chartByDay)->max('total'));

        $totalAllJadwal = $jadwalsProdi->count() + $jadwalsFakultas->count();
        $prodiSharePercent = $totalAllJadwal > 0
            ? (int) round(($jadwalsProdi->count() / $totalAllJadwal) * 100)
            : 0;

        $allCatatan = CatatanEvaluasiJadwal::where('jurusan_id', $jurusan->id)->get(['status']);
        $catatanStats = [
            'total' => $allCatatan->count(),
            'selesai' => $allCatatan->whereIn('status', [
                CatatanEvaluasiJadwal::STATUS_SELESAI,
                CatatanEvaluasiJadwal::STATUS_DITANGGAPI,
            ])->count(),
            'pending' => $allCatatan->whereIn('status', [
                CatatanEvaluasiJadwal::STATUS_MENUNGGU,
                CatatanEvaluasiJadwal::STATUS_DITINJAU,
            ])->count(),
        ];

        $maxProdiJadwal = max(1, (int) collect($stats['prodi_summaries'] ?? [])->max('jadwal_count'));

        return view('jurusan.dashboard', compact(
            'jurusan',
            'stats',
            'prodis',
            'conflicts',
            'recentCatatan',
            'chartByDay',
            'maxDayTotal',
            'totalAllJadwal',
            'prodiSharePercent',
            'catatanStats',
            'maxProdiJadwal'
        ));
    }

    /**
     * Halaman Monitoring Jadwal Terpadu Jurusan:
     * Menampilkan 2 jadwal hasil generate — (1) Jadwal Prodi di bawah Jurusan & (2) Jadwal Fakultas (MKWU & MKWF).
     */
    public function jadwal(Request $request): View
    {
        $user = Auth::user();
        $jurusan = $this->monitoringService->resolveJurusan(
            $user,
            $request->filled('jurusan_id') ? (int) $request->jurusan_id : null
        );

        $prodis = $this->monitoringService->getProdiList($jurusan);

        $activeTab = $request->query('tab') === 'fakultas'
            || ($request->filled('kategori') && ! $request->filled('prodi_id'))
            ? 'fakultas'
            : 'prodi';

        $prodiFilters = [
            'prodi_id' => $request->query('prodi_id'),
            'hari' => $activeTab === 'prodi' ? $request->query('hari') : null,
            'semester' => $activeTab === 'prodi' ? $request->query('semester') : null,
            'tipe_mk' => $request->query('tipe_mk'),
            'kelas' => $activeTab === 'prodi' ? $request->query('kelas') : null,
            'dosen_id' => $request->query('dosen_id'),
            'q' => $activeTab === 'prodi' ? $request->query('q') : null,
        ];

        $fakultasFilters = [
            'kategori' => $request->query('kategori'),
            'hari' => $activeTab === 'fakultas' ? $request->query('hari') : null,
            'semester' => $activeTab === 'fakultas' ? $request->query('semester') : null,
            'kelas' => $activeTab === 'fakultas' ? $request->query('kelas') : null,
            'q' => $activeTab === 'fakultas' ? $request->query('q') : null,
        ];

        $jadwalsProdi = $this->monitoringService->getFilteredJadwals($jurusan, $prodiFilters);
        $jadwalsFakultas = $this->monitoringService->getFilteredFakultasJadwals($jurusan, $fakultasFilters);
        $availableKelasProdi = $this->monitoringService->getAvailableKelasProdi(
            $jurusan,
            ! empty($prodiFilters['prodi_id']) ? (int) $prodiFilters['prodi_id'] : null
        );
        $availableKelasFakultas = $this->monitoringService->getAvailableKelasFakultas($jurusan);

        $jadwalsProdiPerSemester = $jadwalsProdi
            ->groupBy(fn ($j) => (int) ($j->rombel->mataKuliah->semester ?? 1))
            ->sortKeys();

        $jadwalsFakultasPerSemester = $jadwalsFakultas
            ->groupBy(fn ($j) => (int) ($j->rombel->mataKuliah->semester ?? 1))
            ->sortKeys();

        $dosens = $this->monitoringService->getDosensInJurusan($jurusan);

        $conflicts = $this->monitoringService->detectCrossProdiConflicts($jurusan);

        $baseHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        $hariListProdi = $baseHari;
        if ($jadwalsProdi->contains(fn ($j) => $j->hari === 'Sabtu')) {
            $hariListProdi[] = 'Sabtu';
        }
        if (! empty($prodiFilters['hari']) && in_array($prodiFilters['hari'], $hariListProdi, true)) {
            $hariListProdi = [$prodiFilters['hari']];
        }

        $hariListFakultas = $baseHari;
        if ($jadwalsFakultas->contains(fn ($j) => $j->hari === 'Sabtu')) {
            $hariListFakultas[] = 'Sabtu';
        }
        if (! empty($fakultasFilters['hari']) && in_array($fakultasFilters['hari'], $hariListFakultas, true)) {
            $hariListFakultas = [$fakultasFilters['hari']];
        }

        $defaultTahun = date('Y').'/'.(date('Y') + 1);
        $fakultasMeta = cache()->get('fakultas_jadwal_meta_'.($jurusan->fakultas_id ?? 1), [
            'judul' => "{$defaultTahun} Ganjil",
        ]);
        $firstProdiId = $prodis->first()?->id;
        $prodiMeta = $firstProdiId
            ? cache()->get("prodi_jadwal_meta_{$firstProdiId}", ['judul' => "{$defaultTahun} Ganjil"])
            : ['judul' => "{$defaultTahun} Ganjil"];

        $listKategori = CatatanEvaluasiJadwal::listKategori();

        return view('jurusan.jadwal', compact(
            'jurusan',
            'prodis',
            'activeTab',
            'jadwalsProdi',
            'jadwalsProdiPerSemester',
            'jadwalsFakultas',
            'jadwalsFakultasPerSemester',
            'availableKelasProdi',
            'availableKelasFakultas',
            'hariListProdi',
            'hariListFakultas',
            'prodiMeta',
            'fakultasMeta',
            'dosens',
            'prodiFilters',
            'fakultasFilters',
            'conflicts',
            'listKategori'
        ));
    }

    /**
     * Export Monitoring Jadwal Jurusan ke Excel (.xlsx) atau CSV (.csv).
     */
    public function exportJadwal(Request $request, ScheduleExportService $exportService): BinaryFileResponse
    {
        $user = Auth::user();
        $jurusan = $this->monitoringService->resolveJurusan(
            $user,
            $request->filled('jurusan_id') ? (int) $request->jurusan_id : null
        );

        $format = strtolower((string) $request->query('format', 'xlsx'));
        if (! in_array($format, ['xlsx', 'csv'], true)) {
            $format = 'xlsx';
        }

        $tab = strtolower((string) $request->query('tab', 'prodi'));
        if (! in_array($tab, ['prodi', 'fakultas', 'semua'], true)) {
            $tab = 'prodi';
        }

        $prodiFilters = [
            'prodi_id' => $request->query('prodi_id'),
            'hari' => $request->query('hari'),
            'semester' => $request->query('semester'),
            'tipe_mk' => $request->query('tipe_mk'),
            'kelas' => $request->query('kelas'),
            'dosen_id' => $request->query('dosen_id'),
            'q' => $request->query('q'),
        ];

        $fakultasFilters = [
            'kategori' => $request->query('kategori'),
            'hari' => $request->query('hari'),
            'semester' => $request->query('semester'),
            'kelas' => $request->query('kelas'),
            'q' => $request->query('q'),
        ];

        $items = [];
        if ($tab === 'prodi' || $tab === 'semua') {
            $jadwalsProdi = $this->monitoringService->getFilteredJadwals($jurusan, $prodiFilters);
            $jadwalsProdi->loadMissing(['dosenAnggota1', 'dosenAnggota2', 'dosenAnggota3', 'rombel.dosenAnggota1', 'rombel.dosenAnggota2', 'rombel.dosenAnggota3']);
            $items = array_merge($items, $this->mapJadwalsForExport($jadwalsProdi, false));
        }

        if ($tab === 'fakultas' || $tab === 'semua') {
            $jadwalsFakultas = $this->monitoringService->getFilteredFakultasJadwals($jurusan, $fakultasFilters);
            $jadwalsFakultas->loadMissing(['dosenAnggota1', 'dosenAnggota2', 'dosenAnggota3', 'rombel.dosenAnggota1', 'rombel.dosenAnggota2', 'rombel.dosenAnggota3']);
            $items = array_merge($items, $this->mapJadwalsForExport($jadwalsFakultas, true));
        }

        $scopeLabel = match ($tab) {
            'fakultas' => "Jadwal Fakultas (MKWU & MKWF) — {$jurusan->nama}",
            'semua' => "Jadwal Terpadu Prodi & Fakultas — {$jurusan->nama}",
            default => "Jadwal Prodi — {$jurusan->nama}",
        };

        $title = match ($tab) {
            'fakultas' => "Jadwal Fakultas - Jurusan {$jurusan->kode}",
            'semua' => "Jadwal Terpadu - Jurusan {$jurusan->kode}",
            default => "Jadwal Prodi - Jurusan {$jurusan->kode}",
        };

        $defaultTahun = date('Y').'/'.(date('Y') + 1);
        $fakultasMeta = cache()->get('fakultas_jadwal_meta_'.($jurusan->fakultas_id ?? 1), [
            'judul' => "{$defaultTahun} Ganjil",
        ]);

        $virtualSchedule = new SavedSchedule([
            'scope_type' => SavedSchedule::SCOPE_PRODI,
            'title' => $title,
            'periode_label' => (string) ($fakultasMeta['judul'] ?? "{$defaultTahun} Ganjil"),
            'scope_label' => $scopeLabel,
            'saved_by_name' => (string) ($user->nama ?? 'Ketua Jurusan'),
            'snapshot_payload' => ['items' => $items],
            'total_jadwal' => count($items),
        ]);
        $virtualSchedule->created_at = now();

        $filePath = $format === 'csv'
            ? $exportService->exportToCsv($virtualSchedule)
            : $exportService->exportToXlsx($virtualSchedule);

        $downloadName = $exportService->buildFilename($virtualSchedule, $format);
        $contentType = $format === 'csv'
            ? 'text/csv; charset=UTF-8'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return response()
            ->download($filePath, $downloadName, ['Content-Type' => $contentType])
            ->deleteFileAfterSend(true);
    }

    /**
     * @param  Collection<int, Jadwal>  $jadwals
     * @return list<array<string, mixed>>
     */
    private function mapJadwalsForExport(Collection $jadwals, bool $isFakultas): array
    {
        return $jadwals->map(function (Jadwal $j) use ($isFakultas): array {
            $mk = $j->rombel?->mataKuliah;
            $kodeMkRaw = (string) ($mk?->kode_mk ?? '-');
            $kodeMkClean = (string) preg_replace('/-[A-Z]$/', '', $kodeMkRaw);

            $jamMulai = substr((string) $j->jam_mulai, 0, 5);
            $jamSelesai = substr((string) $j->jam_selesai, 0, 5);

            if ($isFakultas) {
                $isUniv = str_starts_with($kodeMkRaw, 'UNV') || ($mk?->kategori ?? '') === 'MK Universitas';
                $kategoriLabel = $isUniv ? 'MKWU - Universitas' : 'MKWF - Fakultas';
            } else {
                $kategoriLabel = ($mk?->tipe ?? 'Wajib') === 'Pilihan' ? 'MK Pilihan' : 'MK Wajib';
            }

            return [
                'hari' => (string) $j->hari,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'waktu' => "{$jamMulai} - {$jamSelesai}",
                'kode_mk' => $kodeMkClean,
                'nama_mk' => (string) ($mk?->nama_mk ?? '-'),
                'sks' => (int) ($mk?->sks ?? 0),
                'semester' => (int) ($mk?->semester ?? 1),
                'kelas' => (string) ($j->rombel?->kelas ?? 'A'),
                'kapasitas' => (int) ($j->rombel?->kapasitas ?? $mk?->kapasitas_per_kelas ?? 40),
                'kategori' => $kategoriLabel,
                'prodi' => (string) ($mk?->prodi ?? '-'),
                'prodi_quota_summary' => $mk?->prodi_quota_summary,
                'ruangan' => $j->lokasi,
                'dosen_ketua' => (string) ($j->dosen?->nama ?? $j->rombel?->dosenPengampu?->nama ?? 'Belum diatur'),
                'dosen_anggota_1' => $j->dosenAnggota1?->nama ?? $j->rombel?->dosenAnggota1?->nama ?? null,
                'dosen_anggota_2' => $j->dosenAnggota2?->nama ?? $j->rombel?->dosenAnggota2?->nama ?? null,
                'dosen_anggota_3' => $j->dosenAnggota3?->nama ?? $j->rombel?->dosenAnggota3?->nama ?? null,
                'is_manual' => (bool) $j->is_manual,
            ];
        })->values()->all();
    }

    /**
     * Halaman Evaluasi & Catatan ke Admin Prodi.
     */
    public function evaluasi(Request $request): View
    {
        $user = Auth::user();
        $jurusan = $this->monitoringService->resolveJurusan(
            $user,
            $request->filled('jurusan_id') ? (int) $request->jurusan_id : null
        );

        $prodis = $this->monitoringService->getProdiList($jurusan);

        $query = CatatanEvaluasiJadwal::with(['prodi', 'jadwal.rombel.mataKuliah', 'pengirim', 'penanggap'])
            ->where('jurusan_id', $jurusan->id);

        if ($request->filled('prodi_id') && $request->prodi_id !== 'all') {
            $query->where('prodi_id', (int) $request->prodi_id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('kategori') && $request->kategori !== 'all') {
            $query->where('kategori', $request->kategori);
        }

        $catatanList = $query->latest()->get();

        // Jadwal aktif Prodi untuk pilihan dropdown di modal pembuatan catatan
        $jadwalOptions = $this->monitoringService->getFilteredJadwals($jurusan);
        $jadwalProdiMap = [];
        foreach ($jadwalOptions as $jo) {
            $mkProdiName = $jo->rombel?->mataKuliah?->prodi;
            $matched = $prodis->first(fn ($p) => in_array($mkProdiName, $this->monitoringService->getProdiAliases($p), true));
            if ($matched) {
                $jadwalProdiMap[$jo->id] = $matched->id;
            }
        }

        $listKategori = CatatanEvaluasiJadwal::listKategori();
        $listStatus = CatatanEvaluasiJadwal::listStatus();

        return view('jurusan.evaluasi', compact(
            'jurusan',
            'prodis',
            'catatanList',
            'jadwalOptions',
            'jadwalProdiMap',
            'listKategori',
            'listStatus'
        ));
    }

    /**
     * Menyimpan catatan evaluasi baru ke Admin Prodi.
     */
    public function storeCatatan(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $jurusan = $this->monitoringService->resolveJurusan($user);

        $validated = $request->validate([
            'prodi_id' => ['required', 'integer', Rule::exists('prodi', 'id')->where('jurusan_id', $jurusan->id)],
            'jadwal_id' => ['nullable', 'integer', Rule::exists('jadwals', 'id')],
            'kategori' => ['required', 'string', Rule::in(CatatanEvaluasiJadwal::listKategori())],
            'judul' => ['required', 'string', 'max:150'],
            'catatan_rekomendasi' => ['required', 'string', 'max:3000'],
        ]);

        $this->monitoringService->storeCatatan($jurusan, $user, $validated);

        return redirect()->back()->with('flash_success', 'Catatan evaluasi berhasil dikirim ke Admin Program Studi.');
    }
}
