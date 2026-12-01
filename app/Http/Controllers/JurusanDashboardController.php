<?php

namespace App\Http\Controllers;

use App\Models\CatatanEvaluasiJadwal;
use App\Services\JurusanMonitoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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

        return view('jurusan.dashboard', compact(
            'jurusan',
            'stats',
            'prodis',
            'conflicts',
            'recentCatatan'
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
            'dosen_id' => $request->query('dosen_id'),
            'q' => $activeTab === 'prodi' ? $request->query('q') : null,
        ];

        $fakultasFilters = [
            'kategori' => $request->query('kategori'),
            'hari' => $activeTab === 'fakultas' ? $request->query('hari') : null,
            'semester' => $activeTab === 'fakultas' ? $request->query('semester') : null,
            'q' => $activeTab === 'fakultas' ? $request->query('q') : null,
        ];

        $jadwalsProdi = $this->monitoringService->getFilteredJadwals($jurusan, $prodiFilters);
        $jadwalsFakultas = $this->monitoringService->getFilteredFakultasJadwals($jurusan, $fakultasFilters);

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
