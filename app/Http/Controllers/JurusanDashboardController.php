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

<<<<<<< HEAD
        // Fallback untuk lingkungan pengujian unit terisolasi (jika prodi dibuat tanpa jurusan_id)
        if (empty($allAliases)) {
            $prodisInFaculty = Prodi::where('fakultas_id', $jurusan->fakultas_id)->get();
            if ($prodisInFaculty->isNotEmpty()) {
                $fallbackAliases = [];
                foreach ($prodisInFaculty as $p) {
                    $fallbackAliases = array_merge($fallbackAliases, $this->monitoringService->getProdiAliases($p));
                }
                $allAliases = array_values(array_unique(array_filter($fallbackAliases)));
            }
        }

        // Jika jurusan belum memiliki prodi dan data prodi kosong di fakultas
        if (empty($allAliases)) {
            $dosens = Dosen::orderBy('nama')->get();
            $mataKuliahs = MataKuliahDetail::with(['dosenKetua', 'dosenAnggota'])
                ->orderBy('semester')
                ->orderBy('kode_mk')
                ->get()
                ->groupBy('semester');
            $rombels = Rombel::with(['mataKuliah', 'dosenPengampu'])->get();
            $jadwals = Jadwal::with(['rombel.mataKuliah', 'dosen', 'ruangan'])
                ->where('is_active', true)
                ->orderBy('hari')
                ->orderBy('jam_mulai')
                ->get();
            $perHari = $jadwals->groupBy('hari');
            $conflicts = [];
            $recentCatatan = collect();
        } else {
            $dosens = Dosen::whereIn('prodi', $allAliases)
                ->where('is_active', true)
                ->orderBy('nama')
                ->get();

            $mataKuliahs = MataKuliahDetail::with(['dosenKetua', 'dosenAnggota'])
                ->whereIn('prodi', $allAliases)
                ->where('is_active', true)
                ->orderBy('semester')
                ->orderBy('kode_mk')
                ->get()
                ->groupBy('semester');

            $rombels = Rombel::with(['mataKuliah', 'dosenPengampu'])
                ->whereHas('mataKuliah', fn ($q) => $q->whereIn('prodi', $allAliases))
                ->orderBy('kode_rombel')
                ->get();

            $jadwals = $this->monitoringService->getFilteredJadwals($jurusan);
            $perHari = $jadwals->groupBy('hari');

            $conflicts = $this->monitoringService->detectCrossProdiConflicts($jurusan);

            $recentCatatan = CatatanEvaluasiJadwal::with(['prodi', 'jadwal.rombel.mataKuliah', 'pengirim', 'penanggap'])
                ->where('jurusan_id', $jurusan->id)
                ->latest()
                ->limit(5)
                ->get();
        }

        $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
=======
        $recentCatatan = CatatanEvaluasiJadwal::with(['prodi', 'jadwal.rombel.mataKuliah', 'pengirim', 'penanggap'])
            ->where('jurusan_id', $jurusan->id)
            ->latest()
            ->limit(5)
            ->get();
>>>>>>> f6f968c (Update project)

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
<<<<<<< HEAD
        $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
=======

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
>>>>>>> f6f968c (Update project)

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
