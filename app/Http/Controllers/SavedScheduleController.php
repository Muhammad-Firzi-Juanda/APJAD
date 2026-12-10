<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Prodi;
use App\Models\SavedSchedule;
use App\Services\ScheduleExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SavedScheduleController extends Controller
{
    private const HARI_ORDER = [
        'Senin' => 1,
        'Selasa' => 2,
        'Rabu' => 3,
        'Kamis' => 4,
        'Jumat' => 5,
        'Sabtu' => 6,
    ];

    private function resolveFacultyId(): int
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

    private function isAdminUser(): bool
    {
        return Auth::check() && Auth::user()->role === UserRole::ADMIN;
    }

    private function resolveProdiForUser(?int $filterProdiId = null): ?Prodi
    {
        $user = Auth::user();
        if (! $user) {
            abort(403, 'Akses ditolak.');
        }

        if ($user->role === UserRole::ADMIN) {
            if ($filterProdiId) {
                return Prodi::with(['jurusan', 'fakultas'])->findOrFail($filterProdiId);
            }

            return null;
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

    private function authorizeSavedSchedule(SavedSchedule $savedSchedule, string $expectedScope): void
    {
        if ($savedSchedule->scope_type !== $expectedScope) {
            abort(403, 'Anda tidak memiliki akses ke arsip jadwal ini.');
        }

        if ($this->isAdminUser()) {
            return;
        }

        if ($expectedScope === SavedSchedule::SCOPE_FAKULTAS) {
            $facultyId = $this->resolveFacultyId();
            if ((int) $savedSchedule->faculty_id !== $facultyId) {
                abort(403, 'Anda tidak memiliki akses ke arsip jadwal Fakultas lain.');
            }

            return;
        }

        $prodi = $this->resolveProdiForUser();
        if (! $prodi || (int) $savedSchedule->prodi_id !== (int) $prodi->id) {
            abort(403, 'Anda tidak memiliki akses ke arsip jadwal Program Studi lain.');
        }
    }

    /**
     * @param  Collection<int, Jadwal>  $jadwals
     * @return list<array<string, mixed>>
     */
    private function buildSnapshotFromJadwals(Collection $jadwals, string $scopeType): array
    {
        $items = $jadwals->map(function (Jadwal $j) use ($scopeType): array {
            $mk = $j->rombel?->mataKuliah;
            $kodeMkRaw = (string) ($mk?->kode_mk ?? '-');
            $kodeMkClean = (string) preg_replace('/-[A-Z]$/', '', $kodeMkRaw);
            $namaMk = (string) ($mk?->nama_mk ?? '-');
            $sks = (int) ($mk?->sks ?? 0);
            $semester = (int) ($mk?->semester ?? 1);
            $kelas = (string) ($j->rombel?->kelas ?? 'A');
            $kapasitas = (int) ($j->rombel?->kapasitas ?? $mk?->kapasitas_per_kelas ?? 40);

            $dosenKetua = (string) ($j->dosen?->nama ?? $j->rombel?->dosenPengampu?->nama ?? 'Belum diatur');
            $anggota1 = $j->dosenAnggota1?->nama ?? $j->rombel?->dosenAnggota1?->nama ?? null;
            $anggota2 = $j->dosenAnggota2?->nama ?? $j->rombel?->dosenAnggota2?->nama ?? null;
            $anggota3 = $j->dosenAnggota3?->nama ?? $j->rombel?->dosenAnggota3?->nama ?? null;

            $jamMulai = substr((string) $j->jam_mulai, 0, 5);
            $jamSelesai = substr((string) $j->jam_selesai, 0, 5);

            if ($scopeType === SavedSchedule::SCOPE_FAKULTAS) {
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
                'nama_mk' => $namaMk,
                'sks' => $sks,
                'semester' => $semester,
                'kelas' => $kelas,
                'kapasitas' => $kapasitas,
                'kategori' => $kategoriLabel,
                'prodi' => (string) ($mk?->prodi ?? '-'),
                'prodi_quota_summary' => $mk?->prodi_quota_summary,
                'is_gabungan_prodi' => (bool) ($mk?->is_gabungan_prodi ?? false),
                'ruangan' => $j->lokasi,
                'dosen_ketua' => $dosenKetua,
                'dosen_anggota_1' => $anggota1,
                'dosen_anggota_2' => $anggota2,
                'dosen_anggota_3' => $anggota3,
                'is_manual' => (bool) $j->is_manual,
            ];
        })->values()->all();

        usort($items, function (array $a, array $b): int {
            $smtCmp = ($a['semester'] <=> $b['semester']);
            if ($smtCmp !== 0) {
                return $smtCmp;
            }

            $hariA = self::HARI_ORDER[$a['hari']] ?? 99;
            $hariB = self::HARI_ORDER[$b['hari']] ?? 99;
            if ($hariA !== $hariB) {
                return $hariA <=> $hariB;
            }

            $jamCmp = strcmp($a['jam_mulai'], $b['jam_mulai']);
            if ($jamCmp !== 0) {
                return $jamCmp;
            }

            $kodeCmp = strcmp($a['kode_mk'], $b['kode_mk']);
            if ($kodeCmp !== 0) {
                return $kodeCmp;
            }

            return strcmp($a['kelas'], $b['kelas']);
        });

        return $items;
    }

    // =========================================================================
    // FAKULTAS
    // =========================================================================

    public function fakultasIndex(Request $request): View
    {
        $facultyId = $this->resolveFacultyId();
        $faculty = Fakultas::find($facultyId);

        $baseQuery = SavedSchedule::where('scope_type', SavedSchedule::SCOPE_FAKULTAS)
            ->where('faculty_id', $facultyId);

        $totalArsip = (clone $baseQuery)->count();
        $latestArchive = (clone $baseQuery)->latest()->first();

        $query = (clone $baseQuery);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhere('periode_label', 'like', "%{$search}%");
            });
        }

        if ($request->filled('semester_mode') && in_array($request->semester_mode, ['ganjil', 'genap'], true)) {
            $query->where('semester_mode', $request->semester_mode);
        }

        $histories = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(12)->withQueryString();

        return view('riwayat-jadwal.index', [
            'scopeType' => SavedSchedule::SCOPE_FAKULTAS,
            'histories' => $histories,
            'totalArsip' => $totalArsip,
            'totalJadwalTerakhir' => $latestArchive?->total_jadwal ?? 0,
            'terakhirDisimpan' => $latestArchive?->created_at?->format('d M Y, H:i') ?? 'Belum ada',
            'backToPenjadwalanUrl' => route('fakultas.penjadwalan', ['tab' => 'jadwal']),
            'indexRouteName' => 'fakultas.riwayat-jadwal.index',
            'showRouteName' => 'fakultas.riwayat-jadwal.show',
            'exportRouteName' => 'fakultas.riwayat-jadwal.export',
            'destroyRouteName' => 'fakultas.riwayat-jadwal.destroy',
            'sidebarActive' => 'riwayat-jadwal',
            'sidebarActiveFakultas' => 'riwayat-jadwal',
            'sidebarActiveAdmin' => 'fakultas-riwayat-jadwal',
            'pageTitle' => 'Riwayat Jadwal Tersimpan — Fakultas',
            'pageSubtitle' => 'Daftar arsip jadwal MKWU & MKWF '.($faculty?->nama ?? 'Fakultas').' yang telah disimpan. Anda dapat melihat kembali, mengekspor ke Excel/CSV, atau menghapus arsip.',
            'isAdminAllProdiMode' => false,
            'allProdis' => collect(),
        ]);
    }

    public function storeFakultas(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:180',
            'tahun_ajaran' => 'nullable|string|max:30',
            'semester_mode' => 'nullable|in:ganjil,genap',
            'notes' => 'nullable|string|max:1000',
        ], [
            'title.required' => 'Judul penyimpanan jadwal wajib diisi.',
        ]);

        $facultyId = $this->resolveFacultyId();
        $faculty = Fakultas::find($facultyId);

        $jadwals = Jadwal::with([
            'rombel.mataKuliah',
            'rombel.dosenPengampu',
            'rombel.dosenAnggota1',
            'rombel.dosenAnggota2',
            'rombel.dosenAnggota3',
            'ruangan',
            'laboratory',
            'dosen',
            'dosenAnggota1',
            'dosenAnggota2',
            'dosenAnggota3',
        ])
            ->where('is_active', true)
            ->whereHas('rombel.mataKuliah', function ($q) {
                $q->whereIn('kategori', ['MK Universitas', 'MK Fakultas'])
                    ->orWhere('kode_mk', 'like', 'UNV%')
                    ->orWhere('kode_mk', 'like', 'FST%')
                    ->orWhere('prodi', 'like', '%Universitas%')
                    ->orWhere('prodi', 'like', '%Fakultas%');
            })
            ->get();

        if ($jadwals->isEmpty()) {
            return redirect()->route('fakultas.penjadwalan', ['tab' => 'jadwal'])
                ->with('flash_error', 'Tidak ada jadwal aktif yang dapat disimpan ke riwayat.');
        }

        $meta = cache()->get("fakultas_jadwal_meta_{$facultyId}", []);
        $tahunAjaran = trim((string) ($validated['tahun_ajaran'] ?? ($meta['tahun_ajaran'] ?? (date('Y').'/'.(date('Y') + 1)))));
        $semesterMode = $validated['semester_mode'] ?? ($meta['semester_mode'] ?? null);
        $periodeModeLabel = $semesterMode === 'genap' ? 'Genap' : ($semesterMode === 'ganjil' ? 'Ganjil' : '');
        $periodeLabel = trim("{$tahunAjaran} {$periodeModeLabel}");

        $snapshot = $this->buildSnapshotFromJadwals($jadwals, SavedSchedule::SCOPE_FAKULTAS);
        $totalJadwal = count($snapshot);
        $totalManual = count(array_filter($snapshot, fn (array $i) => ! empty($i['is_manual'])));
        $totalOtomatis = $totalJadwal - $totalManual;
        $totalSks = array_sum(array_map(fn (array $i) => (int) $i['sks'], $snapshot));

        $user = Auth::user();
        SavedSchedule::create([
            'scope_type' => SavedSchedule::SCOPE_FAKULTAS,
            'faculty_id' => $facultyId,
            'prodi_id' => null,
            'user_id' => $user?->id,
            'saved_by_name' => (string) ($user?->nama ?? 'Fakultas'),
            'saved_by_role' => (string) ($user?->role ?? UserRole::FAKULTAS),
            'title' => trim($validated['title']),
            'tahun_ajaran' => $tahunAjaran ?: null,
            'semester_mode' => $semesterMode,
            'periode_label' => $periodeLabel ?: null,
            'scope_label' => $faculty ? ($faculty->kode ? "Fakultas {$faculty->kode}" : $faculty->nama) : 'Fakultas',
            'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
            'total_jadwal' => $totalJadwal,
            'total_manual' => $totalManual,
            'total_otomatis' => $totalOtomatis,
            'total_sks' => $totalSks,
            'schedule_snapshot' => $snapshot,
        ]);

        return redirect()->route('fakultas.riwayat-jadwal.index')
            ->with('flash_success', "Jadwal \"{$validated['title']}\" ({$totalJadwal} kelas) berhasil disimpan ke Riwayat Jadwal!");
    }

    public function fakultasShow(SavedSchedule $savedSchedule): View
    {
        $this->authorizeSavedSchedule($savedSchedule, SavedSchedule::SCOPE_FAKULTAS);

        return $this->renderShowView(
            $savedSchedule,
            SavedSchedule::SCOPE_FAKULTAS,
            route('fakultas.riwayat-jadwal.index'),
            'fakultas.riwayat-jadwal.export',
            'fakultas.riwayat-jadwal.destroy',
            'riwayat-jadwal',
            'riwayat-jadwal',
            'fakultas-riwayat-jadwal'
        );
    }

    public function fakultasExport(Request $request, SavedSchedule $savedSchedule, ScheduleExportService $exporter): BinaryFileResponse
    {
        $this->authorizeSavedSchedule($savedSchedule, SavedSchedule::SCOPE_FAKULTAS);

        return $this->downloadExport($request, $savedSchedule, $exporter);
    }

    public function fakultasDestroy(SavedSchedule $savedSchedule): RedirectResponse
    {
        $this->authorizeSavedSchedule($savedSchedule, SavedSchedule::SCOPE_FAKULTAS);

        $title = $savedSchedule->title;
        $savedSchedule->delete();

        return redirect()->route('fakultas.riwayat-jadwal.index')
            ->with('flash_success', "Arsip jadwal \"{$title}\" berhasil dihapus dari riwayat.");
    }

    // =========================================================================
    // PRODI
    // =========================================================================

    public function prodiIndex(Request $request): View
    {
        $isAdminAllProdiMode = $this->isAdminUser();
        $allProdis = $isAdminAllProdiMode
            ? Prodi::where('status', 'ACTIVE')->orderBy('nama')->get()
            : collect();

        $baseQuery = SavedSchedule::with('prodi')->where('scope_type', SavedSchedule::SCOPE_PRODI);

        if ($isAdminAllProdiMode) {
            if ($request->filled('filter_prodi_id')) {
                $baseQuery->where('prodi_id', (int) $request->input('filter_prodi_id'));
            }
            $subtitle = 'Daftar arsip jadwal Program Studi yang telah disimpan (Mode Admin: seluruh Program Studi).';
        } else {
            $prodi = $this->resolveProdiForUser();
            $baseQuery->where('prodi_id', $prodi->id);
            $subtitle = "Daftar arsip jadwal Program Studi {$prodi->nama} yang telah disimpan. Anda dapat melihat kembali, mengekspor ke Excel/CSV, atau menghapus arsip.";
        }

        $totalArsip = (clone $baseQuery)->count();
        $latestArchive = (clone $baseQuery)->latest()->first();

        $query = (clone $baseQuery);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhere('periode_label', 'like', "%{$search}%")
                    ->orWhere('scope_label', 'like', "%{$search}%");
            });
        }

        if ($request->filled('semester_mode') && in_array($request->semester_mode, ['ganjil', 'genap'], true)) {
            $query->where('semester_mode', $request->semester_mode);
        }

        $histories = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(12)->withQueryString();

        return view('riwayat-jadwal.index', [
            'scopeType' => SavedSchedule::SCOPE_PRODI,
            'histories' => $histories,
            'totalArsip' => $totalArsip,
            'totalJadwalTerakhir' => $latestArchive?->total_jadwal ?? 0,
            'terakhirDisimpan' => $latestArchive?->created_at?->format('d M Y, H:i') ?? 'Belum ada',
            'backToPenjadwalanUrl' => route('prodi.penjadwalan', ['tab' => 'jadwal']),
            'indexRouteName' => 'prodi.riwayat-jadwal.index',
            'showRouteName' => 'prodi.riwayat-jadwal.show',
            'exportRouteName' => 'prodi.riwayat-jadwal.export',
            'destroyRouteName' => 'prodi.riwayat-jadwal.destroy',
            'sidebarActive' => 'riwayat-jadwal',
            'sidebarActiveFakultas' => 'riwayat-jadwal-prodi',
            'sidebarActiveAdmin' => 'prodi-riwayat-jadwal',
            'pageTitle' => 'Riwayat Jadwal Tersimpan — Prodi',
            'pageSubtitle' => $subtitle,
            'isAdminAllProdiMode' => $isAdminAllProdiMode,
            'allProdis' => $allProdis,
        ]);
    }

    public function storeProdi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:180',
            'tahun_ajaran' => 'nullable|string|max:30',
            'semester_mode' => 'nullable|in:ganjil,genap',
            'notes' => 'nullable|string|max:1000',
            'filter_prodi_id' => 'nullable|integer|exists:prodi,id',
        ], [
            'title.required' => 'Judul penyimpanan jadwal wajib diisi.',
        ]);

        $isAdmin = $this->isAdminUser();
        $filterProdiId = $request->filled('filter_prodi_id') ? (int) $request->input('filter_prodi_id') : null;
        $prodi = $this->resolveProdiForUser($filterProdiId);

        if ($prodi) {
            $prodiNames = $this->getProdiNames($prodi);
            $facultyId = (int) ($prodi->fakultas_id ?? $prodi->jurusan?->fakultas_id ?? 1);
            $scopeLabel = $prodi->nama;
            $meta = cache()->get("prodi_jadwal_meta_{$prodi->id}", []);
        } else {
            $allProdis = Prodi::where('status', 'ACTIVE')->get();
            if ($allProdis->isEmpty()) {
                $allProdis = Prodi::all();
            }
            $prodiNames = [];
            foreach ($allProdis as $p) {
                $prodiNames = array_merge($prodiNames, $this->getProdiNames($p));
            }
            $prodiNames = array_values(array_unique($prodiNames));
            $facultyId = (int) ($allProdis->first()?->fakultas_id ?? 1);
            $scopeLabel = 'Seluruh Program Studi';
            $meta = cache()->get('prodi_jadwal_meta_all', []);
        }

        $jadwals = ! empty($prodiNames)
            ? Jadwal::with([
                'rombel.mataKuliah',
                'rombel.dosenPengampu',
                'rombel.dosenAnggota1',
                'rombel.dosenAnggota2',
                'rombel.dosenAnggota3',
                'ruangan',
                'laboratory',
                'dosen',
                'dosenAnggota1',
                'dosenAnggota2',
                'dosenAnggota3',
            ])
                ->where('is_active', true)
                ->whereHas('rombel.mataKuliah', fn ($q) => $q->whereIn('prodi', $prodiNames))
                ->get()
            : collect();

        if ($jadwals->isEmpty()) {
            return redirect()->route('prodi.penjadwalan', ['tab' => 'jadwal'])
                ->with('flash_error', 'Tidak ada jadwal Prodi aktif yang dapat disimpan ke riwayat.');
        }

        $tahunAjaran = trim((string) ($validated['tahun_ajaran'] ?? ($meta['tahun_ajaran'] ?? (date('Y').'/'.(date('Y') + 1)))));
        $semesterMode = $validated['semester_mode'] ?? ($meta['semester_mode'] ?? null);
        $periodeModeLabel = $semesterMode === 'genap' ? 'Genap' : ($semesterMode === 'ganjil' ? 'Ganjil' : '');
        $periodeLabel = trim("{$tahunAjaran} {$periodeModeLabel}");

        $snapshot = $this->buildSnapshotFromJadwals($jadwals, SavedSchedule::SCOPE_PRODI);
        $totalJadwal = count($snapshot);
        $totalManual = count(array_filter($snapshot, fn (array $i) => ! empty($i['is_manual'])));
        $totalOtomatis = $totalJadwal - $totalManual;
        $totalSks = array_sum(array_map(fn (array $i) => (int) $i['sks'], $snapshot));

        $user = Auth::user();
        SavedSchedule::create([
            'scope_type' => SavedSchedule::SCOPE_PRODI,
            'faculty_id' => $facultyId,
            'prodi_id' => $prodi?->id,
            'user_id' => $user?->id,
            'saved_by_name' => (string) ($user?->nama ?? ($isAdmin ? 'Admin' : 'Prodi')),
            'saved_by_role' => (string) ($user?->role ?? UserRole::PRODI),
            'title' => trim($validated['title']),
            'tahun_ajaran' => $tahunAjaran ?: null,
            'semester_mode' => $semesterMode,
            'periode_label' => $periodeLabel ?: null,
            'scope_label' => $scopeLabel,
            'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
            'total_jadwal' => $totalJadwal,
            'total_manual' => $totalManual,
            'total_otomatis' => $totalOtomatis,
            'total_sks' => $totalSks,
            'schedule_snapshot' => $snapshot,
        ]);

        return redirect()->route('prodi.riwayat-jadwal.index')
            ->with('flash_success', "Jadwal \"{$validated['title']}\" ({$totalJadwal} kelas) berhasil disimpan ke Riwayat Jadwal!");
    }

    public function prodiShow(SavedSchedule $savedSchedule): View
    {
        $this->authorizeSavedSchedule($savedSchedule, SavedSchedule::SCOPE_PRODI);

        return $this->renderShowView(
            $savedSchedule,
            SavedSchedule::SCOPE_PRODI,
            route('prodi.riwayat-jadwal.index'),
            'prodi.riwayat-jadwal.export',
            'prodi.riwayat-jadwal.destroy',
            'riwayat-jadwal',
            'riwayat-jadwal-prodi',
            'prodi-riwayat-jadwal'
        );
    }

    public function prodiExport(Request $request, SavedSchedule $savedSchedule, ScheduleExportService $exporter): BinaryFileResponse
    {
        $this->authorizeSavedSchedule($savedSchedule, SavedSchedule::SCOPE_PRODI);

        return $this->downloadExport($request, $savedSchedule, $exporter);
    }

    public function prodiDestroy(SavedSchedule $savedSchedule): RedirectResponse
    {
        $this->authorizeSavedSchedule($savedSchedule, SavedSchedule::SCOPE_PRODI);

        $title = $savedSchedule->title;
        $savedSchedule->delete();

        return redirect()->route('prodi.riwayat-jadwal.index')
            ->with('flash_success', "Arsip jadwal \"{$title}\" berhasil dihapus dari riwayat.");
    }

    // =========================================================================
    // SHARED HELPERS
    // =========================================================================

    private function renderShowView(
        SavedSchedule $savedSchedule,
        string $scopeType,
        string $backToHistoryUrl,
        string $exportRouteName,
        string $destroyRouteName,
        string $sidebarActive,
        string $sidebarActiveFakultas,
        string $sidebarActiveAdmin
    ): View {
        $items = collect($savedSchedule->snapshot_items);
        $itemsBySemester = $items
            ->groupBy(fn (array $item) => (int) ($item['semester'] ?? 1))
            ->sortKeys();

        $semesterKeys = $itemsBySemester->keys()->values()->all();
        $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        if ($items->contains(fn (array $item) => ($item['hari'] ?? '') === 'Sabtu')) {
            $hariList[] = 'Sabtu';
        }

        return view('riwayat-jadwal.show', compact(
            'savedSchedule',
            'scopeType',
            'items',
            'itemsBySemester',
            'semesterKeys',
            'hariList',
            'backToHistoryUrl',
            'exportRouteName',
            'destroyRouteName',
            'sidebarActive',
            'sidebarActiveFakultas',
            'sidebarActiveAdmin'
        ));
    }

    private function downloadExport(
        Request $request,
        SavedSchedule $savedSchedule,
        ScheduleExportService $exporter
    ): BinaryFileResponse {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        if ($format === 'csv') {
            $path = $exporter->exportToCsv($savedSchedule);
            $filename = $exporter->buildFilename($savedSchedule, 'csv');

            return response()->download($path, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ])->deleteFileAfterSend(true);
        }

        $path = $exporter->exportToXlsx($savedSchedule);
        $filename = $exporter->buildFilename($savedSchedule, 'xlsx');

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
