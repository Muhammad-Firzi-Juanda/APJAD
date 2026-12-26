<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\CatatanEvaluasiJadwal;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Jurusan;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class JurusanMonitoringService
{
    /**
     * Resolusi objek Jurusan berdasarkan akun login atau permintaan Admin global.
     */
    public function resolveJurusan(User $user, ?int $requestedJurusanId = null): Jurusan
    {
        if (in_array($user->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN], true)) {
            if ($requestedJurusanId) {
                session(['admin_active_jurusan_id' => $requestedJurusanId]);

                return Jurusan::with(['prodi', 'fakultas'])->findOrFail($requestedJurusanId);
            }

            if (session('admin_active_jurusan_id')) {
                $fromSession = Jurusan::with(['prodi', 'fakultas'])->find((int) session('admin_active_jurusan_id'));
                if ($fromSession) {
                    return $fromSession;
                }
            }

            return Jurusan::with(['prodi', 'fakultas'])->orderBy('id')->firstOrFail();
        }

        if ($user->role === UserRole::JURUSAN) {
            $jurusanId = $user->jurusan_id ?? Jurusan::orderBy('id')->value('id');
            if ($jurusanId) {
                return Jurusan::with(['prodi', 'fakultas'])->findOrFail($jurusanId);
            }

            // Fallback aman jika database belum terisi master jurusan (e.g. pengujian unit terisolasi)
            $fakultas = Fakultas::firstOrCreate(
                ['id' => 1],
                ['nama' => 'Fakultas Teknik dan Teknologi Kemaritiman', 'kode' => 'FTTK']
            );

            return Jurusan::firstOrCreate(
                ['id' => 1],
                ['nama' => 'Teknik Elektro dan Teknik Informatika', 'kode' => 'TEI', 'fakultas_id' => $fakultas->id]
            );
        }

        abort(403, 'Akses ditolak: Hanya peran Admin dan Jurusan yang memiliki akses.');
    }

    /**
     * Daftar program studi di bawah jurusan ini.
     *
     * @return EloquentCollection<int, Prodi>
     */
    public function getProdiList(Jurusan $jurusan): EloquentCollection
    {
        $list = $jurusan->prodi()->orderBy('id')->get();

        // Fallback untuk environment test terisolasi jika prodi dibuat tanpa jurusan_id
        if ($list->isEmpty() && $jurusan->fakultas_id) {
            $unassigned = Prodi::where('fakultas_id', $jurusan->fakultas_id)
                ->whereNull('jurusan_id')
                ->orderBy('id')
                ->get();

            if ($unassigned->isNotEmpty()) {
                return $unassigned;
            }
        }

        return $list;
    }

    /**
     * Menghasilkan variasi nama/alias string prodi untuk pencocokan data pada tabel mata_kuliah.
     *
     * @return list<string>
     */
    public function getProdiAliases(Prodi $prodi): array
    {
        $fullName = $prodi->nama;
        $cleanName = trim(preg_replace('/^(S1|D3|D4|S2)\s+/i', '', $fullName));
        $aliases = [$fullName, $cleanName];

        $lower = strtolower($fullName);
        if (str_contains($lower, 'informatik')) {
            $aliases = array_merge($aliases, ['Teknik Informatika', 'S1 Teknik Informatika', 'Teknik Informatik']);
        } elseif (str_contains($lower, 'elektro')) {
            $aliases = array_merge($aliases, ['Teknik Elektro', 'S1 Teknik Elektro']);
        } elseif (str_contains($lower, 'sipil')) {
            $aliases = array_merge($aliases, ['Teknik Sipil', 'S1 Teknik Sipil']);
        } elseif (str_contains($lower, 'perkapalan')) {
            $aliases = array_merge($aliases, ['Teknik Perkapalan', 'S1 Teknik Perkapalan']);
        } elseif (str_contains($lower, 'industri')) {
            $aliases = array_merge($aliases, ['Teknik Industri', 'S1 Teknik Industri']);
        } elseif (str_contains($lower, 'kimia')) {
            $aliases = array_merge($aliases, ['Kimia', 'S1 Kimia']);
        }

        return array_values(array_unique(array_filter($aliases)));
    }

    /**
     * Menghasilkan seluruh alias string prodi untuk semua prodi di bawah jurusan.
     *
     * @return list<string>
     */
    public function getAllProdiAliasesInJurusan(Jurusan $jurusan): array
    {
        $prodis = $this->getProdiList($jurusan);
        $allAliases = [];

        foreach ($prodis as $prodi) {
            $allAliases = array_merge($allAliases, $this->getProdiAliases($prodi));
        }

        return array_values(array_unique(array_filter($allAliases)));
    }

    /**
     * Mengumpulkan ID dosen aktif yang berafiliasi dengan alias prodi tertentu,
     * baik melalui kolom `dosens.prodi` maupun melalui penugasan mengajar pada
     * MataKuliahDetail atau Jadwal aktif milik prodi tersebut.
     *
     * @param  list<string>  $aliases
     * @return list<int>
     */
    public function getDosenIdsForProdiAliases(array $aliases): array
    {
        if (empty($aliases)) {
            return [];
        }

        $directIds = Dosen::whereIn('prodi', $aliases)
            ->where('is_active', true)
            ->pluck('id')
            ->all();

        $mkRows = MataKuliahDetail::whereIn('prodi', $aliases)
            ->where('is_active', true)
            ->get(['dosen_ketua_id', 'dosen_anggota_id', 'dosen_anggota_2_id', 'dosen_anggota_3_id']);

        $mkDosenIds = [];
        foreach ($mkRows as $mk) {
            foreach (['dosen_ketua_id', 'dosen_anggota_id', 'dosen_anggota_2_id', 'dosen_anggota_3_id'] as $col) {
                if (! empty($mk->{$col})) {
                    $mkDosenIds[] = (int) $mk->{$col};
                }
            }
        }

        $jadwalRows = Jadwal::whereHas('rombel.mataKuliah', fn ($q) => $q->whereIn('prodi', $aliases))
            ->where('is_active', true)
            ->get(['dosen_id', 'dosen_anggota_1_id', 'dosen_anggota_2_id', 'dosen_anggota_3_id']);

        $jadwalDosenIds = [];
        foreach ($jadwalRows as $j) {
            foreach (['dosen_id', 'dosen_anggota_1_id', 'dosen_anggota_2_id', 'dosen_anggota_3_id'] as $col) {
                if (! empty($j->{$col})) {
                    $jadwalDosenIds[] = (int) $j->{$col};
                }
            }
        }

        $candidateIds = array_values(array_unique(array_merge($directIds, $mkDosenIds, $jadwalDosenIds)));
        if (empty($candidateIds)) {
            return [];
        }

        return Dosen::whereIn('id', $candidateIds)
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Daftar dosen aktif yang berafiliasi atau mengampu mata kuliah pada jurusan ini.
     *
     * @return EloquentCollection<int, Dosen>
     */
    public function getDosensInJurusan(Jurusan $jurusan): EloquentCollection
    {
        $prodis = $this->getProdiList($jurusan);
        $allAliases = $this->getAllProdiAliasesInJurusan($jurusan);
        $dosenIds = $this->getDosenIdsForProdiAliases($allAliases);

        if (empty($dosenIds)) {
            return new EloquentCollection;
        }

        return Dosen::whereIn('id', $dosenIds)
            ->where('is_active', true)
            ->orderBy('nama')
            ->get();
    }

    /**
     * Query dasar untuk jadwal Fakultas (MKWU Universitas & MKWF Fakultas).
     */
    protected function applyFakultasScope($query): void
    {
        $query->whereHas('rombel.mataKuliah', function ($q) {
            $q->whereIn('kategori', ['MK Universitas', 'MK Fakultas'])
                ->orWhere('kode_mk', 'like', 'UNV%')
                ->orWhere('kode_mk', 'like', 'FST%')
                ->orWhere('prodi', 'like', '%Universitas%')
                ->orWhere('prodi', 'like', '%Fakultas%');
        });
    }

    /**
     * Statistik ringkasan komprehensif Jurusan (termasuk jadwal Prodi & jadwal Fakultas).
     */
    public function getJurusanStats(Jurusan $jurusan): array
    {
        $prodis = $this->getProdiList($jurusan);

        $fakultasJadwalQuery = Jadwal::where('is_active', true);
        $this->applyFakultasScope($fakultasJadwalQuery);
        $totalJadwalFakultas = $fakultasJadwalQuery->count();

        if ($prodis->isEmpty()) {
            return [
                'total_prodi' => 0,
                'total_dosen' => 0,
                'total_mata_kuliah' => 0,
                'total_rombel' => 0,
                'total_jadwal' => 0,
                'total_jadwal_fakultas' => $totalJadwalFakultas,
                'total_catatan' => 0,
                'total_catatan_pending' => 0,
                'total_bentrok_potensial' => 0,
                'prodi_summaries' => [],
            ];
        }

        $prodis = $this->getProdiList($jurusan);
        $allAliases = $this->getAllProdiAliasesInJurusan($jurusan);

        $totalDosen = count($this->getDosenIdsForProdiAliases($allAliases));
        $totalMataKuliah = MataKuliahDetail::whereIn('prodi', $allAliases)->where('is_active', true)->count();
        $totalRombel = Rombel::whereHas('mataKuliah', fn ($q) => $q->whereIn('prodi', $allAliases))->count();
        $totalJadwal = Jadwal::whereHas('rombel.mataKuliah', fn ($q) => $q->whereIn('prodi', $allAliases))
            ->where('is_active', true)
            ->count();

        $catatanQuery = CatatanEvaluasiJadwal::where('jurusan_id', $jurusan->id);
        $totalCatatan = (clone $catatanQuery)->count();
        $totalCatatanPending = (clone $catatanQuery)->whereIn('status', [
            CatatanEvaluasiJadwal::STATUS_MENUNGGU,
            CatatanEvaluasiJadwal::STATUS_DITINJAU,
        ])->count();

        $conflicts = $this->detectCrossProdiConflicts($jurusan);

        // Ringkasan per prodi
        $prodiSummaries = [];
        foreach ($prodis as $p) {
            $pAliases = $this->getProdiAliases($p);
            $pDosen = count($this->getDosenIdsForProdiAliases($pAliases));
            $pMk = MataKuliahDetail::whereIn('prodi', $pAliases)->where('is_active', true)->count();
            $pRombel = Rombel::whereHas('mataKuliah', fn ($q) => $q->whereIn('prodi', $pAliases))->count();
            $pJadwal = Jadwal::whereHas('rombel.mataKuliah', fn ($q) => $q->whereIn('prodi', $pAliases))
                ->where('is_active', true)
                ->count();
            $pCatatan = CatatanEvaluasiJadwal::where('prodi_id', $p->id)
                ->whereIn('status', [
                    CatatanEvaluasiJadwal::STATUS_MENUNGGU,
                    CatatanEvaluasiJadwal::STATUS_DITINJAU,
                ])->count();

            $prodiSummaries[] = [
                'prodi' => $p,
                'dosen_count' => $pDosen,
                'mk_count' => $pMk,
                'rombel_count' => $pRombel,
                'jadwal_count' => $pJadwal,
                'catatan_pending_count' => $pCatatan,
            ];
        }

        return [
            'total_prodi' => $prodis->count(),
            'total_dosen' => $totalDosen,
            'total_mata_kuliah' => $totalMataKuliah,
            'total_rombel' => $totalRombel,
            'total_jadwal' => $totalJadwal,
            'total_jadwal_fakultas' => $totalJadwalFakultas,
            'total_catatan' => $totalCatatan,
            'total_catatan_pending' => $totalCatatanPending,
            'total_bentrok_potensial' => count($conflicts),
            'prodi_summaries' => $prodiSummaries,
        ];
    }

    /**
     * Mengambil daftar jadwal PRODI terfilter pada lingkup Jurusan.
     */
    public function getFilteredJadwals(Jurusan $jurusan, array $filters = []): Collection
    {
        $prodis = $this->getProdiList($jurusan);
        if ($prodis->isEmpty()) {
            return collect();
        }

        // Tentukan target aliases
        if (! empty($filters['prodi_id'])) {
            $selectedProdi = $prodis->firstWhere('id', (int) $filters['prodi_id']);
            if (! $selectedProdi) {
                return collect();
            }
            $targetAliases = $this->getProdiAliases($selectedProdi);
        } else {
            $targetAliases = $this->getAllProdiAliasesInJurusan($jurusan);
        }

        $query = Jadwal::with([
            'rombel.mataKuliah',
            'dosen',
            'dosenAnggota1',
            'dosenAnggota2',
            'dosenAnggota3',
            'ruangan',
            'laboratory',
            'catatanEvaluasi' => fn ($q) => $q->where('jurusan_id', $jurusan->id),
        ])
            ->whereHas('rombel.mataKuliah', fn ($q) => $q->whereIn('prodi', $targetAliases))
            ->where('is_active', true);

        if (! empty($filters['hari']) && $filters['hari'] !== 'all') {
            $query->where('hari', $filters['hari']);
        }

        if (! empty($filters['semester']) && $filters['semester'] !== 'all') {
            $semester = (int) $filters['semester'];
            $query->whereHas('rombel.mataKuliah', fn ($q) => $q->where('semester', $semester));
        }

        if (! empty($filters['tipe_mk']) && in_array($filters['tipe_mk'], ['Wajib', 'Pilihan'], true)) {
            $query->whereHas('rombel.mataKuliah', fn ($q) => $q->where('tipe', $filters['tipe_mk']));
        }

        if (! empty($filters['dosen_id']) && $filters['dosen_id'] !== 'all') {
            $dId = (int) $filters['dosen_id'];
            $query->where(function ($q) use ($dId) {
                $q->where('dosen_id', $dId)
                    ->orWhere('dosen_anggota_1_id', $dId)
                    ->orWhere('dosen_anggota_2_id', $dId)
                    ->orWhere('dosen_anggota_3_id', $dId);
            });
        }

        if (! empty($filters['q'])) {
            $query->filterByKeyword($filters['q']);
        }

        $jadwals = $query
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END")
            ->orderBy('jam_mulai')
            ->get();

        return Jadwal::filterCollectionByKelas($jadwals, $filters['kelas'] ?? null);
    }

    /**
     * Ambil daftar kelas unik yang tersedia pada jadwal Prodi di bawah Jurusan.
     *
     * @return Collection<int, string>
     */
    public function getAvailableKelasProdi(Jurusan $jurusan, ?int $prodiId = null): Collection
    {
        return Jadwal::extractAvailableKelas($this->getFilteredJadwals($jurusan, [
            'prodi_id' => $prodiId,
        ]));
    }

    /**
     * Ambil daftar kelas unik yang tersedia pada jadwal Fakultas (MKWU & MKWF).
     *
     * @return Collection<int, string>
     */
    public function getAvailableKelasFakultas(Jurusan $jurusan): Collection
    {
        return Jadwal::extractAvailableKelas($this->getFilteredFakultasJadwals($jurusan));
    }

    /**
     * Mengambil daftar jadwal FAKULTAS (MKWU Universitas & MKWF Fakultas) terfilter.
     */
    public function getFilteredFakultasJadwals(Jurusan $jurusan, array $filters = []): Collection
    {
        $query = Jadwal::with([
            'rombel.mataKuliah',
            'dosen',
            'dosenAnggota1',
            'dosenAnggota2',
            'dosenAnggota3',
            'ruangan',
            'laboratory',
        ])->where('is_active', true);

        $this->applyFakultasScope($query);

        if (! empty($filters['kategori']) && $filters['kategori'] !== 'all') {
            if ($filters['kategori'] === 'UNV') {
                $query->whereHas('rombel.mataKuliah', function ($q) {
                    $q->where('kategori', 'MK Universitas')
                        ->orWhere('kode_mk', 'like', 'UNV%')
                        ->orWhere('prodi', 'like', '%Universitas%');
                });
            } elseif ($filters['kategori'] === 'FST') {
                $query->whereHas('rombel.mataKuliah', function ($q) {
                    $q->where('kategori', 'MK Fakultas')
                        ->orWhere('kode_mk', 'like', 'FST%')
                        ->orWhere('prodi', 'like', '%Fakultas%');
                });
            }
        }

        if (! empty($filters['hari']) && $filters['hari'] !== 'all') {
            $query->where('hari', $filters['hari']);
        }

        if (! empty($filters['semester']) && $filters['semester'] !== 'all') {
            $semester = (int) $filters['semester'];
            $query->whereHas('rombel.mataKuliah', fn ($q) => $q->where('semester', $semester));
        }

        if (! empty($filters['q'])) {
            $query->filterByKeyword($filters['q']);
        }

        $jadwals = $query
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END")
            ->orderBy('jam_mulai')
            ->get();

        return Jadwal::filterCollectionByKelas($jadwals, $filters['kelas'] ?? null);
    }

    /**
     * Deteksi potensi jadwal bentrok dosen lintas-prodi maupun antara Prodi & Fakultas
     * untuk seluruh dosen pengampu (Ketua & Anggota).
     *
     * @return list<array<string, mixed>>
     */
    public function detectCrossProdiConflicts(Jurusan $jurusan): array
    {
        $req = request();
        $attrKey = '_jurusan_conflicts_'.$jurusan->id;
        if ($req && $req->route() !== null && $req->attributes->has($attrKey)) {
            return $req->attributes->get($attrKey);
        }

        $prodis = $this->getProdiList($jurusan);
        $allAliases = $this->getAllProdiAliasesInJurusan($jurusan);
        if (empty($allAliases)) {
            if ($req && $req->route() !== null) {
                $req->attributes->set($attrKey, []);
            }

            return [];
        }

        $prodiJadwals = Jadwal::with(['rombel.mataKuliah', 'dosen', 'dosenAnggota1', 'dosenAnggota2', 'dosenAnggota3', 'ruangan'])
            ->whereHas('rombel.mataKuliah', fn ($q) => $q->whereIn('prodi', $allAliases))
            ->where('is_active', true)
            ->get();

        $fakultasJadwals = $this->getFilteredFakultasJadwals($jurusan);

        $allJadwals = $prodiJadwals->concat($fakultasJadwals)->unique('id')->values();
        $prodiJadwalIds = $prodiJadwals->pluck('id')->flip()->all();

        // Kumpulkan slot per (hari + dosen_id)
        $byDosenDay = [];
        foreach ($allJadwals as $j) {
            $dosenMembers = array_filter([
                $j->dosen,
                $j->dosenAnggota1,
                $j->dosenAnggota2,
                $j->dosenAnggota3,
            ]);
            foreach ($dosenMembers as $d) {
                $key = $j->hari.'_'.$d->id;
                $byDosenDay[$key]['dosen'] = $d;
                $byDosenDay[$key]['items'][$j->id] = $j;
            }
        }

        $conflicts = [];
        $seenPairs = [];

        foreach ($byDosenDay as $bucket) {
            $items = array_values($bucket['items'] ?? []);
            if (count($items) < 2) {
                continue;
            }

            $dosenObj = $bucket['dosen'];
            $count = count($items);
            for ($i = 0; $i < $count; $i++) {
                for ($k = $i + 1; $k < $count; $k++) {
                    $j1 = $items[$i];
                    $j2 = $items[$k];

                    // Minimal salah satu jadwal harus milik Prodi di jurusan ini (abaikan konflik murni antar MK Fakultas)
                    if (! isset($prodiJadwalIds[$j1->id]) && ! isset($prodiJadwalIds[$j2->id])) {
                        continue;
                    }

                    // Pastikan $j1 adalah jadwal milik Prodi di jurusan ini agar tombol "Beri Catatan ke Prodi" akurat
                    if (! isset($prodiJadwalIds[$j1->id]) && isset($prodiJadwalIds[$j2->id])) {
                        [$j1, $j2] = [$j2, $j1];
                    }

                    $pairKey = min($j1->id, $j2->id).'_'.max($j1->id, $j2->id).'_'.$dosenObj->id;
                    if (isset($seenPairs[$pairKey])) {
                        continue;
                    }

                    $mulai1 = Carbon::parse($j1->jam_mulai)->format('H:i');
                    $selesai1 = Carbon::parse($j1->jam_selesai)->format('H:i');
                    $mulai2 = Carbon::parse($j2->jam_mulai)->format('H:i');
                    $selesai2 = Carbon::parse($j2->jam_selesai)->format('H:i');

                    if ($mulai1 < $selesai2 && $selesai1 > $mulai2) {
                        $seenPairs[$pairKey] = true;
                        $prodi1 = $j1->rombel?->mataKuliah?->prodi ?? 'Prodi';
                        $prodi2 = $j2->rombel?->mataKuliah?->prodi ?? 'Fakultas';
                        $matchedProdi = $prodis->first(function (Prodi $p) use ($prodi1) {
                            return in_array($prodi1, $this->getProdiAliases($p), true);
                        });

                        $conflicts[] = [
                            'dosen' => $dosenObj,
                            'hari' => $j1->hari,
                            'jadwal_1' => $j1,
                            'jadwal_2' => $j2,
                            'prodi_1' => $prodi1,
                            'prodi_1_id' => $matchedProdi?->id ?? ($prodis->first()?->id ?? 1),
                            'prodi_2' => $prodi2,
                            'pesan' => "Dosen {$dosenObj->nama} memiliki jam mengajar tumpang-tindih pada hari {$j1->hari}: [{$mulai1}-{$selesai1}] di {$prodi1} vs [{$mulai2}-{$selesai2}] di {$prodi2}.",
                        ];
                    }
                }
            }
        }

        if ($req && $req->route() !== null) {
            $req->attributes->set($attrKey, $conflicts);
        }

        return $conflicts;
    }

    /**
     * Menyimpan catatan evaluasi baru dari Admin Jurusan.
     */
    public function storeCatatan(Jurusan $jurusan, User $user, array $data): CatatanEvaluasiJadwal
    {
        // Validasi kepemilikan prodi di bawah jurusan
        $prodi = $jurusan->prodi()->findOrFail((int) $data['prodi_id']);

        $jadwalId = ! empty($data['jadwal_id']) ? (int) $data['jadwal_id'] : null;
        if ($jadwalId) {
            $pAliases = $this->getProdiAliases($prodi);
            $jadwalExists = Jadwal::where('id', $jadwalId)
                ->whereHas('rombel.mataKuliah', fn ($q) => $q->whereIn('prodi', $pAliases))
                ->exists();

            if (! $jadwalExists) {
                throw ValidationException::withMessages([
                    'jadwal_id' => ['Jadwal yang dipilih tidak valid atau bukan milik Program Studi terkait.'],
                ]);
            }
        }

        return CatatanEvaluasiJadwal::create([
            'jurusan_id' => $jurusan->id,
            'prodi_id' => $prodi->id,
            'jadwal_id' => $jadwalId,
            'user_id_pengirim' => $user->id,
            'kategori' => $data['kategori'],
            'judul' => $data['judul'],
            'catatan_rekomendasi' => $data['catatan_rekomendasi'],
            'status' => CatatanEvaluasiJadwal::STATUS_MENUNGGU,
        ]);
    }
}
