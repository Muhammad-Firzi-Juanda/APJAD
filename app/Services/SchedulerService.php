<?php

namespace App\Services;

use App\Models\Jadwal;
use App\Models\Laboratory;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\Room;
use App\Models\Ruangan;
use App\Models\StudyProgramLaboratory;
use App\Models\StudyProgramRoom;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Metode: Greedy Berurutan + First-Fit Slot dengan validasi interval dan optimasi.
 *
 * Aturan yang ditegakkan:
 *  1. Bentrok kelas  : satu cohort (prodi+semester) tidak boleh punya 2 MK pada waktu yang sama.
 *  2. Dosen ketua    : tidak boleh bentrok di MK mana pun (hierarki IPV #1).
 *  3. Dosen anggota  : tidak boleh bentrok juga, namun bergantian dengan ketua.
 *  4. Slot berurutan : mulai 07:30 -> 10:00 -> 13:00 -> 14:50 -> 15:30.
 *  5. MK pilihan     : dibagi ke MAKS_PILIHAN kelompok slot. MK dalam satu
 *                      kelompok sharing slot sehingga saling bentrok; antar
 *                      kelompok memakai slot berbeda. Mahasiswa hanya boleh
 *                      mengambil 1 MK per kelompok, jadi maksimal 2 MK pilihan.
 *  6. Ruangan        : tidak boleh dipakai dua kelas pada waktu yang sama.
 *
 * Improvement:
 *  - Validasi resource sebelum generate
 *  - Scoring system untuk slot selection
 *  - Prioritas MK berdasarkan kompleksitas
 *  - Distribusi dosen yang lebih merata
 *  - Conflict resolution dengan backtracking
 */
class SchedulerService
{
    public const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

    /** Jam mulai slot. Slot berikutnya selalu >= slot ini. */
    public const SLOT_MULAI = ['07:30', '10:00', '13:00', '14:50', '15:30'];

    public const PERIOD_SLOTS = [
        '07:30', '08:20', '09:10', '10:00', '10:50',
        '13:00', '13:50', '14:40', '15:30', '16:20',
    ];

    public const MAKS_PILIHAN = 2;

    protected array $hariTersedia = [];

    protected array $slotMulaiTersedia = [];

    protected array $customSlotMulai = [];

    protected array $log = [];

    protected array $peringatan = [];

    protected array $kegagalan = [];

    protected array $slotPilihan = [];

    /** @var array<int,array{hari:string,ruangan_id:int,mulai:int,selesai:int}> */
    protected array $pakaiRuangan = [];

    /** @var array<int,array<int,array{hari:string,mulai:int,selesai:int}>> */
    protected array $pakaiDosen = [];

    /** @var array<int,array<int,array{hari:string,mulai:int,selesai:int}>> */
    protected array $pakaiDosenKetua = [];

    /** @var array<string,array<int,array{hari:string,mulai:int,selesai:int}>> */
    protected array $kunciCohort = [];

    protected array $tersimpan = [];

    /** @var list<int> */
    protected array $generatedJadwalIds = [];

    /** @var list<int>|null */
    protected ?array $allowedClassroomIds = null;

    /** @var list<int>|null */
    protected ?array $allowedLabIds = null;

    protected bool $strictProdiAllocation = false;

    protected bool $isFakultasScope = false;

    protected bool $allowFakultasClassrooms = true;

    public function generate(int $semester, ?string $prodi = 'Informatika', array $options = []): array
    {
        return DB::transaction(function () use ($semester, $prodi, $options) {
            $this->reset($semester, $prodi, $options);

            $mk = $this->ambilMk($semester, $prodi);

            if ($mk->isEmpty()) {
                return $this->hasil($semester, 0, 'Belum ada mata kuliah aktif untuk semester ini.');
            }

            // Validasi resource sebelum generate
            $validasi = $this->validasiResource($mk, $semester, $prodi);
            if (! $validasi['status']) {
                return $this->hasil($semester, 0, $validasi['pesan']);
            }

            $cohort = $this->namaCohort($prodi, $semester);
            $wajibRaw = $mk->where('tipe', 'Wajib')->values();
            $pilihan = $mk->where('tipe', 'Pilihan')->values();

            // Evaluasi multi-kandidat: bandingkan beberapa strategi susunan jadwal valid
            // lalu pilih kandidat dengan skor efisiensi keseluruhan terbaik (minim jam kosong dosen & mahasiswa)
            $bestStrategy = 'default';
            $evaluatedCandidates = 1;

            if ($wajibRaw->count() >= 3) {
                $strategies = ['default', 'cohort_first', 'dosen_first'];
                $bestFitness = PHP_INT_MIN;
                $evaluatedCandidates = count($strategies);

                foreach ($strategies as $strategy) {
                    DB::beginTransaction();
                    try {
                        $this->reset($semester, $prodi, $options);
                        $this->jalankanPenempatan($wajibRaw, $pilihan, $prodi, $cohort, $semester, $strategy);
                        $eval = $this->hitungSkorEfisiensiJadwal();
                        $fitness = $eval['skor'];

                        if ($fitness > $bestFitness) {
                            $bestFitness = $fitness;
                            $bestStrategy = $strategy;
                        }
                    } finally {
                        DB::rollBack();
                    }
                }

                // Jalankan ulang strategi terbaik untuk disimpan secara permanen
                $this->reset($semester, $prodi, $options);
            }

            $this->jalankanPenempatan($wajibRaw, $pilihan, $prodi, $cohort, $semester, $bestStrategy);

            $efisiensi = $this->hitungSkorEfisiensiJadwal();
            $this->log[] = sprintf(
                'OPTIMASI | Kandidat dievaluasi: %d | Strategi terpilih: %s | Skor efisiensi: %d | Gap panjang dosen: %d | Gap panjang mahasiswa: %d',
                $evaluatedCandidates,
                $bestStrategy,
                $efisiensi['skor'],
                $efisiensi['gap_panjang_dosen'],
                $efisiensi['gap_panjang_mahasiswa']
            );

            // Hitung statistik hasil
            $statistik = $this->hitungStatistik($mk, count($this->tersimpan));
            $statistik['skor_efisiensi'] = $efisiensi['skor'];
            $statistik['strategi_terpilih'] = $bestStrategy;
            $statistik['kandidat_dievaluasi'] = $evaluatedCandidates;
            $statistik['gap_panjang_dosen'] = $efisiensi['gap_panjang_dosen'];
            $statistik['gap_panjang_mahasiswa'] = $efisiensi['gap_panjang_mahasiswa'];

            return $this->hasil($semester, count($this->tersimpan), null, $statistik);
        });
    }

    protected function jalankanPenempatan(
        Collection $wajibRaw,
        Collection $pilihan,
        ?string $prodi,
        string $cohort,
        int $semester,
        string $strategy = 'default'
    ): void {
        $wajib = $this->urutkanMkWajib($wajibRaw, $strategy);

        foreach ($wajib as $m) {
            $mCohorts = $this->cohortsUntukMk($m, $prodi);
            $this->tempatkan($m, $mCohorts);
        }

        if ($pilihan->isNotEmpty()) {
            $this->tempatkanPilihan($pilihan, $cohort, $semester);
        }

        // Post-placement local search: rapatkan jadwal pada hari yang sama untuk Dosen Ketua yang sama
        // (atau pindahkan ke hari berikutnya jika tidak bisa berderet tanpa jeda jauh)
        if (count($this->generatedJadwalIds) >= 1) {
            $perbaikan = $this->optimasiKedekatanDosenKetua($this->generatedJadwalIds);
            if ($perbaikan > 0) {
                $this->muatUlangStateSetelahOptimasi();
                $this->log[] = sprintf(
                    'OPTIMASI DOSEN KETUA | %d penyesuaian slot/tukar jadwal dilakukan agar kelas dosen ketua yang sama saling berderet atau berlanjut ke hari berikutnya tanpa jeda jauh.',
                    $perbaikan
                );
            }
        }
    }

    /**
     * Evaluasi kualitas keseluruhan kandidat jadwal (soft constraints):
     * - Kelengkapan MK terjadwal (prioritas tertinggi)
     * - Meminimalkan jam kosong (idle gap) bagi dosen ketua & dosen anggota dalam satu hari
     * - Meminimalkan jam kosong (idle gap) bagi mahasiswa (cohort) dalam satu hari
     * - Kedekatan mata kuliah yang saling berkaitan
     *
     * @return array{skor: int, gap_panjang_dosen: int, gap_panjang_mahasiswa: int}
     */
    protected function hitungSkorEfisiensiJadwal(): array
    {
        $skor = count($this->tersimpan) * 1000;
        $gapPanjangDosen = 0;
        $gapPanjangMahasiswa = 0;

        // 1. Evaluasi gap jadwal Dosen (Ketua & Anggota) per hari
        foreach ($this->pakaiDosen as $slots) {
            $perHari = [];
            foreach ($slots as $s) {
                $perHari[$s['hari']][] = $s;
            }
            foreach ($perHari as $daySlots) {
                if (count($daySlots) < 2) {
                    continue;
                }
                usort($daySlots, fn ($a, $b) => $a['mulai'] <=> $b['mulai']);
                for ($i = 1; $i < count($daySlots); $i++) {
                    $gap = $this->hitungEffectiveGap(
                        (string) ($daySlots[$i]['hari'] ?? ''),
                        (int) $daySlots[$i - 1]['selesai'],
                        (int) $daySlots[$i]['mulai']
                    );
                    if ($gap <= 30) {
                        $skor += 35;
                    } elseif ($gap <= 60) {
                        $skor += 15;
                    } elseif ($gap >= 180) {
                        $skor -= 90;
                        $gapPanjangDosen++;
                    } elseif ($gap > 120) {
                        $skor -= 55;
                        $gapPanjangDosen++;
                    }
                }
            }
        }

        // 1b. Bobot khusus untuk kedekatan jadwal Dosen Ketua pada hari yang sama (termasuk lintas semester / manual)
        $ketuaPerHari = [];
        foreach ($this->pakaiDosenKetua as $dosenId => $slots) {
            foreach ($slots as $slot) {
                $ketuaPerHari[$dosenId][$slot['hari']][] = $slot;
            }
        }
        foreach ($ketuaPerHari as $hariMap) {
            foreach ($hariMap as $hari => $daySlots) {
                if (count($daySlots) < 2) {
                    continue;
                }
                usort($daySlots, fn ($a, $b) => $a['mulai'] <=> $b['mulai']);
                for ($i = 1; $i < count($daySlots); $i++) {
                    $gap = $this->hitungEffectiveGap(
                        (string) $hari,
                        (int) $daySlots[$i - 1]['selesai'],
                        (int) $daySlots[$i]['mulai']
                    );
                    if ($gap <= 30) {
                        $skor += 140;
                    } elseif ($gap <= 60) {
                        $skor += 90;
                    } elseif ($gap <= 100) {
                        $skor -= 200;
                        $gapPanjangDosen++;
                    } elseif ($gap < 150) {
                        $skor -= 380;
                        $gapPanjangDosen++;
                    } else {
                        $skor -= 650;
                        $gapPanjangDosen++;
                    }
                }
            }
        }

        // 2. Evaluasi gap jadwal Mahasiswa (Cohort) per hari
        foreach ($this->kunciCohort as $slots) {
            $perHari = [];
            foreach ($slots as $s) {
                $perHari[$s['hari']][] = $s;
            }
            foreach ($perHari as $daySlots) {
                if (count($daySlots) < 2) {
                    continue;
                }
                usort($daySlots, fn ($a, $b) => $a['mulai'] <=> $b['mulai']);
                for ($i = 1; $i < count($daySlots); $i++) {
                    $gap = max(0, $daySlots[$i]['mulai'] - $daySlots[$i - 1]['selesai']);
                    if ($daySlots[$i - 1]['selesai'] <= 750 && $daySlots[$i]['mulai'] >= 780) {
                        $gap = max(0, $gap - 30);
                    }
                    if ($gap <= 30) {
                        $skor += 25;
                    } elseif ($gap <= 60) {
                        $skor += 10;
                    } elseif ($gap >= 180) {
                        $skor -= 65;
                        $gapPanjangMahasiswa++;
                    } elseif ($gap > 120) {
                        $skor -= 35;
                        $gapPanjangMahasiswa++;
                    }
                }
            }
        }

        return [
            'skor' => $skor,
            'gap_panjang_dosen' => $gapPanjangDosen,
            'gap_panjang_mahasiswa' => $gapPanjangMahasiswa,
        ];
    }

    /**
     * Urutkan MK Wajib berdasarkan kompleksitas (butuh_lab, sks, jumlah_kelas)
     * sekaligus mengelompokkan secara berantai MK yang diampu oleh dosen yang sama
     * atau MK yang saling berkaitan agar ditempatkan di slot yang berurutan/berdekatan.
     */
    protected function urutkanMkWajib(Collection $wajib, string $strategy = 'default'): Collection
    {
        if ($strategy === 'cohort_first') {
            return $wajib
                ->sortBy([
                    fn ($a, $b) => strcmp((string) ($a->kelas ?? ''), (string) ($b->kelas ?? '')),
                    fn ($a, $b) => ((int) $b->butuh_lab) <=> ((int) $a->butuh_lab),
                    fn ($a, $b) => ((int) $b->sks) <=> ((int) $a->sks),
                ])
                ->values();
        }

        if ($strategy === 'dosen_first') {
            $ketuaFreq = [];
            $dosenFreq = [];
            foreach ($wajib as $m) {
                if ($m->dosen_ketua_id) {
                    $ketuaFreq[$m->dosen_ketua_id] = ($ketuaFreq[$m->dosen_ketua_id] ?? 0) + 1;
                }
                foreach ($this->dosenList($m) as $dId) {
                    $dosenFreq[$dId] = ($dosenFreq[$dId] ?? 0) + 1;
                }
            }

            // Kelompokkan MK yang memiliki Dosen Ketua sama agar ditempatkan secara berurutan
            return $wajib
                ->sortBy([
                    fn ($a, $b) => ($ketuaFreq[$b->dosen_ketua_id] ?? 0) <=> ($ketuaFreq[$a->dosen_ketua_id] ?? 0),
                    fn ($a, $b) => ((int) ($a->dosen_ketua_id ?? PHP_INT_MAX)) <=> ((int) ($b->dosen_ketua_id ?? PHP_INT_MAX)),
                    fn ($a, $b) => ((int) $b->butuh_lab) <=> ((int) $a->butuh_lab),
                    fn ($a, $b) => ((int) $b->sks) <=> ((int) $a->sks),
                    fn ($a, $b) => (max(array_map(fn ($d) => $dosenFreq[$d] ?? 0, $this->dosenList($b)) ?: [0]))
                        <=> (max(array_map(fn ($d) => $dosenFreq[$d] ?? 0, $this->dosenList($a)) ?: [0])),
                ])
                ->values();
        }

        $pool = $wajib
            ->sortByDesc(fn ($m) => [(int) $m->butuh_lab, (int) $m->sks, (int) $m->jumlah_kelas])
            ->values();

        if ($pool->count() <= 2) {
            return $pool;
        }

        $ordered = collect();
        $remaining = $pool->all();

        // Ambil MK pertama dengan kompleksitas tertinggi sebagai anchor
        $current = array_shift($remaining);
        $ordered->push($current);

        while (! empty($remaining)) {
            $bestIndex = 0;
            $bestScore = -1;

            $currentDosens = $this->dosenList($current);

            foreach ($remaining as $idx => $candidate) {
                $score = ((int) $candidate->butuh_lab * 30)
                    + ((int) $candidate->sks * 10)
                    + ((int) $candidate->jumlah_kelas * 5);

                $candDosens = $this->dosenList($candidate);

                // Prioritas paling tinggi jika memiliki Dosen Ketua yang SAMA dengan MK sebelumnya
                // agar beberapa kelas/MK milik dosen ketua yang sama langsung ditempatkan bersebelahan
                if ($current->dosen_ketua_id && $candidate->dosen_ketua_id && (int) $current->dosen_ketua_id === (int) $candidate->dosen_ketua_id) {
                    $score += 220;
                } elseif (! empty($currentDosens) && ! empty($candDosens)) {
                    // Prioritas tinggi jika berbagi dosen pengampu (Ketua maupun Anggota) dengan MK sebelumnya
                    $shared = array_intersect($currentDosens, $candDosens);
                    if (! empty($shared)) {
                        $score += 120;
                    }
                }

                // Prioritas jika dosen kandidat sudah mengajar di jadwal semester lain yang sudah terplot
                if ($candidate->dosen_ketua_id && ! empty($this->pakaiDosen[$candidate->dosen_ketua_id])) {
                    $score += 35;
                } else {
                    foreach ($candDosens as $dId) {
                        if (! empty($this->pakaiDosen[$dId])) {
                            $score += 25;
                            break;
                        }
                    }
                }

                // Prioritas tambahan jika MK kandidat saling berkaitan topik/rumpun dengan MK sebelumnya
                $relScore = $this->hitungKeterkaitanMk($current, $candidate);
                if ($relScore > 0) {
                    $score += $relScore * 35;
                }

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestIndex = $idx;
                }
            }

            $current = $remaining[$bestIndex];
            $ordered->push($current);
            array_splice($remaining, $bestIndex, 1);
        }

        return $ordered->values();
    }

    public function applyProdiFilter($query, ?string $prodi): void
    {
        if (! $prodi || in_array(strtolower(trim($prodi)), ['semua', 'all'], true)) {
            return;
        }

        $p = strtolower(trim($prodi));
        if (in_array($p, ['fakultas_all', 'mkwu_mkwf', 'fakultas_dan_universitas', 'semua_fakultas'], true)) {
            $query->where(function ($q) {
                $q->whereIn('kategori', ['MK Universitas', 'MK Fakultas'])
                    ->orWhere('kode_mk', 'like', 'UNV%')
                    ->orWhere('kode_mk', 'like', 'FST%')
                    ->orWhere('prodi', 'like', '%Universitas%')
                    ->orWhere('prodi', 'like', '%Fakultas%');
            });
        } elseif (in_array($p, ['universitas', 'mkwu', 'mk universitas'], true) || str_contains($p, 'universitas')) {
            $query->where(function ($q) {
                $q->where('kategori', 'MK Universitas')
                    ->orWhere('kode_mk', 'like', 'UNV%')
                    ->orWhere('prodi', 'like', '%Universitas%');
            });
        } elseif (in_array($p, ['fakultas', 'mkwf', 'mk fakultas'], true) || str_contains($p, 'fakultas')) {
            $query->where(function ($q) {
                $q->where('kategori', 'MK Fakultas')
                    ->orWhere('kode_mk', 'like', 'FST%')
                    ->orWhere('prodi', 'like', '%Fakultas%');
            });
        } elseif (str_contains($p, 'informatika') || $p === 'ti') {
            $query->where(function ($q) {
                $q->where('prodi', 'like', '%Informatika%')
                    ->orWhere('prodi', 'like', '%TI%');
            })->where('prodi', 'not like', '%Elektro%');
        } elseif (str_contains($p, 'elektro') || $p === 'te') {
            $query->where(function ($q) {
                $q->where('prodi', 'like', '%Elektro%')
                    ->orWhere('prodi', 'like', '%TE%');
            })->where('prodi', 'not like', '%Informatika%');
        } else {
            $query->where('prodi', 'like', "%{$prodi}%");
        }
    }

    protected function ambilMk(int $semester, ?string $prodi): Collection
    {
        $query = MataKuliahDetail::with(['dosenKetua', 'dosenAnggota', 'dosenAnggota2', 'dosenAnggota3'])
            ->where('semester', $semester)
            ->where('is_active', 1)
            ->where('status_tawar', 1)
            ->layakGenerateOtomatis();

        $this->applyProdiFilter($query, $prodi);

        return $query->get()
            ->reject(fn (MataKuliahDetail $m) => $m->isDikecualikanGenerate())
            ->values();
    }

    protected function validasiResource(Collection $mk, int $semester, ?string $prodi): array
    {
        $warnings = [];

        // Cek dosen tersedia
        $mkPerluDosen = $mk->filter(fn ($m) => ! $m->tanpa_ruangan);
        $dosenTerdaftar = array_unique(array_filter([
            ...$mkPerluDosen->pluck('dosen_ketua_id')->toArray(),
            ...$mkPerluDosen->pluck('dosen_anggota_id')->toArray(),
        ]));

        if (count($dosenTerdaftar) < $mkPerluDosen->count()) {
            $warnings[] = 'Beberapa mata kuliah belum memiliki dosen pengampu.';
        }

        // Cek ruangan tersedia
        $mkButuhLab = $mk->where('butuh_lab', 1)->count();
        $mkButuhKelas = $mk->where('butuh_lab', 0)->where('tanpa_ruangan', 0)->count();

        $labTersedia = Ruangan::where('tipe', 'Lab')->where('is_active', 1)->count();
        $kelasTipes = ($this->isFakultasScope && ! $this->allowFakultasClassrooms)
            ? ['Aula', 'Auditorium']
            : ['Ruang Kelas', 'Aula', 'Auditorium'];
        $kelasTersedia = Ruangan::whereIn('tipe', $kelasTipes)->where('is_active', 1)->count();

        if ($mkButuhLab > $labTersedia * 4) { // Asumsi 4 slot per hari
            $warnings[] = "Ruangan lab mungkin tidak cukup untuk {$mkButuhLab} MK yang butuh lab.";
        }

        if ($mkButuhKelas > $kelasTersedia * 4) {
            $warnings[] = ($this->isFakultasScope && ! $this->allowFakultasClassrooms)
                ? "Auditorium mungkin tidak cukup untuk {$mkButuhKelas} MK Fakultas/Universitas (aktifkan opsi Ruangan Kelas cadangan jika diperlukan)."
                : "Ruangan kelas mungkin tidak cukup untuk {$mkButuhKelas} MK.";
        }

        // Cek total slot yang dibutuhkan
        $totalSks = $mk->sum('sks');
        $totalSlotTersedia = count($this->hariTersedia) * count($this->slotMulaiTersedia) * 2; // 2 jam per slot

        // Warning jika melebihi kapasitas, tapi tetap lanjutkan (jangan block)
        if ($totalSks > $totalSlotTersedia) {
            $warnings[] = "Total SKS ({$totalSks}) melebihi kapasitas slot tersedia ({$totalSlotTersedia}). Beberapa MK mungkin tidak terjadwal.";
        }

        // Log warning
        foreach ($warnings as $warning) {
            $this->peringatan[] = "VALIDASI: {$warning}";
        }

        return ['status' => true, 'pesan' => null];
    }

    protected function hitungStatistik(Collection $mk, int $terjadwal): array
    {
        return [
            'total_mk' => $mk->count(),
            'mk_wajib' => $mk->where('tipe', 'Wajib')->count(),
            'mk_pilihan' => $mk->where('tipe', 'Pilihan')->count(),
            'mk_terjadwal' => $terjadwal,
            'mk_gagal' => $mk->count() - $terjadwal,
            'total_sks' => $mk->sum('sks'),
            'mk_butuh_lab' => $mk->where('butuh_lab', 1)->count(),
            'mk_tanpa_ruangan' => $mk->where('tanpa_ruangan', 1)->count(),
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Penempatan wajib */
    /* ------------------------------------------------------------------ */

    /**
     * @param  string|list<string>  $cohort
     */
    protected function tempatkan(MataKuliahDetail $mk, string|array $cohort): void
    {
        $manualJadwals = Jadwal::with(['rombel', 'ruangan', 'dosen'])
            ->whereHas('rombel', fn ($q) => $q->where('mata_kuliah_detail_id', $mk->id))
            ->where('is_manual', true)
            ->where('is_active', true)
            ->get();

        $manualCount = $manualJadwals->count();

        // Jika semua kelas paralel MK ini sudah dijadwalkan secara manual, pertahankan dan lewati generate otomatis
        if ($manualCount >= $mk->jumlah_kelas) {
            $this->log[] = sprintf(
                'MANUAL %s - %s | %d/%d kelas dipertahankan (input manual)',
                $mk->kode_mk,
                $mk->nama_mk,
                $manualCount,
                $mk->jumlah_kelas
            );
            foreach ($manualJadwals as $mj) {
                $this->tersimpan[] = [
                    'mk' => $mk,
                    'no' => $mj->rombel?->nomor_rombel ?? 1,
                    'slot' => [
                        'hari' => $mj->hari,
                        'mulai' => $this->menit($mj->jam_mulai),
                        'selesai' => $this->menit($mj->jam_selesai),
                    ],
                    'ruangan' => $mj->ruangan,
                    'dosenId' => $mj->dosen_id,
                    'peran' => $mj->rombel?->peran_dosen,
                ];
            }

            return;
        }

        // Jika ada sebagian kelas sudah manual, masukkan ke daftar tersimpan
        foreach ($manualJadwals as $mj) {
            $this->tersimpan[] = [
                'mk' => $mk,
                'no' => $mj->rombel?->nomor_rombel ?? 1,
                'slot' => [
                    'hari' => $mj->hari,
                    'mulai' => $this->menit($mj->jam_mulai),
                    'selesai' => $this->menit($mj->jam_selesai),
                ],
                'ruangan' => $mj->ruangan,
                'dosenId' => $mj->dosen_id,
                'peran' => $mj->rombel?->peran_dosen,
            ];
        }

        $slot = $this->cariSlot($mk, $cohort);
        if (! $slot) {
            $diag = $this->diagnosaGagalSlot($mk, $cohort);
            $this->log[] = "GAGAL  {$mk->kode_mk} - {$mk->nama_mk}: [{$diag['kategori_alasan']}] {$diag['alasan']}";
            $this->kegagalan[] = [
                'kode_mk' => $mk->kode_mk,
                'nama_mk' => $mk->nama_mk,
                'kelas' => $mk->kelas_label ?? ($mk->kelas ?: 'A'),
                'sks' => $mk->sks,
                'semester' => $mk->semester,
                'prodi' => $mk->prodi ?: 'Umum',
                'tipe' => $mk->tipe,
                'kategori_alasan' => $diag['kategori_alasan'],
                'alasan' => $diag['alasan'],
                'rekomendasi' => $diag['rekomendasi'],
            ];

            return;
        }

        $targetTotal = max(0, $mk->jumlah_kelas - $manualCount);
        $terpasang = 0;
        $dosenList = $this->dosenList($mk);

        $manualNomors = Rombel::where('mata_kuliah_detail_id', $mk->id)
            ->where('is_manual', true)
            ->pluck('nomor_rombel')
            ->toArray();

        $currNo = 1;
        $currentSlot = $slot;
        $lastUsedSlot = $slot;

        while ($terpasang < $targetTotal) {
            if (! $currentSlot) {
                break;
            }

            // Jumlah kelas paralel yang bisa dipasang bersamaan di $currentSlot (dibatasi jumlah dosen jika ada)
            $remaining = $targetTotal - $terpasang;
            $batchLimit = $dosenList ? min($remaining, count($dosenList)) : $remaining;
            $placedInThisSlot = 0;

            while ($placedInThisSlot < $batchLimit && $terpasang < $targetTotal) {
                while (in_array($currNo, $manualNomors, true)) {
                    $currNo++;
                }

                // MK tanpa ruangan (Skripsi, KKN, dll) tidak perlu alokasi ruangan.
                if ($mk->tanpa_ruangan) {
                    $ruangan = null;
                } else {
                    $ruangan = $this->cariRuangan($mk, $currentSlot);
                    if (! $ruangan) {
                        break;
                    }
                }

                $dosen = $this->pilihDosen($dosenList, $currentSlot);
                if ($dosen === false) {
                    // Dosen sudah terpakai di slot ini; hentikan batch slot ini agar kelas berikutnya mencari slot waktu lain
                    if ($placedInThisSlot > 0) {
                        break;
                    }
                    $dosen = null;
                }

                $peran = ($dosen !== null && $dosen === $mk->dosen_ketua_id)
                    ? 'Ketua'
                    : ($dosen !== null ? 'Anggota' : null);

                $this->simpan($mk, $currNo, $currentSlot, $ruangan, $dosen, $peran);
                $currNo++;

                if ($ruangan) {
                    $this->pakaiRuangan[] = [
                        'hari' => $currentSlot['hari'],
                        'ruangan_id' => $ruangan->id,
                        'mulai' => $currentSlot['mulai'],
                        'selesai' => $currentSlot['selesai'],
                    ];
                }
                if ($dosen) {
                    $this->pakaiDosen[$dosen][] = [
                        'hari' => $currentSlot['hari'],
                        'mulai' => $currentSlot['mulai'],
                        'selesai' => $currentSlot['selesai'],
                    ];
                }
                if ($mk->jumlah_kelas <= 1) {
                    foreach ($dosenList as $dAnggota) {
                        if ($dAnggota && $dAnggota !== $dosen) {
                            $this->pakaiDosen[$dAnggota][] = [
                                'hari' => $currentSlot['hari'],
                                'mulai' => $currentSlot['mulai'],
                                'selesai' => $currentSlot['selesai'],
                            ];
                        }
                    }
                }
                $terpasang++;
                $placedInThisSlot++;
                $lastUsedSlot = $currentSlot;
            }

            if ($placedInThisSlot > 0) {
                $this->kunciCohortSlot($cohort, $currentSlot);
            } else {
                break;
            }

            // Jika masih ada kelas paralel tersisa (misal 1 dosen mengampu 3 kelas A, B, C),
            // carikan slot waktu kosong berikutnya yang tidak bentrok dengan dosen & ruangan.
            if ($terpasang < $targetTotal) {
                $currentSlot = $this->cariSlot($mk, $cohort);
            }
        }

        $slot = $lastUsedSlot;
        $total = $targetTotal;

        $sisa = $mk->jumlah_kelas - ($manualCount + $terpasang);
        $catatan = $sisa > 0
            ? " | PERINGATAN: {$sisa} kelas tidak dijadwalkan (kurang dosen/ruangan)"
            : '';

        if ($sisa > 0) {
            $diag = $this->diagnosaGagalSlot($mk, $cohort);
            $this->kegagalan[] = [
                'kode_mk' => $mk->kode_mk,
                'nama_mk' => $mk->nama_mk,
                'kelas' => $mk->kelas_label ?? ($mk->kelas ?: 'A'),
                'sks' => $mk->sks,
                'semester' => $mk->semester,
                'prodi' => $mk->prodi ?: 'Umum',
                'tipe' => $mk->tipe,
                'kategori_alasan' => $diag['kategori_alasan'],
                'alasan' => "Hanya {$terpasang} dari {$total} kelas yang terjadwal ({$sisa} kelas gagal). Penyebab: {$diag['alasan']}",
                'rekomendasi' => $diag['rekomendasi'],
            ];
        }

        $this->log[] = sprintf(
            'OK     %s - %s | %d/%d kelas | %s %s-%s%s',
            $mk->kode_mk,
            $mk->nama_mk,
            $manualCount + $terpasang,
            $mk->jumlah_kelas,
            $slot['hari'],
            $this->format($slot['mulai']),
            $this->format($slot['selesai']),
            $catatan
        );
    }

    /** @return int|false|null */
    protected function pilihDosen(array $dosenList, array $slot)
    {
        if (! $dosenList) {
            return null;
        }

        foreach ($dosenList as $d) {
            if (! $this->dosenBentrok($d, $slot)) {
                return $d;
            }
        }

        return false;
    }

    /* ------------------------------------------------------------------ */
    /* MK Pilihan: satu slot, saling bentrok, maksimal 2 */
    /* ------------------------------------------------------------------ */

    /**
     * MK Pilihan dibagi menjadi beberapa KELOMPOK SLOT (jumlahnya = MAKS_PILIHAN).
     *
     * Setiap kelompok Sharing satu slot sehingga MK di dalamnya saling bentrok
     * dan mahasiswa tidak bisa mengambil dua MK dari kelompok yang sama. Karena
     * kelompok memakai slot berbeda, mahasiswa tetap bisa mengambil satu MK dari
     * tiap kelompok, jadi batas pengambilanMK Pilihan = MAKS_PILIHAN.
     *
     * Contoh MAKS_PILIHAN = 2:
     *   Kelompok 1 -> Senin 07:30 : MK-A, MK-C
     *   Kelompok 2 -> Senin 10:00 : MK-B, MK-D
     * Ambil maksimal 2: satu dari kelompok 1 + satu dari kelompok 2.
     */
    protected function tempatkanPilihan(Collection $pilihan, string $cohort, int $semester): void
    {
        $kelompok = $this->bagiPilihan($pilihan);

        foreach ($kelompok as $noKelompok => $grup) {
            if ($grup->isEmpty()) {
                continue;
            }

            $slot = $this->cariSlotPilihan($grup, $cohort);
            if (! $slot) {
                $this->log[] = "GAGAL  MK Pilihan kelompok {$noKelompok}: tidak ada slot bersama yang bebas, mencoba penempatan individu / diagnosa per MK.";

                foreach ($grup as $mk) {
                    $manualPilihan = Jadwal::with('rombel')
                        ->whereHas('rombel', fn ($q) => $q->where('mata_kuliah_detail_id', $mk->id))
                        ->where('is_manual', true)
                        ->where('is_active', true)
                        ->first();

                    if ($manualPilihan) {
                        $this->tersimpan[] = [
                            'mk' => $mk,
                            'no' => $manualPilihan->rombel?->nomor_rombel ?? 1,
                            'slot' => [
                                'hari' => $manualPilihan->hari,
                                'mulai' => $this->menit($manualPilihan->jam_mulai),
                                'selesai' => $this->menit($manualPilihan->jam_selesai),
                            ],
                            'ruangan' => $manualPilihan->ruangan,
                            'dosenId' => $manualPilihan->dosen_id,
                            'peran' => $manualPilihan->rombel?->peran_dosen,
                        ];

                        continue;
                    }

                    $dosenCheck = $mk->dosen_ketua_id ?? $mk->dosen_anggota_id;
                    if (! $dosenCheck) {
                        $this->peringatan[] = "MK Pilihan {$mk->kode_mk}: belum ada dosen, dilewati.";
                        $this->kegagalan[] = [
                            'kode_mk' => $mk->kode_mk,
                            'nama_mk' => $mk->nama_mk,
                            'kelas' => $mk->kelas_label ?? ($mk->kelas ?: 'A'),
                            'sks' => $mk->sks,
                            'semester' => $mk->semester,
                            'prodi' => $mk->prodi ?: 'Umum',
                            'tipe' => $mk->tipe,
                            'kategori_alasan' => 'Dosen Ketua Belum Diatur',
                            'alasan' => 'Dosen Ketua / Pengampu belum diatur pada data mata kuliah pilihan ini sehingga tidak dapat di-generate.',
                            'rekomendasi' => 'Buka menu Mata Kuliah lalu lengkapi Dosen Ketua pengampu untuk MK ini, kemudian generate ulang.',
                        ];

                        continue;
                    }

                    $this->tempatkan($mk, $cohort);
                }

                continue;
            }

            $durasiMaks = 0;
            $terjadwal = [];

            foreach ($grup as $mk) {
                // Cek apakah MK Pilihan ini sudah dijadwalkan secara manual
                $manualPilihan = Jadwal::with('rombel')
                    ->whereHas('rombel', fn ($q) => $q->where('mata_kuliah_detail_id', $mk->id))
                    ->where('is_manual', true)
                    ->where('is_active', true)
                    ->first();

                if ($manualPilihan) {
                    $terjadwal[] = $mk->nama_mk.' (Manual)';
                    $this->tersimpan[] = [
                        'mk' => $mk,
                        'no' => $manualPilihan->rombel?->nomor_rombel ?? 1,
                        'slot' => [
                            'hari' => $manualPilihan->hari,
                            'mulai' => $this->menit($manualPilihan->jam_mulai),
                            'selesai' => $this->menit($manualPilihan->jam_selesai),
                        ],
                        'ruangan' => $manualPilihan->ruangan,
                        'dosenId' => $manualPilihan->dosen_id,
                        'peran' => $manualPilihan->rombel?->peran_dosen,
                    ];

                    continue;
                }

                // MK Pilihan wajib punya dosen. Cek sebelum cari ruangan agar tidak lolos ke fallback tanpa dosen.
                $semuaDosenMk = $this->dosenList($mk);
                $dosen = $mk->dosen_ketua_id ?? $mk->dosen_anggota_id;
                if (! $dosen) {
                    $this->peringatan[] = "MK Pilihan {$mk->kode_mk}: belum ada dosen, dilewati.";
                    $this->kegagalan[] = [
                        'kode_mk' => $mk->kode_mk,
                        'nama_mk' => $mk->nama_mk,
                        'kelas' => $mk->kelas_label ?? ($mk->kelas ?: 'A'),
                        'sks' => $mk->sks,
                        'semester' => $mk->semester,
                        'prodi' => $mk->prodi ?: 'Umum',
                        'tipe' => $mk->tipe,
                        'kategori_alasan' => 'Dosen Ketua Belum Diatur',
                        'alasan' => 'Dosen Ketua / Pengampu belum diatur pada data mata kuliah pilihan ini sehingga tidak dapat di-generate.',
                        'rekomendasi' => 'Buka menu Mata Kuliah lalu lengkapi Dosen Ketua pengampu untuk MK ini, kemudian generate ulang.',
                    ];

                    continue;
                }

                // MK tanpa ruangan (Skripsi, KKN, dll) tidak perlu alokasi ruangan.
                if ($mk->tanpa_ruangan) {
                    $ruangan = null;
                } else {
                    $ruangan = $this->cariRuangan($mk, $slot);
                    if (! $ruangan) {
                        // Fallback: jika ruangan/lab di slot kelompok bersama penuh, carikan slot lain yang bebas
                        $this->peringatan[] = "MK Pilihan {$mk->kode_mk}: ruangan/lab penuh di slot kelompok {$noKelompok}, dialihkan ke slot bebas lain.";
                        $this->tempatkan($mk, $cohort);

                        continue;
                    }
                }

                $adaBentrokDosen = false;
                foreach ($semuaDosenMk as $dId) {
                    if ($this->dosenBentrok($dId, $slot)) {
                        $adaBentrokDosen = true;
                        break;
                    }
                }
                if ($adaBentrokDosen) {
                    $this->peringatan[] = "MK Pilihan {$mk->kode_mk}: dosennya bentrok di slot kelompok {$noKelompok}, dialihkan ke slot bebas lain.";
                    $this->tempatkan($mk, $cohort);

                    continue;
                }

                // Durasi mengikuti SKS & jenis MK masing-masing (Teori 50 menit/SKS, Praktikum 150 menit/SKS).
                $slotMk = [
                    'hari' => $slot['hari'],
                    'mulai' => $slot['mulai'],
                    'selesai' => $slot['mulai'] + $this->hitungDurasiMk($mk),
                ];
                $durasiMaks = max($durasiMaks, $slotMk['selesai'] - $slotMk['mulai']);

                $peran = ($dosen === $mk->dosen_ketua_id) ? 'Ketua' : 'Anggota';
                $this->simpan($mk, 1, $slotMk, $ruangan, $dosen, $peran);
                if ($ruangan) {
                    $this->pakaiRuangan[] = [
                        'hari' => $slotMk['hari'],
                        'ruangan_id' => $ruangan->id,
                        'mulai' => $slotMk['mulai'],
                        'selesai' => $slotMk['selesai'],
                    ];
                }
                foreach ($semuaDosenMk as $dId) {
                    $this->pakaiDosen[$dId][] = [
                        'hari' => $slotMk['hari'],
                        'mulai' => $slotMk['mulai'],
                        'selesai' => $slotMk['selesai'],
                    ];
                }
                $terjadwal[] = $mk->kode_mk;

                $this->log[] = sprintf(
                    'OK     PILIHAN[%d] %s - %s | %s %s-%s | %s',
                    $noKelompok,
                    $mk->kode_mk,
                    $mk->nama_mk,
                    $slotMk['hari'],
                    $this->format($slotMk['mulai']),
                    $this->format($slotMk['selesai']),
                    $ruangan ? $ruangan->kode : 'Tanpa Ruangan'
                );
            }

            if ($terjadwal === []) {
                continue;
            }

            // Kunci cohort dengan durasi terjavadoc yang sebenarnya terpakai,
            // bukan SKS terbesar, supaya tidak memblokir slot lain sia-sia.
            $slotTerkunci = [
                'hari' => $slot['hari'],
                'mulai' => $slot['mulai'],
                'selesai' => $slot['mulai'] + $durasiMaks,
            ];
            $this->kunciCohortSlot($cohort, $slotTerkunci);

            $slotTerkunci['label'] = sprintf(
                'Kelompok %d: %s %s-%s (%s)',
                $noKelompok,
                $slotTerkunci['hari'],
                $this->format($slotTerkunci['mulai']),
                $this->format($slotTerkunci['selesai']),
                implode(', ', $terjadwal)
            );
            $this->slotPilihan[$semester][] = $slotTerkunci;
        }

        if ($this->slotPilihan[$semester] ?? false) {
            $this->kunciCohortSlot($cohort, $this->slotPilihan[$semester][0]);
        }
    }

    /**
     * Bagi MK Pilihan ke MAKS_PILIHAN kelompok secara bergilir.
     *MK dengan SKS besar Biography lebih dulu agar(pk) durasi paling lama
     * mendapat kelompok dengan ruangan paling longgar.
     *
     * @return array<int,Collection>
     */
    protected function bagiPilihan(Collection $pilihan): array
    {
        $urut = $pilihan->sortByDesc(fn ($m) => [$m->sks, $m->butuh_lab, $m->jumlah_kelas])->values();

        $kelompok = [];
        $dosenPerKelompok = [];
        for ($i = 0; $i < self::MAKS_PILIHAN; $i++) {
            $kelompok[$i + 1] = collect();
            $dosenPerKelompok[$i + 1] = [];
        }

        foreach ($urut as $i => $mk) {
            $mkDosens = $this->dosenList($mk);
            $targetKelompok = ($i % self::MAKS_PILIHAN) + 1;

            // Jika di kelompok target sudah ada MK Pilihan dengan dosen (Ketua/Anggota) yang sama,
            // pindahkan ke kelompok pilihan lain yang tidak bentrok dosennya
            if (! empty($mkDosens) && ! empty(array_intersect($mkDosens, $dosenPerKelompok[$targetKelompok]))) {
                for ($k = 1; $k <= self::MAKS_PILIHAN; $k++) {
                    if (empty(array_intersect($mkDosens, $dosenPerKelompok[$k]))) {
                        $targetKelompok = $k;
                        break;
                    }
                }
            }

            $kelompok[$targetKelompok]->push($mk);
            $dosenPerKelompok[$targetKelompok] = array_values(array_unique(array_merge(
                $dosenPerKelompok[$targetKelompok],
                $mkDosens
            )));
        }

        return $kelompok;
    }

    /* ------------------------------------------------------------------ */
    /* Pencarian slot */
    /* ------------------------------------------------------------------ */

    /**
     * Cari slot terbaik dengan scoring system yang lebih komprehensif.
     * Skor dihitung berdasarkan:
     *  1. Ketersediaan ruangan (prioritas utama)
     *  2. Ketersediaan dosen
     *  3. Posisi slot (pagi lebih baik untuk MK berat)
     *  4. Distribusi hari (seimbang antar hari)
     */
    /**
     * @param  string|list<string>  $cohort
     */
    protected function cariSlot(MataKuliahDetail $mk, string|array $cohort): ?array
    {
        $durasi = $this->hitungDurasiMk($mk);
        $dosenList = $this->dosenList($mk);
        $terbaik = null;
        $skorTerbaik = PHP_INT_MIN;

        foreach ($this->hariTersedia as $hari) {
            foreach ($this->slotMulaiTersedia as $mulai) {
                $mulaiMenit = $this->menit($mulai);
                $selesaiMenit = $mulaiMenit + $durasi;

                // Proteksi Sholat Jumat (11:50 - 12:50 / 710 - 770 menit)
                if ($hari === 'Jumat' && $mulaiMenit < 770 && $selesaiMenit > 710) {
                    continue;
                }

                $slot = [
                    'hari' => $hari,
                    'mulai' => $mulaiMenit,
                    'selesai' => $selesaiMenit,
                ];

                if ($this->cohortBentrok($cohort, $slot)) {
                    continue;
                }

                // MK tanpa ruangan (Skripsi, KKN, dll) tidak butuh cek ketersediaan ruang.
                if ($mk->tanpa_ruangan) {
                    $skorRuangan = 100;
                } else {
                    $skorRuangan = $this->hitungRuanganBebas($mk, $slot);
                    if ($skorRuangan < $mk->jumlah_kelas) {
                        continue;
                    }
                }

                // Pastikan seluruh dosen pada MK ini (baik Ketua maupun Anggota) tidak sedang mengajar di slot waktu yang sama
                $skorDosen = 0;
                if ($dosenList) {
                    $dosenBebas = count(array_filter(
                        $dosenList,
                        fn ($d) => ! $this->dosenBentrok($d, $slot)
                    ));
                    // Tidak boleh ada dosen (Ketua maupun Anggota) yang bentrok pada waktu bersamaan
                    if ($dosenBebas < count($dosenList)) {
                        continue;
                    }
                    $skorDosen = $dosenBebas * 10;
                }

                // Hitung skor komprehensif
                $skor = $this->hitungSkorSlot($slot, $skorRuangan, $skorDosen, $mk);

                if ($skor > $skorTerbaik) {
                    $skorTerbaik = $skor;
                    $terbaik = $slot;
                }
            }
        }

        return $terbaik;
    }

    /**
     * Mendiagnosa alasan spesifik mengapa sebuah MK tidak dapat ditempatkan pada slot mana pun:
     * - Ruangan / Laboratorium belum dialokasikan atau tidak mencukupi
     * - Kapasitas ruangan kurang
     * - Jam / slot waktu kuliah habis (terisi jadwal lain di semester & kelas yang sama)
     * - Dosen pengampu bentrok di semua slot bebas
     *
     * @param  string|list<string>  $cohort
     * @return array{kategori_alasan: string, alasan: string, rekomendasi: string}
     */
    protected function diagnosaGagalSlot(MataKuliahDetail $mk, string|array $cohort): array
    {
        $jenisRuang = $mk->butuh_lab ? 'Laboratorium' : 'Ruang Kelas';

        // 1. Cek ketersediaan pool ruangan / laboratorium statis terlebih dahulu
        if (! $mk->tanpa_ruangan) {
            $targetAllowedIds = $mk->butuh_lab ? $this->allowedLabIds : $this->allowedClassroomIds;

            if ($this->strictProdiAllocation || $targetAllowedIds !== null) {
                if (empty($targetAllowedIds)) {
                    return [
                        'kategori_alasan' => "{$jenisRuang} Belum Dialokasikan",
                        'alasan' => "MK ini membutuhkan {$jenisRuang}, tetapi belum ada {$jenisRuang} yang dialokasikan/diambil untuk Prodi ini.",
                        'rekomendasi' => "Buka menu Ruangan & Laboratorium lalu ambil/alokasikan minimal 1 {$jenisRuang} untuk Prodi ini.",
                    ];
                }

                $activeAllocatedCount = Ruangan::whereIn('id', $targetAllowedIds)
                    ->where('is_active', 1)
                    ->count();

                if ($activeAllocatedCount < $mk->jumlah_kelas) {
                    return [
                        'kategori_alasan' => "{$jenisRuang} Kurang",
                        'alasan' => "MK membutuhkan {$mk->jumlah_kelas} {$jenisRuang} paralel, tetapi hanya tersedia {$activeAllocatedCount} {$jenisRuang} aktif yang dialokasikan.",
                        'rekomendasi' => "Tambahkan alokasi {$jenisRuang} di menu Ruangan & Laboratorium atau kurangi jumlah kelas paralel.",
                    ];
                }
            } else {
                $isFakultasNonLab = ! $mk->butuh_lab
                    && ($this->isFakultasScope || $this->isFakultasCourseObject($mk));
                $labelRuangTarget = $isFakultasNonLab ? 'Auditorium / Ruangan Fakultas' : $jenisRuang;

                $poolByType = Ruangan::where('is_active', 1)
                    ->when(
                        $mk->butuh_lab,
                        fn ($q) => $q->where('tipe', 'Lab'),
                        fn ($q) => $q->whereIn('tipe', ['Ruang Kelas', 'Aula', 'Auditorium'])
                    )
                    ->get();

                if ($isFakultasNonLab) {
                    $poolByType = $this->filterDanUrutkanRuanganFakultas($poolByType);
                }

                if ($poolByType->isEmpty()) {
                    return [
                        'kategori_alasan' => "{$labelRuangTarget} Belum Ada",
                        'alasan' => "Belum ada {$labelRuangTarget} aktif di sistem untuk menjadwalkan mata kuliah ini.",
                        'rekomendasi' => $isFakultasNonLab
                            ? 'Tambahkan Auditorium aktif atau klaim Ruangan Kelas pada menu Auditorium & Ruangan jika diperlukan.'
                            : "Tambahkan atau aktifkan {$labelRuangTarget} di menu Data Ruangan terlebih dahulu.",
                    ];
                }

                $poolByCap = $poolByType->filter(fn ($r) => (int) $r->kapasitas >= (int) $mk->kapasitas_per_kelas);
                if ($poolByCap->count() < $mk->jumlah_kelas) {
                    return [
                        'kategori_alasan' => "Kapasitas {$labelRuangTarget} Kurang",
                        'alasan' => "Tidak cukup {$labelRuangTarget} aktif berkapasitas minimal {$mk->kapasitas_per_kelas} kursi (butuh {$mk->jumlah_kelas}, tersedia {$poolByCap->count()}).",
                        'rekomendasi' => $isFakultasNonLab
                            ? 'Tambah Auditorium berkapasitas memadai atau klaim Ruangan Kelas pada menu Auditorium & Ruangan jika diperlukan.'
                            : "Tambah {$labelRuangTarget} dengan kapasitas memadai atau sesuaikan kapasitas kelas pada data MK.",
                    ];
                }
            }
        }

        // 2. Analisis setiap kandidat slot (hari x jam mulai)
        $durasi = $this->hitungDurasiMk($mk);
        $dosenList = $this->dosenList($mk);
        $dosenMap = $this->mapNamaDosenMk($mk);

        $totalCandidateSlots = 0;
        $blockedCohort = 0;
        $freeCohortSlots = 0;
        $blockedRoomOnly = 0;
        $blockedDosenOnly = 0;
        $blockedBoth = 0;
        $conflictingDosenNames = [];

        foreach ($this->hariTersedia as $hari) {
            foreach ($this->slotMulaiTersedia as $mulai) {
                $mulaiMenit = $this->menit($mulai);
                $selesaiMenit = $mulaiMenit + $durasi;

                if ($hari === 'Jumat' && $mulaiMenit < 770 && $selesaiMenit > 710) {
                    continue;
                }

                $totalCandidateSlots++;
                $slot = [
                    'hari' => $hari,
                    'mulai' => $mulaiMenit,
                    'selesai' => $selesaiMenit,
                ];

                if ($this->cohortBentrok($cohort, $slot)) {
                    $blockedCohort++;
                    continue;
                }

                $freeCohortSlots++;
                $roomOk = $mk->tanpa_ruangan || ($this->hitungRuanganBebas($mk, $slot) >= $mk->jumlah_kelas);

                $dosenOk = true;
                foreach ($dosenList as $dId) {
                    if ($this->dosenBentrok($dId, $slot)) {
                        $dosenOk = false;
                        $namaD = $dosenMap[$dId] ?? "Dosen #{$dId}";
                        $conflictingDosenNames[$namaD] = true;
                    }
                }

                if (! $roomOk && ! $dosenOk) {
                    $blockedBoth++;
                } elseif (! $roomOk) {
                    $blockedRoomOnly++;
                } elseif (! $dosenOk) {
                    $blockedDosenOnly++;
                }
            }
        }

        if ($totalCandidateSlots === 0) {
            return [
                'kategori_alasan' => 'Jam / Slot Tidak Tersedia',
                'alasan' => "Tidak ada kombinasi hari & jam mulai yang valid untuk durasi {$mk->sks} SKS pada pilihan waktu saat ini.",
                'rekomendasi' => 'Centang lebih banyak pilihan Hari Kuliah dan Slot Waktu Kuliah (jam mulai) sebelum generate.',
            ];
        }

        if ($freeCohortSlots === 0) {
            $kelasInfo = $mk->kelas ? " Kelas {$mk->kelas_label}" : '';

            return [
                'kategori_alasan' => 'Jam / Slot Kuliah Habis',
                'alasan' => "Seluruh {$totalCandidateSlots} slot waktu yang dipilih sudah terisi jadwal lain untuk Semester {$mk->semester}{$kelasInfo}.",
                'rekomendasi' => 'Tambahkan pilihan Hari Kuliah / Slot Waktu Kuliah di form generator, atau jadwalkan MK ini secara manual.',
            ];
        }

        $roomFailTotal = $blockedRoomOnly + $blockedBoth;
        $dosenFailTotal = $blockedDosenOnly + $blockedBoth;
        $dosenNames = array_keys($conflictingDosenNames);
        $dosenStr = ! empty($dosenNames) ? ' ('.implode(', ', array_slice($dosenNames, 0, 3)).')' : '';

        if ($roomFailTotal > 0 && $dosenFailTotal === 0) {
            return [
                'kategori_alasan' => "{$jenisRuang} Kurang",
                'alasan' => "{$jenisRuang} penuh di seluruh {$freeCohortSlots} slot jam kosong yang tersedia (butuh {$mk->jumlah_kelas} {$jenisRuang} bebas).",
                'rekomendasi' => "Tambah alokasi {$jenisRuang} atau aktifkan pilihan hari/slot waktu kuliah tambahan.",
            ];
        }

        if ($dosenFailTotal > 0 && $roomFailTotal === 0) {
            return [
                'kategori_alasan' => 'Dosen Bentrok',
                'alasan' => "Dosen pengampu{$dosenStr} bentrok jadwal di seluruh {$freeCohortSlots} slot jam kosong yang tersedia.",
                'rekomendasi' => 'Periksa jadwal dosen terkait, ubah tim dosen pengampu, atau tambah pilihan hari/jam kuliah.',
            ];
        }

        $detailParts = [];
        if ($roomFailTotal > 0) {
            $detailParts[] = "{$roomFailTotal} slot {$jenisRuang} penuh";
        }
        if ($dosenFailTotal > 0) {
            $detailParts[] = "{$dosenFailTotal} slot dosen bentrok{$dosenStr}";
        }

        return [
            'kategori_alasan' => $roomFailTotal >= $dosenFailTotal ? "{$jenisRuang} Kurang & Dosen Bentrok" : 'Dosen Bentrok & Ruangan Penuh',
            'alasan' => "Dari {$freeCohortSlots} slot jam kosong kelas: ".implode(', ', $detailParts)." (dari total {$totalCandidateSlots} slot, {$blockedCohort} sudah terisi jadwal kelas sama).",
            'rekomendasi' => "Tambah alokasi {$jenisRuang}, periksa bentrok tim dosen pengampu, atau tambah pilihan hari/jam kuliah.",
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function mapNamaDosenMk(MataKuliahDetail $mk): array
    {
        $map = [];
        if ($mk->dosen_ketua_id) {
            $map[$mk->dosen_ketua_id] = $mk->dosenKetua?->nama ?? "Dosen #{$mk->dosen_ketua_id}";
        }
        if ($mk->dosen_anggota_id) {
            $map[$mk->dosen_anggota_id] = $mk->dosenAnggota?->nama ?? "Dosen #{$mk->dosen_anggota_id}";
        }
        if ($mk->dosen_anggota_2_id) {
            $map[$mk->dosen_anggota_2_id] = $mk->dosenAnggota2?->nama ?? "Dosen #{$mk->dosen_anggota_2_id}";
        }
        if ($mk->dosen_anggota_3_id) {
            $map[$mk->dosen_anggota_3_id] = $mk->dosenAnggota3?->nama ?? "Dosen #{$mk->dosen_anggota_3_id}";
        }

        return $map;
    }

    public function getModularSlotMulaiForSks(int $sks, ?string $hari = null, bool $isPraktikum = false): array
    {
        if (! empty($this->slotMulaiTersedia) && $this->slotMulaiTersedia !== self::SLOT_MULAI) {
            return $this->slotMulaiTersedia;
        }

        $menitPerSks = $isPraktikum
            ? MataKuliahDetail::MENIT_PER_SKS_PRAKTIKUM
            : MataKuliahDetail::MENIT_PER_SKS_TEORI;
        $durasi = max(1, $sks) * $menitPerSks;

        $candidateMinutes = [
            450, // 07:30
            600, // 10:00
            780, // 13:00
            930, // 15:30
            890, // 14:50
            880, // 14:40
            500, // 08:20
            550, // 09:10
            650, // 10:50
            830, // 13:50
            980, // 16:20
        ];

        $valid = [];
        foreach ($candidateMinutes as $start) {
            $end = $start + $durasi;
            if ($end > 1080) { // maksimal jam 18:00
                continue;
            }

            // Validasi hari Jumat: lindungi waktu sholat Jumat (11:50 - 12:50 / 710 - 770 menit)
            if ($hari === 'Jumat') {
                if ($start < 770 && $end > 710) {
                    continue;
                }
            } else {
                // Validasi jeda istirahat siang hari biasa (12:30 - 13:00 / 750 - 780 menit)
                if ($start < 780 && $end > 750) {
                    if (! ($end <= 750 || $start >= 780)) {
                        continue;
                    }
                }
            }

            $timeStr = sprintf('%02d:%02d', intdiv($start, 60), $start % 60);
            if (! in_array($timeStr, $valid, true)) {
                $valid[] = $timeStr;
            }
        }

        return ! empty($valid) ? $valid : self::SLOT_MULAI;
    }

    protected function hitungSkorSlot(array $slot, int $skorRuangan, int $skorDosen, MataKuliahDetail $mk): int
    {
        $skor = 0;

        // Prioritas utama: ketersediaan ruangan (dibatasi agar selisih jumlah ruang tidak mengalahkan efisiensi jam dosen ketua)
        $skor += min($skorRuangan, 12) * 8;

        // Prioritas kedua: ketersediaan dosen
        $skor += $skorDosen;

        // Prioritas ketiga: posisi waktu
        // User rule: mengutamakan matakuliah wajib dimulai dari pagi hingga siang (07:30 -> 10:00 -> 13:00)
        if ($mk->tipe === 'Wajib') {
            if ($slot['mulai'] === 450) { // 07:30 (Pagi utama)
                $skor += 35;
            } elseif ($slot['mulai'] === 600) { // 10:00 (Pagi kedua)
                $skor += 25;
            } elseif ($slot['mulai'] === 780) { // 13:00 (Siang)
                $skor += 15;
            }
        }

        // MK berat (SKS >= 3 atau 4 SKS) adaptif jika pagi terisi MK Fakultas, diutamakan di slot berikutnya yang efisien
        if ($mk->sks >= 3 && $slot['mulai'] < 600) { // Sebelum 10:00
            $skor += 20;
        } elseif ($mk->sks >= 3 && $slot['mulai'] >= 600 && $slot['mulai'] < 780) { // 10:00 - 13:00
            $skor += 15;
        } elseif ($mk->sks >= 3 && $slot['mulai'] >= 780 && $slot['mulai'] <= 930) { // 13:00 - 15:30
            $skor += 10;
        }

        // Optimasi 1: Jam mengajar Dosen Ketua wajib diusahakan BERDERET (jeda <= 60 menit).
        // Jika tidak bisa berderet pada hari yang sama, hindari jeda jauh dan lanjutkan ke hari berikutnya ("besoknya").
        $semuaDosenMk = $this->dosenList($mk);
        $slotDayIdx = array_search($slot['hari'], self::HARI, true);
        foreach ($semuaDosenMk as $dId) {
            $isKetua = ($mk->dosen_ketua_id !== null && (int) $dId === (int) $mk->dosen_ketua_id);
            $riwayatDosen = $isKetua && ! empty($this->pakaiDosenKetua[$dId])
                ? $this->pakaiDosenKetua[$dId]
                : ($this->pakaiDosen[$dId] ?? []);

            if (empty($riwayatDosen)) {
                continue;
            }

            $jadwalDosenHariIni = array_filter(
                $riwayatDosen,
                fn ($p) => $p['hari'] === $slot['hari']
            );

            if (! empty($jadwalDosenHariIni)) {
                $selisihMenitTerkecil = null;
                $dekatSebelum = false;
                $dekatSesudah = false;

                foreach ($jadwalDosenHariIni as $jd) {
                    if ($slot['mulai'] >= $jd['selesai']) {
                        $gap = $this->hitungEffectiveGap($slot['hari'], (int) $jd['selesai'], (int) $slot['mulai']);
                        if ($gap <= 60) {
                            $dekatSebelum = true;
                        }
                    } elseif ($jd['mulai'] >= $slot['selesai']) {
                        $gap = $this->hitungEffectiveGap($slot['hari'], (int) $slot['selesai'], (int) $jd['mulai']);
                        if ($gap <= 60) {
                            $dekatSesudah = true;
                        }
                    } else {
                        $gap = 0;
                    }

                    if ($selisihMenitTerkecil === null || $gap < $selisihMenitTerkecil) {
                        $selisihMenitTerkecil = $gap;
                    }
                }

                if ($selisihMenitTerkecil !== null) {
                    if ($isKetua) {
                        if ($selisihMenitTerkecil <= 30) {
                            // Langsung berderet (0 menit) atau hanya dipisah jeda istirahat siang/Jumat
                            $skor += 450;
                        } elseif ($selisihMenitTerkecil <= 60) {
                            // Berderet antar slot standar (misal setelah MK 2 SKS 07:30-09:10 ke 10:00)
                            $skor += 340;
                        } elseif ($selisihMenitTerkecil <= 100) {
                            // Jeda tanggung (tidak berderet) -> dorong lanjut ke hari berikutnya
                            $skor -= 450;
                        } elseif ($selisihMenitTerkecil <= 150) {
                            // Melompati 1 slot (misal 07:30-10:00 -> 13:00 atau 10:00-12:30 -> 14:50) -> penalti kuat agar pindah ke besoknya
                            $skor -= 800;
                        } else {
                            // Jeda sangat jauh di hari yang sama -> penalti sangat berat agar tidak ditaruh jauh
                            $skor -= 1200;
                        }

                        // Bonus tambahan jika slot ini mengisi celah tengah di antara dua kelas dosen ketua di hari yang sama
                        if ($dekatSebelum && $dekatSesudah) {
                            $skor += 120;
                        }
                    } else {
                        if ($selisihMenitTerkecil <= 30) {
                            $skor += 75;
                        } elseif ($selisihMenitTerkecil <= 60) {
                            $skor += 55;
                        } elseif ($selisihMenitTerkecil <= 110) {
                            $skor += 15;
                        } elseif ($selisihMenitTerkecil <= 150) {
                            $skor -= 25;
                        } else {
                            $skor -= 50;
                        }
                    }
                }
            } elseif ($isKetua && $slotDayIdx !== false) {
                // Dosen Ketua belum mengajar di hari ini, tetapi sudah mengajar di hari lain.
                // Beri bonus agar jika hari sebelumnya tidak bisa berderet, jadwal otomatis berlanjut ke "besoknya" (hari berikutnya).
                $existingDayIndices = [];
                foreach ($riwayatDosen as $jd) {
                    $idx = array_search($jd['hari'], self::HARI, true);
                    if ($idx !== false) {
                        $existingDayIndices[] = $idx;
                    }
                }
                if (! empty($existingDayIndices)) {
                    $latestDayIdx = max($existingDayIndices);
                    if ($slotDayIdx === $latestDayIdx + 1) {
                        $skor += 140; // Tepat besoknya setelah hari mengajar terakhir dosen ketua
                    } else {
                        foreach ($existingDayIndices as $dIdx) {
                            if (abs($slotDayIdx - $dIdx) === 1) {
                                $skor += 80; // Hari bersebelahan
                                break;
                            }
                        }
                    }
                }
            }
        }

        // Optimasi 2: Mata kuliah yang saling berkaitan diusahakan memiliki jadwal berdekatan
        foreach ($this->tersimpan as $item) {
            $placedMk = $item['mk'] ?? null;
            $placedSlot = $item['slot'] ?? null;
            if (! $placedMk || ! $placedSlot || $placedMk->id === $mk->id) {
                continue;
            }

            $keterkaitan = $this->hitungKeterkaitanMk($mk, $placedMk);
            if ($keterkaitan <= 0) {
                continue;
            }

            $sameKetua = $mk->dosen_ketua_id !== null
                && $placedMk->dosen_ketua_id !== null
                && (int) $mk->dosen_ketua_id === (int) $placedMk->dosen_ketua_id;

            if ($placedSlot['hari'] === $slot['hari']) {
                if ($slot['mulai'] >= $placedSlot['selesai']) {
                    $gapMk = $this->hitungEffectiveGap($slot['hari'], (int) $placedSlot['selesai'], (int) $slot['mulai']);
                } elseif ($placedSlot['mulai'] >= $slot['selesai']) {
                    $gapMk = $this->hitungEffectiveGap($slot['hari'], (int) $slot['selesai'], (int) $placedSlot['mulai']);
                } else {
                    $gapMk = 0;
                }

                if ($gapMk <= 60) {
                    $skor += 30 * $keterkaitan; // Berurutan / berdekatan langsung di hari yang sama
                } elseif (! $sameKetua && $gapMk <= 180) {
                    $skor += 15 * $keterkaitan; // Hanya untuk MK beda dosen ketua agar tidak melawan penalti jeda jauh dosen ketua
                }
            } else {
                $idxA = array_search($slot['hari'], self::HARI, true);
                $idxB = array_search($placedSlot['hari'], self::HARI, true);
                if ($idxA !== false && $idxB !== false && abs($idxA - $idxB) === 1) {
                    $skor += 8 * $keterkaitan; // Hari berurutan jika hari yang sama sudah penuh
                }
            }
        }

        // MK butuh lab lebih baik di pagi/sebelum tengah hari dan apabila memakai Lab khusus Prodi
        if ($mk->butuh_lab) {
            if ($slot['mulai'] < 780) {
                $skor += 15;
            }
            $ruangLab = $this->cariRuangan($mk, $slot);
            $targetProdiKey = $this->resolveMkProdiKey($mk);
            if ($ruangLab && $targetProdiKey && in_array($targetProdiKey, $ruangLab->getAllocatedProdiKeys(), true)) {
                $skor += 40; // Bonus kecocokan Lab spesifik Prodi
            }
        } elseif (($this->isFakultasScope || $this->isFakultasCourseObject($mk)) && ! $mk->tanpa_ruangan) {
            // Untuk MK Fakultas/Universitas (MKWU/MKWF): HABISKAN seluruh slot Auditorium terlebih dahulu
            // sebelum memakai Ruangan Kelas yang diklaim Fakultas.
            $ruangTerpilih = $this->cariRuangan($mk, $slot);
            if ($ruangTerpilih && in_array($ruangTerpilih->tipe, ['Aula', 'Auditorium'], true)) {
                $skor += 1500;
            }
        }

        // Optimasi 3: Minimalkan jam kosong (idle gap) bagi Mahasiswa (Cohort) di hari yang sama
        $cohortKeys = $this->cohortsUntukMk($mk);
        $jadwalCohortHariIni = [];
        foreach ($cohortKeys as $cohortKey) {
            foreach ($this->kunciCohort[$cohortKey] ?? [] as $k) {
                if (($k['hari'] ?? '') === $slot['hari']) {
                    $jadwalCohortHariIni[] = $k;
                }
            }
        }

        if (! empty($jadwalCohortHariIni)) {
            $minCohortGap = null;
            foreach ($jadwalCohortHariIni as $jc) {
                if ($slot['mulai'] >= $jc['selesai']) {
                    $cGap = $slot['mulai'] - $jc['selesai'];
                    if ($jc['selesai'] <= 750 && $slot['mulai'] >= 780) {
                        $cGap = max(0, $cGap - 30);
                    }
                } elseif ($jc['mulai'] >= $slot['selesai']) {
                    $cGap = $jc['mulai'] - $slot['selesai'];
                    if ($slot['selesai'] <= 750 && $jc['mulai'] >= 780) {
                        $cGap = max(0, $cGap - 30);
                    }
                } else {
                    $cGap = 0;
                }

                if ($minCohortGap === null || $cGap < $minCohortGap) {
                    $minCohortGap = $cGap;
                }
            }

            if ($minCohortGap !== null) {
                if ($minCohortGap <= 30) {
                    $skor += 55; // Kuliah mahasiswa langsung berurutan tanpa jam kosong panjang
                } elseif ($minCohortGap <= 60) {
                    $skor += 35; // Jeda singkat (<= 1 jam)
                } elseif ($minCohortGap <= 110) {
                    $skor += 10;
                } elseif ($minCohortGap >= 180) {
                    $skor -= 60; // Penalti kuat jika ada jam kosong 3+ jam untuk mahasiswa
                } elseif ($minCohortGap > 120) {
                    $skor -= 30; // Penalti jeda kosong 2-3 jam
                }
            }
        }

        // Distribusi hari: jaga agar satu hari tidak menumpuk berlebihan (> 4 MK)
        $pakaiHari = count($jadwalCohortHariIni);
        $skor += max(0, 4 - $pakaiHari) * 4;

        return $skor;
    }

    /**
     * Mengukur tingkat keterkaitan antara dua mata kuliah (0 = tidak berkaitan, 1..3 = berkaitan).
     * Digunakan untuk menyusun mata kuliah yang saling berkaitan di jadwal yang berdekatan.
     */
    public function hitungKeterkaitanMk(MataKuliahDetail $a, MataKuliahDetail $b): int
    {
        if ($a->id === $b->id) {
            return 0;
        }

        $level = 0;

        // 1. Berbagi tim dosen pengampu (Ketua / Anggota)
        $dosensA = $this->dosenList($a);
        $dosensB = $this->dosenList($b);
        if (! empty($dosensA) && ! empty($dosensB) && ! empty(array_intersect($dosensA, $dosensB))) {
            $level += 2;
        }

        $namaA = strtolower(trim((string) $a->nama_mk));
        $namaB = strtolower(trim((string) $b->nama_mk));

        // 2. Pasangan Teori & Praktikum atau kemiripan kata inti nama MK (misal: Fisika Dasar & Praktikum Fisika Dasar)
        $stopwords = ['dan', 'atau', 'pengantar', 'dasar', 'lanjut', 'praktikum', 'teori', 'sistem', 'teknik', 'ilmu', 'studi', '1', '2', '3', 'i', 'ii', 'iii', 'iv'];
        $wordsA = array_values(array_filter(
            preg_split('/[^a-z0-9]+/i', $namaA) ?: [],
            fn ($w) => strlen($w) >= 4 && ! in_array($w, $stopwords, true)
        ));
        $wordsB = array_values(array_filter(
            preg_split('/[^a-z0-9]+/i', $namaB) ?: [],
            fn ($w) => strlen($w) >= 4 && ! in_array($w, $stopwords, true)
        ));

        if (! empty($wordsA) && ! empty($wordsB) && ! empty(array_intersect($wordsA, $wordsB))) {
            $level += 2;
        }

        // 3. Rumpun keilmuan / topik yang saling berkaitan
        $clusters = [
            ['pemrograman', 'algoritma', 'struktur data', 'berorientasi objek', 'perangkat lunak', 'web', 'mobile'],
            ['kalkulus', 'matematika', 'diskret', 'diskrit', 'aljabar', 'statistik', 'numerik'],
            ['basis data', 'database', 'data mining', 'sains data', 'big data'],
            ['jaringan', 'komputer', 'organisasi komputer', 'arsitektur komputer', 'komputasi awan', 'keamanan'],
            ['kecerdasan', 'artifisial', 'buatan', 'syaraf tiruan', 'machine learning', 'citra digital'],
            ['fisika', 'rangkaian', 'listrik', 'tenaga', 'elektronika', 'energi', 'kendali', 'mikrokontroler', 'iot', 'transmisi', 'radar'],
            ['agama', 'pancasila', 'kewarganegaraan', 'bahasa', 'maritim', 'melayu', 'tamadun', 'etika', 'kewirausahaan', 'manajemen'],
        ];

        foreach ($clusters as $keywords) {
            $matchA = false;
            $matchB = false;
            foreach ($keywords as $kw) {
                if (! $matchA && str_contains($namaA, $kw)) {
                    $matchA = true;
                }
                if (! $matchB && str_contains($namaB, $kw)) {
                    $matchB = true;
                }
                if ($matchA && $matchB) {
                    $level += 1;
                    break 2;
                }
            }
        }

        return min(3, $level);
    }

    /**
     * Cari slot MK Pilihan yang bisa menampung SEMUA pilihan terpilih.
     * Semua MK Pilihan memang sengaja diletakkan pada slot yang sama,
     * jadi syaratnya: cukup ruangan terpisah dan tidak ada dosen yang bentrok.
     */
    protected function cariSlotPilihan(Collection $terambil, string $cohort): ?array
    {
        if ($terambil->isEmpty()) {
            return null;
        }

        $durasi = (int) $terambil->max(fn (MataKuliahDetail $mk) => $this->hitungDurasiMk($mk));
        $terbaik = null;
        $skorTerbaik = PHP_INT_MIN;

        foreach ($this->hariTersedia as $hari) {
            foreach ($this->slotMulaiTersedia as $mulai) {
                $mulaiMenit = $this->menit($mulai);
                $selesaiMenit = $mulaiMenit + $durasi;

                // Proteksi Sholat Jumat (11:50 - 12:50 / 710 - 770 menit)
                if ($hari === 'Jumat' && $mulaiMenit < 770 && $selesaiMenit > 710) {
                    continue;
                }

                $slot = [
                    'hari' => $hari,
                    'mulai' => $mulaiMenit,
                    'selesai' => $selesaiMenit,
                ];

                if ($this->cohortBentrok($cohort, $slot)) {
                    continue;
                }

                $skor = 0;
                $ruanganTerpakai = [];
                $dosenTerpakaiGrup = [];
                foreach ($terambil as $mk) {
                    $semuaDosenMk = $this->dosenList($mk);
                    $adaBentrokDosen = false;
                    foreach ($semuaDosenMk as $dId) {
                        if ($this->dosenBentrok($dId, $slot) || in_array($dId, $dosenTerpakaiGrup, true)) {
                            $adaBentrokDosen = true;
                            break;
                        }
                    }
                    if ($adaBentrokDosen) {
                        continue;
                    }

                    $ruang = $this->ruanganTersedia($mk, $slot)
                        ->reject(fn ($r) => in_array($r->id, $ruanganTerpakai, true))
                        ->first();

                    if (! $ruang) {
                        continue;
                    }

                    $ruanganTerpakai[] = $ruang->id;
                    foreach ($semuaDosenMk as $dId) {
                        $dosenTerpakaiGrup[] = $dId;
                    }
                    $skor++;
                }

                if ($skor > $skorTerbaik) {
                    $skorTerbaik = $skor;
                    $terbaik = $slot;
                }
            }
        }

        return $skorTerbaik > 0 ? $terbaik : null;
    }

    /* ------------------------------------------------------------------ */
    /* Ruangan & dosen */
    /* ------------------------------------------------------------------ */

    protected function hitungRuanganBebas(MataKuliahDetail $mk, array $slot): int
    {
        return $this->ruanganTersedia($mk, $slot)->count();
    }

    protected function cariRuangan(MataKuliahDetail $mk, array $slot): ?Ruangan
    {
        return $this->ruanganTersedia($mk, $slot)->first();
    }

    protected function ruanganTersedia(MataKuliahDetail $mk, array $slot): Collection
    {
        // Mode ketat alokasi Prodi: WAJIB hanya memakai Ruangan Kelas / Laboratorium
        // yang sudah dialokasikan ke Prodi ini di halaman Ruangan & Laboratorium.
        $targetAllowedIds = $mk->butuh_lab ? $this->allowedLabIds : $this->allowedClassroomIds;
        if ($this->strictProdiAllocation || $targetAllowedIds !== null) {
            if (empty($targetAllowedIds)) {
                return collect();
            }

            $allocatedCandidates = Ruangan::whereIn('id', $targetAllowedIds)
                ->where('is_active', 1)
                ->get()
                ->reject(fn ($r) => $this->ruanganBentrok($r->id, $slot))
                ->values();

            // Jika MK Praktikum memiliki jenis_praktikum tertentu, prioritaskan Lab yang jenisnya cocok (atau jenisnya kosong/umum)
            if ($mk->butuh_lab && ! empty($mk->jenis_praktikum) && Schema::hasTable('laboratories')) {
                $wantedType = mb_strtolower(trim((string) $mk->jenis_praktikum));
                $labTypeByName = Laboratory::whereIn('name', $allocatedCandidates->pluck('nama')->all())
                    ->pluck('lab_type', 'name')
                    ->map(fn ($lt) => mb_strtolower(trim((string) $lt)))
                    ->all();

                $matchingType = $allocatedCandidates->filter(function (Ruangan $r) use ($labTypeByName, $wantedType) {
                    $lt = $labTypeByName[$r->nama] ?? '';

                    return $lt !== '' && ($lt === $wantedType || str_contains($lt, $wantedType) || str_contains($wantedType, $lt));
                })->values();

                $generalType = $allocatedCandidates->filter(function (Ruangan $r) use ($labTypeByName) {
                    return ($labTypeByName[$r->nama] ?? '') === '';
                })->values();

                if ($matchingType->isNotEmpty() || $generalType->isNotEmpty()) {
                    $allocatedCandidates = $matchingType->concat($generalType)->values();
                }
            }

            $sufficient = $allocatedCandidates
                ->filter(fn ($r) => (int) $r->kapasitas >= (int) $mk->kapasitas_per_kelas)
                ->sortBy('kapasitas')
                ->values();

            $fallbackAllocated = $allocatedCandidates
                ->filter(fn ($r) => (int) $r->kapasitas < (int) $mk->kapasitas_per_kelas)
                ->sortByDesc('kapasitas')
                ->values();

            return $sufficient->concat($fallbackAllocated)->values();
        }

        $isFakultasCourse = $this->isFakultasScope || $this->isFakultasCourseObject($mk);

        $kandidat = Ruangan::where('is_active', 1)
            ->where('kapasitas', '>=', $mk->kapasitas_per_kelas)
            ->when(
                $mk->butuh_lab,
                fn ($q) => $q->where('tipe', 'Lab'),
                fn ($q) => $q->whereIn('tipe', ['Ruang Kelas', 'Aula', 'Auditorium'])
            )
            ->get()
            ->reject(fn ($r) => $this->ruanganBentrok($r->id, $slot))
            ->values();

        if (! $mk->butuh_lab) {
            if ($isFakultasCourse && $kandidat->isNotEmpty()) {
                return $this->filterDanUrutkanRuanganFakultas($kandidat);
            }

            return $kandidat;
        }

        $targetProdiKey = $this->resolveMkProdiKey($mk);
        if (! $targetProdiKey) {
            return $kandidat;
        }

        // Kelompokkan laboratorium berdasarkan kecocokan peruntukan Prodi:
        // 1. Lab khusus yang dialokasikan untuk Prodi MK ini ($dedicatedForThisProdi)
        // 2. Lab umum yang tidak dikhususkan untuk Prodi lain ($generalLabs)
        // 3. Lab yang dikhususkan untuk Prodi LAIN -> dikecualikan agar tidak dipakai Prodi ini
        $dedicatedForThisProdi = $kandidat->filter(function (Ruangan $r) use ($targetProdiKey) {
            $allocatedKeys = $r->getAllocatedProdiKeys();

            return ! empty($allocatedKeys) && in_array($targetProdiKey, $allocatedKeys, true);
        })->values();

        $generalLabs = $kandidat->filter(function (Ruangan $r) {
            return empty($r->getAllocatedProdiKeys());
        })->values();

        return $dedicatedForThisProdi->concat($generalLabs)->values();
    }

    protected function isFakultasTarget(?string $prodi): bool
    {
        $norm = strtolower(trim((string) $prodi));
        if ($norm === '') {
            return false;
        }

        return in_array($norm, [
            'fakultas_all',
            'mkwu_mkwf',
            'fakultas_dan_universitas',
            'semua_fakultas',
            'universitas',
            'mkwu',
            'mk universitas',
            'fakultas',
            'mkwf',
            'mk fakultas',
        ], true)
            || str_contains($norm, 'universitas')
            || str_contains($norm, 'fakultas');
    }

    protected function isFakultasCourseObject(MataKuliahDetail $mk): bool
    {
        $kode = strtoupper(trim((string) $mk->kode_mk));
        $prodi = strtolower(trim((string) $mk->prodi));

        return in_array($mk->kategori, ['MK Universitas', 'MK Fakultas'], true)
            || str_starts_with($kode, 'UNV')
            || str_starts_with($kode, 'FST')
            || str_contains($prodi, 'universitas')
            || str_contains($prodi, 'fakultas');
    }

    protected function resolveFakultasRoomOptions(?string $prodi, array $options = []): void
    {
        $this->isFakultasScope = $this->isFakultasTarget($prodi);
        $this->allowFakultasClassrooms = true;

        if (($options['fakultas_room_mode'] ?? null) === 'auditorium_only') {
            $this->allowFakultasClassrooms = false;
        } elseif (array_key_exists('allow_fakultas_classrooms', $options) && ! (bool) $options['allow_fakultas_classrooms']) {
            $this->allowFakultasClassrooms = false;
        }
    }

    /**
     * Filter & prioritas ruangan untuk MK Fakultas / Universitas (MKWU & MKWF):
     *  - HANYA boleh memakai Auditorium/Aula (prioritas 0) atau Ruangan Kelas yang SUDAH diklaim Fakultas (prioritas 1).
     *  - Ruangan Kelas yang belum diklaim atau milik Prodi TIDAK PERNAH digunakan oleh generate otomatis Fakultas.
     */
    protected function filterDanUrutkanRuanganFakultas(Collection $kandidat): Collection
    {
        $claimedRoomIds = [];
        if (Schema::hasTable('study_program_rooms')) {
            $claimedRoomIds = StudyProgramRoom::query()
                ->pluck('room_id')
                ->map(fn ($id) => (int) $id)
                ->flip()
                ->all();
        }

        return $kandidat
            ->filter(function (Ruangan $r) use ($claimedRoomIds) {
                if (in_array($r->tipe, ['Aula', 'Auditorium'], true)) {
                    return true;
                }

                return $this->allowFakultasClassrooms
                    && $r->tipe === 'Ruang Kelas'
                    && strtolower(trim((string) $r->prodi)) === 'fakultas'
                    && ! isset($claimedRoomIds[(int) $r->id]);
            })
            ->sortBy(function (Ruangan $r) {
                $tier = in_array($r->tipe, ['Aula', 'Auditorium'], true) ? 0 : 1;

                return [$tier, (int) $r->kapasitas, (int) $r->id];
            })
            ->values();
    }

    /**
     * Menentukan kunci Prodi standar dari MataKuliahDetail (untuk pencocokan laboratorium Prodi).
     */
    protected function resolveMkProdiKey(MataKuliahDetail $mk): ?string
    {
        $fromProdi = Ruangan::normalizeProdiKey($mk->prodi);
        if ($fromProdi) {
            return $fromProdi;
        }

        $kode = strtoupper(trim((string) $mk->kode_mk));
        if (str_starts_with($kode, 'IF') || str_starts_with($kode, 'INF') || str_starts_with($kode, 'TIF')) {
            return 'informatika';
        }
        if (str_starts_with($kode, 'TE') || str_starts_with($kode, 'EEL')) {
            return 'elektro';
        }

        return Ruangan::normalizeProdiKey($mk->nama_mk);
    }

    protected function ruanganBentrok(int $ruanganId, array $slot): bool
    {
        foreach ($this->pakaiRuangan as $p) {
            if ($p['hari'] !== $slot['hari']) {
                continue;
            }
            if ($p['ruangan_id'] !== $ruanganId) {
                continue;
            }
            if ($this->tumpang($slot['mulai'], $slot['selesai'], $p['mulai'], $p['selesai'])) {
                return true;
            }
        }

        return false;
    }

    protected function dosenBentrok(?int $dosenId, array $slot): bool
    {
        if (! $dosenId) {
            return false;
        }
        foreach ($this->pakaiDosen[$dosenId] ?? [] as $p) {
            if ($p['hari'] !== $slot['hari']) {
                continue;
            }
            if ($this->tumpang($slot['mulai'], $slot['selesai'], $p['mulai'], $p['selesai'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string|list<string>  $cohort
     */
    protected function cohortBentrok(string|array $cohort, array $slot): bool
    {
        $cohortsToCheck = [];
        foreach ((array) $cohort as $coh) {
            if (! is_string($coh) || $coh === '') {
                continue;
            }
            $cohortsToCheck[] = $coh;
            $parts = explode('|', $coh);
            if (count($parts) >= 3) {
                $cohortsToCheck[] = $parts[0].'|'.$parts[1];
            }
        }

        foreach (array_values(array_unique($cohortsToCheck)) as $c) {
            foreach ($this->kunciCohort[$c] ?? [] as $p) {
                if ($p['hari'] !== $slot['hari']) {
                    continue;
                }
                if ($this->tumpang($slot['mulai'], $slot['selesai'], $p['mulai'], $p['selesai'])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  string|list<string>  $cohort
     */
    protected function kunciCohortSlot(string|array $cohort, array $slot): void
    {
        foreach (array_values(array_unique((array) $cohort)) as $coh) {
            if (! is_string($coh) || $coh === '') {
                continue;
            }
            $this->kunciCohort[$coh][] = [
                'hari' => $slot['hari'],
                'mulai' => $slot['mulai'],
                'selesai' => $slot['selesai'],
            ];
        }
    }

    protected function dosenList(MataKuliahDetail $mk): array
    {
        return array_values(array_unique(array_filter([
            $mk->dosen_ketua_id,
            $mk->dosen_anggota_id,
            $mk->dosen_anggota_2_id,
            $mk->dosen_anggota_3_id,
        ])));
    }

    /* ------------------------------------------------------------------ */
    /* Simpan */
    /* ------------------------------------------------------------------ */

    protected function simpan(
        MataKuliahDetail $mk,
        int $no,
        array $slot,
        ?Ruangan $ruangan,
        ?int $dosenId,
        ?string $peran
    ): void {
        // Tentukan label kelas satuan untuk rombel ke-$no (misal "A, B, C" -> rombel 1="A", 2="B", 3="C")
        $rawKelas = trim((string) ($mk->kelas ?? ''));
        $kelasParts = $rawKelas !== ''
            ? array_values(array_filter(array_map('trim', explode(',', strtoupper($rawKelas)))))
            : [];

        if (count($kelasParts) > 1) {
            $kelas = $kelasParts[$no - 1] ?? chr(64 + min(26, max(1, $no)));
            $kodeRombel = $mk->kode_mk.'-'.$kelas;
        } elseif (count($kelasParts) === 1 && $mk->jumlah_kelas <= 1) {
            $kelas = $kelasParts[0];
            $kodeRombel = $mk->kode_mk;
        } elseif ($mk->jumlah_kelas > 1) {
            $kelas = chr(64 + min(26, max(1, $no)));
            $kodeRombel = $mk->kode_mk.'-'.$kelas;
        } else {
            $kelas = null;
            $kodeRombel = $mk->kode_mk.'-'.$no;
        }

        if ($mk->jumlah_kelas > 1) {
            // Untuk kelas paralel yang berjalan di slot yang sama pada ruangan berbeda,
            // masing-masing kelas diampu oleh satu dosen ($dosenId) agar dosen anggota tidak tercatat ganda di dua ruangan bersamaan.
            $dosenAnggota1 = null;
            $dosenAnggota2 = null;
            $dosenAnggota3 = null;
        } else {
            $dosenAnggota1 = ($mk->dosen_anggota_id && $mk->dosen_anggota_id !== $dosenId) ? $mk->dosen_anggota_id : null;
            $dosenAnggota2 = ($mk->dosen_anggota_2_id && $mk->dosen_anggota_2_id !== $dosenId) ? $mk->dosen_anggota_2_id : null;
            $dosenAnggota3 = ($mk->dosen_anggota_3_id && $mk->dosen_anggota_3_id !== $dosenId) ? $mk->dosen_anggota_3_id : null;
        }

        $laboratoryId = null;
        if ($mk->butuh_lab && $ruangan && Schema::hasTable('laboratories')) {
            $laboratoryId = Laboratory::where('name', $ruangan->nama)
                ->orWhere(function ($q) use ($ruangan) {
                    if (! empty($ruangan->kode)) {
                        $q->where('code', $ruangan->kode);
                    }
                })
                ->value('id');
        }

        $rombel = Rombel::updateOrCreate(
            [
                'mata_kuliah_detail_id' => $mk->id,
                'nomor_rombel' => $no,
            ],
            [
                'kode_rombel' => $kodeRombel,
                'kelas' => $kelas,
                'kapasitas' => $mk->kapasitas_per_kelas,
                'ruangan_id' => $ruangan?->id,
                'laboratory_id' => $laboratoryId,
                'hari' => $slot['hari'],
                'jam_mulai' => $this->format($slot['mulai']),
                'jam_selesai' => $this->format($slot['selesai']),
                'dosen_pengampu_id' => $dosenId,
                'dosen_anggota_1_id' => $dosenAnggota1,
                'dosen_anggota_2_id' => $dosenAnggota2,
                'dosen_anggota_3_id' => $dosenAnggota3,
                'peran_dosen' => $peran,
                'is_active' => 1,
                'is_manual' => false,
            ]
        );

        $jadwal = Jadwal::updateOrCreate(
            ['rombel_id' => $rombel->id],
            [
                'ruangan_id' => $ruangan?->id,
                'laboratory_id' => $laboratoryId,
                'dosen_id' => $dosenId,
                'dosen_anggota_1_id' => $dosenAnggota1,
                'dosen_anggota_2_id' => $dosenAnggota2,
                'dosen_anggota_3_id' => $dosenAnggota3,
                'hari' => $slot['hari'],
                'jam_mulai' => $this->format($slot['mulai']),
                'jam_selesai' => $this->format($slot['selesai']),
                'is_active' => 1,
                'is_manual' => false,
            ]
        );

        $jadwalId = (int) $jadwal->id;
        $this->generatedJadwalIds[] = $jadwalId;
        if ($dosenId) {
            $this->pakaiDosenKetua[(int) $dosenId][] = [
                'hari' => $slot['hari'],
                'mulai' => $slot['mulai'],
                'selesai' => $slot['selesai'],
            ];
        }
        $this->tersimpan[] = compact('mk', 'no', 'slot', 'ruangan', 'dosenId', 'peran', 'jadwalId');
    }

    /* ------------------------------------------------------------------ */
    /* Post-Placement Optimizer: Kedekatan Jadwal Dosen Ketua             */
    /* ------------------------------------------------------------------ */

    /**
     * Optimasi lintas semester setelah seluruh semester pada satu periode selesai di-generate,
     * agar kelas-kelas milik Dosen Ketua yang sama pada hari yang sama (meski beda semester/kelas)
     * disusun berdekatan tanpa mengubah jadwal manual maupun melanggar hard constraints.
     */
    public function optimasiKedekatanDosenKetuaLintasSemester(array $semesters, ?string $prodi = null, array $options = []): int
    {
        $semesters = array_values(array_unique(array_map('intval', $semesters)));
        if (empty($semesters)) {
            return 0;
        }

        return DB::transaction(function () use ($semesters, $prodi, $options) {
            $this->inisialisasiKonfigurasiOptimasi($prodi, $options);

            $mkQuery = MataKuliahDetail::where('is_active', true)->whereIn('semester', $semesters);
            $this->applyProdiFilter($mkQuery, $prodi);
            $mkIds = $mkQuery->where('tipe', '!=', 'Pilihan')->pluck('id');

            if ($mkIds->isEmpty()) {
                return 0;
            }

            $targetJadwalIds = Jadwal::where('is_active', 1)
                ->where('is_manual', false)
                ->whereHas('rombel', fn ($q) => $q->whereIn('mata_kuliah_detail_id', $mkIds))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($targetJadwalIds)) {
                return 0;
            }

            return $this->optimasiKedekatanDosenKetua($targetJadwalIds, $options);
        });
    }

    /**
     * Local-search post-placement optimizer (Steepest-Descent Shift & Swap):
     * Merapatkan jadwal pada hari yang sama untuk Dosen Ketua (`dosen_id`) yang sama
     * sehingga waktu tunggu antar kelas di hari tersebut seminimal mungkin
     * (misal: Fadil 07:30-10:00, Marteleli 10:00-12:30, Fadil 13:00-15:30
     *  -> Fadil 07:30-10:00 & 10:00-12:30, Marteleli 13:00-15:30).
     *
     * Hard constraints yang dijaga ketat:
     * - Jadwal manual (`is_manual = true`) dan MK Pilihan tidak pernah dipindahkan.
     * - Nol bentrok ruangan, nol bentrok dosen (Ketua & Anggota 1..3), nol bentrok cohort/kelas.
     * - Mematuhi batas istirahat siang (12:30-13:00) dan Sholat Jumat (11:50-12:50).
     * - Mematuhi kecocokan ruangan/lab, kapasitas, jenis praktikum, dan alokasi Prodi.
     *
     * @param  list<int>|null  $targetJadwalIds  Daftar ID jadwal otomatis yang boleh dipindahkan (null = semua jadwal otomatis non-Pilihan aktif)
     */
    public function optimasiKedekatanDosenKetua(?array $targetJadwalIds = null, array $options = []): int
    {
        if (empty($this->hariTersedia) || ! empty($options['hari'])) {
            $this->hariTersedia = array_values(array_intersect(self::HARI, $options['hari'] ?? self::HARI));
            if (empty($this->hariTersedia)) {
                $this->hariTersedia = self::HARI;
            }
        }

        if (empty($this->slotMulaiTersedia) || ! empty($options['jam_mulai'])) {
            $this->slotMulaiTersedia = array_values(array_intersect(self::SLOT_MULAI, $options['jam_mulai'] ?? self::SLOT_MULAI));
            if (empty($this->slotMulaiTersedia)) {
                $this->slotMulaiTersedia = self::SLOT_MULAI;
            }
        }

        if (! empty($options['strict_prodi_allocation'])) {
            $this->strictProdiAllocation = true;
            $this->allowedClassroomIds = array_values(array_unique(array_map('intval', $options['allowed_classroom_ids'] ?? [])));
            $this->allowedLabIds = array_values(array_unique(array_map('intval', $options['allowed_lab_ids'] ?? [])));
        }

        if (isset($options['fakultas_room_mode']) || array_key_exists('allow_fakultas_classrooms', $options)) {
            $this->allowFakultasClassrooms = (($options['fakultas_room_mode'] ?? null) !== 'auditorium_only')
                && (! array_key_exists('allow_fakultas_classrooms', $options) || (bool) $options['allow_fakultas_classrooms']);
        }

        $activeJadwals = Jadwal::with(['rombel.mataKuliah', 'ruangan'])
            ->where('is_active', 1)
            ->get();

        if ($activeJadwals->count() < 2) {
            return 0;
        }

        $targetSet = $targetJadwalIds !== null
            ? array_fill_keys(array_map('intval', $targetJadwalIds), true)
            : null;

        $allRooms = Ruangan::where('is_active', 1)->get()->keyBy('id');
        $labMetaByName = [];
        $labMetaByCode = [];
        if (Schema::hasTable('laboratories')) {
            foreach (Laboratory::where('status', 'ACTIVE')->get() as $lab) {
                $meta = [
                    'id' => (int) $lab->id,
                    'lab_type' => mb_strtolower(trim((string) ($lab->lab_type ?? ''))),
                ];
                $labMetaByName[$lab->name] = $meta;
                if (! empty($lab->code)) {
                    $labMetaByCode[$lab->code] = $meta;
                }
            }
        }

        $entries = [];
        foreach ($activeJadwals as $j) {
            $mulai = $this->menit($j->jam_mulai);
            $selesai = $this->menit($j->jam_selesai);
            $mk = $j->rombel?->mataKuliah;
            $isPilihan = $mk && $mk->tipe === 'Pilihan';

            $cohort = null;
            $cohorts = [];
            if ($mk) {
                $cohorts = $isPilihan
                    ? [$this->namaCohort($mk->prodi, (int) $mk->semester)]
                    : $this->cohortsUntukMk($mk, null, $j->rombel?->kelas ?: $mk->kelas);
                $cohort = $cohorts[0] ?? null;
            }

            $isMovable = ! $j->is_manual
                && ! $isPilihan
                && $mk !== null
                && $j->rombel !== null
                && ($targetSet === null || isset($targetSet[(int) $j->id]));

            $entries[(int) $j->id] = [
                'id' => (int) $j->id,
                'rombel_id' => (int) $j->rombel_id,
                'hari' => (string) $j->hari,
                'mulai' => $mulai,
                'selesai' => $selesai,
                'durasi' => max(50, $selesai - $mulai),
                'ruangan_id' => $j->ruangan_id ? (int) $j->ruangan_id : null,
                'laboratory_id' => $j->laboratory_id ? (int) $j->laboratory_id : null,
                'dosen_id' => $j->dosen_id ? (int) $j->dosen_id : null,
                'dosens' => array_values(array_unique(array_filter([
                    $j->dosen_id ? (int) $j->dosen_id : null,
                    $j->dosen_anggota_1_id ? (int) $j->dosen_anggota_1_id : null,
                    $j->dosen_anggota_2_id ? (int) $j->dosen_anggota_2_id : null,
                    $j->dosen_anggota_3_id ? (int) $j->dosen_anggota_3_id : null,
                ]))),
                'cohort' => $cohort,
                'cohorts' => $cohorts,
                'is_pilihan' => $isPilihan,
                'is_manual' => (bool) $j->is_manual,
                'movable' => $isMovable,
                'mk' => $mk,
                'dirty' => false,
            ];
        }

        $movableIds = array_values(array_filter(
            array_keys($entries),
            fn (int $id) => $entries[$id]['movable']
        ));

        if (empty($movableIds)) {
            return 0;
        }

        $movesCount = 0;
        $maxPasses = 24;

        for ($pass = 0; $pass < $maxPasses; $pass++) {
            $currentEval = $this->evaluasiBiayaOptimasi($entries);
            if ($currentEval['ketua_cost'] <= 0 || empty($currentEval['problematic_ketua_days'])) {
                break;
            }

            $problematicEntryIds = [];
            foreach ($movableIds as $id) {
                $dId = $entries[$id]['dosen_id'];
                $hari = $entries[$id]['hari'];
                if ($dId && isset($currentEval['problematic_ketua_days'][$dId][$hari])) {
                    $problematicEntryIds[] = $id;
                }
            }

            if (empty($problematicEntryIds)) {
                break;
            }

            $bestMove = null;
            $bestCost = $currentEval['ketua_cost'];
            $bestEarliness = $currentEval['earliness_cost'];

            // 1. Same-Day Single Shift (pindahkan kelas ke slot kosong yang lebih dekat pada hari yang sama)
            foreach ($problematicEntryIds as $idA) {
                $entryA = $entries[$idA];
                $validStarts = $this->slotMulaiTersedia;

                foreach ($validStarts as $startStr) {
                    $newMulai = $this->menit($startStr);
                    $newSelesai = $newMulai + $entryA['durasi'];

                    if ($newMulai === $entryA['mulai']) {
                        continue;
                    }
                    if (! $this->apakahWaktuSlotValid($entryA['hari'], $newMulai, $newSelesai)) {
                        continue;
                    }
                    if ($this->adaKonflikDosenAtauCohort($entries, $entryA, $entryA['hari'], $newMulai, $newSelesai, [$idA])) {
                        continue;
                    }

                    $roomChoice = $this->pilihRuanganBebasUntukOptimasi(
                        $entries,
                        $entryA,
                        $entryA['hari'],
                        $newMulai,
                        $newSelesai,
                        [$idA],
                        $allRooms,
                        $labMetaByName,
                        $labMetaByCode
                    );
                    if ($roomChoice === false) {
                        continue;
                    }

                    $origA = $entries[$idA];
                    $entries[$idA]['mulai'] = $newMulai;
                    $entries[$idA]['selesai'] = $newSelesai;
                    $entries[$idA]['ruangan_id'] = $roomChoice['ruangan_id'];
                    $entries[$idA]['laboratory_id'] = $roomChoice['laboratory_id'];

                    $newEval = $this->evaluasiBiayaOptimasi($entries);
                    $entries[$idA] = $origA;

                    if (
                        $newEval['ketua_cost'] < $currentEval['ketua_cost']
                        && $newEval['cohort_long_gaps'] <= $currentEval['cohort_long_gaps']
                        && (
                            $newEval['ketua_cost'] < $bestCost
                            || ($newEval['ketua_cost'] === $bestCost && $newEval['earliness_cost'] < $bestEarliness)
                        )
                    ) {
                        $bestCost = $newEval['ketua_cost'];
                        $bestEarliness = $newEval['earliness_cost'];
                        $bestMove = [
                            'type' => 'shift',
                            'idA' => $idA,
                            'hariA' => $entryA['hari'],
                            'mulaiA' => $newMulai,
                            'selesaiA' => $newSelesai,
                            'ruanganA' => $roomChoice['ruangan_id'],
                            'labA' => $roomChoice['laboratory_id'],
                        ];
                    }
                }
            }

            // 2. Same-Day Pairwise Swap (tukar slot waktu antara dua jadwal otomatis di hari yang sama)
            $triedPairs = [];
            foreach ($problematicEntryIds as $idA) {
                $entryA = $entries[$idA];

                foreach ($movableIds as $idB) {
                    if ($idB === $idA) {
                        continue;
                    }

                    $entryB = $entries[$idB];
                    if ($entryB['hari'] !== $entryA['hari']) {
                        continue;
                    }

                    $pairKey = $idA < $idB ? "{$idA}:{$idB}" : "{$idB}:{$idA}";
                    if (isset($triedPairs[$pairKey])) {
                        continue;
                    }
                    $triedPairs[$pairKey] = true;

                    if ($entryA['mulai'] === $entryB['mulai'] && $entryA['selesai'] === $entryB['selesai']) {
                        continue;
                    }
                    if ($entryA['dosen_id'] === $entryB['dosen_id'] && $entryA['durasi'] === $entryB['durasi']) {
                        continue;
                    }

                    $candidate = $this->evaluasiSwapPasangan(
                        $entries,
                        $idA,
                        $idB,
                        $currentEval,
                        $bestCost,
                        $bestEarliness,
                        $allRooms,
                        $labMetaByName,
                        $labMetaByCode
                    );

                    if ($candidate !== null) {
                        $bestCost = $candidate['cost'];
                        $bestEarliness = $candidate['earliness'];
                        $bestMove = $candidate['move'];
                    }
                }
            }

            // 3. Cross-Day Single Shift: jika tidak bisa dirapatkan berderet di hari yang sama (gap > 60 menit),
            // pindahkan ke hari berikutnya ("besoknya") atau hari lain yang bebas jeda jauh.
            if ($bestMove === null && $currentEval['max_ketua_gap'] > 60 && count($this->hariTersedia) > 1) {
                $bestDayDistance = PHP_INT_MAX;
                $totalDays = count($this->hariTersedia);

                foreach ($problematicEntryIds as $idA) {
                    $entryA = $entries[$idA];
                    $dIdA = $entryA['dosen_id'];
                    if (! $dIdA || ($currentEval['problematic_ketua_days'][$dIdA][$entryA['hari']] ?? 0) <= 60) {
                        continue;
                    }

                    $origDayIdx = array_search($entryA['hari'], $this->hariTersedia, true);
                    $candidateDays = [];
                    if ($origDayIdx !== false) {
                        for ($offset = 1; $offset < $totalDays; $offset++) {
                            $candidateDays[] = [
                                'hari' => $this->hariTersedia[($origDayIdx + $offset) % $totalDays],
                                'distance' => $offset,
                            ];
                        }
                    } else {
                        foreach ($this->hariTersedia as $idx => $h) {
                            if ($h !== $entryA['hari']) {
                                $candidateDays[] = ['hari' => $h, 'distance' => $idx + 1];
                            }
                        }
                    }

                    foreach ($candidateDays as $dayCand) {
                        $targetHari = $dayCand['hari'];
                        $dayDistance = $dayCand['distance'];

                        foreach ($this->slotMulaiTersedia as $startStr) {
                            $newMulai = $this->menit($startStr);
                            $newSelesai = $newMulai + $entryA['durasi'];

                            if (! $this->apakahWaktuSlotValid($targetHari, $newMulai, $newSelesai)) {
                                continue;
                            }
                            if ($this->adaKonflikDosenAtauCohort($entries, $entryA, $targetHari, $newMulai, $newSelesai, [$idA])) {
                                continue;
                            }

                            $roomChoice = $this->pilihRuanganBebasUntukOptimasi(
                                $entries,
                                $entryA,
                                $targetHari,
                                $newMulai,
                                $newSelesai,
                                [$idA],
                                $allRooms,
                                $labMetaByName,
                                $labMetaByCode
                            );
                            if ($roomChoice === false) {
                                continue;
                            }

                            $origA = $entries[$idA];
                            $entries[$idA]['hari'] = $targetHari;
                            $entries[$idA]['mulai'] = $newMulai;
                            $entries[$idA]['selesai'] = $newSelesai;
                            $entries[$idA]['ruangan_id'] = $roomChoice['ruangan_id'];
                            $entries[$idA]['laboratory_id'] = $roomChoice['laboratory_id'];

                            $newEval = $this->evaluasiBiayaOptimasi($entries);
                            $entries[$idA] = $origA;

                            if (
                                $newEval['ketua_cost'] < $currentEval['ketua_cost']
                                && $newEval['max_ketua_gap'] <= $currentEval['max_ketua_gap']
                                && $newEval['cohort_long_gaps'] <= $currentEval['cohort_long_gaps']
                                && (
                                    $newEval['ketua_cost'] < $bestCost
                                    || ($newEval['ketua_cost'] === $bestCost && $dayDistance < $bestDayDistance)
                                    || ($newEval['ketua_cost'] === $bestCost && $dayDistance === $bestDayDistance && $newEval['earliness_cost'] < $bestEarliness)
                                )
                            ) {
                                $bestCost = $newEval['ketua_cost'];
                                $bestDayDistance = $dayDistance;
                                $bestEarliness = $newEval['earliness_cost'];
                                $bestMove = [
                                    'type' => 'shift',
                                    'idA' => $idA,
                                    'hariA' => $targetHari,
                                    'mulaiA' => $newMulai,
                                    'selesaiA' => $newSelesai,
                                    'ruanganA' => $roomChoice['ruangan_id'],
                                    'labA' => $roomChoice['laboratory_id'],
                                ];
                            }
                        }
                    }
                }
            }

            // 4. Cross-Day Fallback Swap (jika tidak ada shift/swap di hari yang sama maupun slot kosong lintas hari, dan masih ada gap > 60 menit)
            if ($bestMove === null && $currentEval['max_ketua_gap'] > 60) {
                $triedCrossPairs = [];
                foreach ($problematicEntryIds as $idA) {
                    $entryA = $entries[$idA];
                    $dIdA = $entryA['dosen_id'];
                    if (! $dIdA || ($currentEval['problematic_ketua_days'][$dIdA][$entryA['hari']] ?? 0) <= 60) {
                        continue;
                    }

                    foreach ($movableIds as $idB) {
                        if ($idB === $idA) {
                            continue;
                        }
                        $entryB = $entries[$idB];
                        if ($entryB['hari'] === $entryA['hari'] || $entryA['durasi'] !== $entryB['durasi']) {
                            continue;
                        }

                        $pairKey = $idA < $idB ? "{$idA}:{$idB}" : "{$idB}:{$idA}";
                        if (isset($triedCrossPairs[$pairKey])) {
                            continue;
                        }
                        $triedCrossPairs[$pairKey] = true;

                        $candidate = $this->evaluasiSwapPasangan(
                            $entries,
                            $idA,
                            $idB,
                            $currentEval,
                            $bestCost,
                            $bestEarliness,
                            $allRooms,
                            $labMetaByName,
                            $labMetaByCode,
                            true
                        );

                        if ($candidate !== null) {
                            $bestCost = $candidate['cost'];
                            $bestEarliness = $candidate['earliness'];
                            $bestMove = $candidate['move'];
                        }
                    }
                }
            }

            if ($bestMove === null) {
                break;
            }

            if ($bestMove['type'] === 'shift') {
                $idA = $bestMove['idA'];
                $entries[$idA]['hari'] = $bestMove['hariA'];
                $entries[$idA]['mulai'] = $bestMove['mulaiA'];
                $entries[$idA]['selesai'] = $bestMove['selesaiA'];
                $entries[$idA]['ruangan_id'] = $bestMove['ruanganA'];
                $entries[$idA]['laboratory_id'] = $bestMove['labA'];
                $entries[$idA]['dirty'] = true;
            } else {
                $idA = $bestMove['idA'];
                $idB = $bestMove['idB'];

                $entries[$idA]['hari'] = $bestMove['hariA'];
                $entries[$idA]['mulai'] = $bestMove['mulaiA'];
                $entries[$idA]['selesai'] = $bestMove['selesaiA'];
                $entries[$idA]['ruangan_id'] = $bestMove['ruanganA'];
                $entries[$idA]['laboratory_id'] = $bestMove['labA'];
                $entries[$idA]['dirty'] = true;

                $entries[$idB]['hari'] = $bestMove['hariB'];
                $entries[$idB]['mulai'] = $bestMove['mulaiB'];
                $entries[$idB]['selesai'] = $bestMove['selesaiB'];
                $entries[$idB]['ruangan_id'] = $bestMove['ruanganB'];
                $entries[$idB]['laboratory_id'] = $bestMove['labB'];
                $entries[$idB]['dirty'] = true;
            }

            $movesCount++;
        }

        if ($movesCount > 0) {
            foreach ($entries as $entry) {
                if (! $entry['dirty']) {
                    continue;
                }

                $payload = [
                    'hari' => $entry['hari'],
                    'jam_mulai' => $this->format($entry['mulai']),
                    'jam_selesai' => $this->format($entry['selesai']),
                    'ruangan_id' => $entry['ruangan_id'],
                    'laboratory_id' => $entry['laboratory_id'],
                ];

                Jadwal::where('id', $entry['id'])->update($payload);
                Rombel::where('id', $entry['rombel_id'])->update($payload);
            }
        }

        return $movesCount;
    }

    protected function inisialisasiKonfigurasiOptimasi(?string $prodi, array $options = []): void
    {
        $this->allowedClassroomIds = null;
        $this->allowedLabIds = null;
        $this->strictProdiAllocation = false;
        $this->hariTersedia = array_values(array_intersect(self::HARI, $options['hari'] ?? self::HARI));
        $this->slotMulaiTersedia = array_values(array_intersect(self::SLOT_MULAI, $options['jam_mulai'] ?? self::SLOT_MULAI));

        if (empty($this->hariTersedia)) {
            $this->hariTersedia = self::HARI;
        }
        if (empty($this->slotMulaiTersedia)) {
            $this->slotMulaiTersedia = self::SLOT_MULAI;
        }

        if (! empty($options['strict_prodi_allocation'])) {
            $this->strictProdiAllocation = true;
            $this->allowedClassroomIds = array_values(array_unique(array_map('intval', $options['allowed_classroom_ids'] ?? [])));
            $this->allowedLabIds = array_values(array_unique(array_map('intval', $options['allowed_lab_ids'] ?? [])));
        } else {
            $this->deteksiAlokasiRuanganProdiOtomatis($prodi, isset($options['prodi_id']) ? (int) $options['prodi_id'] : null);
        }

        $this->resolveFakultasRoomOptions($prodi, $options);
    }

    protected function muatUlangStateSetelahOptimasi(): void
    {
        $this->pakaiRuangan = [];
        $this->pakaiDosen = [];
        $this->pakaiDosenKetua = [];
        $this->kunciCohort = [];

        $allActive = Jadwal::with(['rombel.mataKuliah', 'ruangan'])
            ->where('is_active', 1)
            ->get();

        $byId = $allActive->keyBy('id');

        foreach ($allActive as $j) {
            $mulai = $this->menit($j->jam_mulai);
            $selesai = $this->menit($j->jam_selesai);

            if ($j->ruangan_id) {
                $this->pakaiRuangan[] = [
                    'hari' => $j->hari,
                    'ruangan_id' => (int) $j->ruangan_id,
                    'mulai' => $mulai,
                    'selesai' => $selesai,
                ];
            }

            if ($j->dosen_id) {
                $this->pakaiDosenKetua[(int) $j->dosen_id][] = [
                    'hari' => $j->hari,
                    'mulai' => $mulai,
                    'selesai' => $selesai,
                ];
            }

            $dosenIds = array_unique(array_filter([
                $j->dosen_id,
                $j->dosen_anggota_1_id,
                $j->dosen_anggota_2_id,
                $j->dosen_anggota_3_id,
            ]));
            foreach ($dosenIds as $dId) {
                $this->pakaiDosen[$dId][] = [
                    'hari' => $j->hari,
                    'mulai' => $mulai,
                    'selesai' => $selesai,
                ];
            }

            $mk = $j->rombel?->mataKuliah;
            if ($mk && $mk->tipe !== 'Pilihan') {
                foreach ($this->cohortsUntukMk($mk, null, $j->rombel?->kelas ?: $mk->kelas) as $coh) {
                    $this->kunciCohort[$coh][] = [
                        'hari' => $j->hari,
                        'mulai' => $mulai,
                        'selesai' => $selesai,
                    ];
                }
            }
        }

        foreach ($this->tersimpan as &$item) {
            $jId = $item['jadwalId'] ?? null;
            if ($jId && $byId->has($jId)) {
                $j = $byId->get($jId);
                $item['slot'] = [
                    'hari' => $j->hari,
                    'mulai' => $this->menit($j->jam_mulai),
                    'selesai' => $this->menit($j->jam_selesai),
                ];
                $item['ruangan'] = $j->ruangan;
            }
        }
        unset($item);
    }

    /**
     * @return array{ketua_cost: int, earliness_cost: int, max_ketua_gap: int, cohort_long_gaps: int, problematic_ketua_days: array<int,array<string,int>>}
     */
    protected function evaluasiBiayaOptimasi(array $entries): array
    {
        $ketuaPerHari = [];
        $cohortPerHari = [];
        $earlinessCost = 0;

        foreach ($entries as $e) {
            if ($e['dosen_id']) {
                $ketuaPerHari[$e['dosen_id']][$e['hari']][] = $e;
            }
            if (! $e['is_pilihan']) {
                foreach ($e['cohorts'] ?? array_filter([$e['cohort'] ?? null]) as $cohKey) {
                    $cohortPerHari[$cohKey][$e['hari']][] = $e;
                }
            }
            $earlinessCost += max(0, $e['mulai'] - 450);
            if ($e['mulai'] >= 930) {
                $earlinessCost += 200; // Preferensi tetap jaga jadwal pagi/siang sebelum sore (15:30+) jika gap sama
            }
        }

        $ketuaCost = 0;
        $maxKetuaGap = 0;
        $problematic = [];

        foreach ($ketuaPerHari as $dosenId => $hariMap) {
            foreach ($hariMap as $hari => $list) {
                if (count($list) < 2) {
                    continue;
                }
                usort($list, fn ($a, $b) => $a['mulai'] <=> $b['mulai']);
                for ($i = 1; $i < count($list); $i++) {
                    $rawGap = max(0, $list[$i]['mulai'] - $list[$i - 1]['selesai']);
                    $effectiveGap = $this->hitungEffectiveGap((string) $hari, (int) $list[$i - 1]['selesai'], (int) $list[$i]['mulai']);

                    if ($effectiveGap > $maxKetuaGap) {
                        $maxKetuaGap = $effectiveGap;
                    }

                    if ($effectiveGap > 0) {
                        $problematic[$dosenId][$hari] = max($problematic[$dosenId][$hari] ?? 0, $effectiveGap);
                    }

                    $ketuaCost += ($effectiveGap * 10) + $rawGap;
                    if ($effectiveGap > 60) {
                        $ketuaCost += 1500 + (($effectiveGap - 60) * 40);
                    }
                    if ($effectiveGap >= 120) {
                        $ketuaCost += 4000;
                    }
                    if ($effectiveGap >= 150) {
                        $ketuaCost += 6000;
                    }
                }
            }
        }

        $cohortLongGaps = 0;
        foreach ($cohortPerHari as $hariMap) {
            foreach ($hariMap as $hari => $list) {
                if (count($list) < 2) {
                    continue;
                }
                usort($list, fn ($a, $b) => $a['mulai'] <=> $b['mulai']);
                for ($i = 1; $i < count($list); $i++) {
                    $effectiveGap = $this->hitungEffectiveGap((string) $hari, (int) $list[$i - 1]['selesai'], (int) $list[$i]['mulai']);
                    if ($effectiveGap > 120) {
                        $cohortLongGaps++;
                    }
                }
            }
        }

        return [
            'ketua_cost' => $ketuaCost,
            'earliness_cost' => $earlinessCost,
            'max_ketua_gap' => $maxKetuaGap,
            'cohort_long_gaps' => $cohortLongGaps,
            'problematic_ketua_days' => $problematic,
        ];
    }

    /**
     * @return array{cost: int, earliness: int, move: array}|null
     */
    protected function evaluasiSwapPasangan(
        array &$entries,
        int $idA,
        int $idB,
        array $currentEval,
        int $bestCost,
        int $bestEarliness,
        Collection $allRooms,
        array $labMetaByName,
        array $labMetaByCode,
        bool $requireNoHigherMaxGap = false
    ): ?array {
        $entryA = $entries[$idA];
        $entryB = $entries[$idB];

        $newHariA = $entryB['hari'];
        $newMulaiA = $entryB['mulai'];
        $newSelesaiA = $newMulaiA + $entryA['durasi'];

        $newHariB = $entryA['hari'];
        $newMulaiB = $entryA['mulai'];
        $newSelesaiB = $newMulaiB + $entryB['durasi'];

        if (
            ! $this->apakahWaktuSlotValid($newHariA, $newMulaiA, $newSelesaiA)
            || ! $this->apakahWaktuSlotValid($newHariB, $newMulaiB, $newSelesaiB)
        ) {
            return null;
        }

        // Cek konflik dosen & cohort masing-masing terhadap seluruh jadwal lain (selain A dan B)
        if (
            $this->adaKonflikDosenAtauCohort($entries, $entryA, $newHariA, $newMulaiA, $newSelesaiA, [$idA, $idB])
            || $this->adaKonflikDosenAtauCohort($entries, $entryB, $newHariB, $newMulaiB, $newSelesaiB, [$idA, $idB])
        ) {
            return null;
        }

        // Cek konflik antara A (di slot baru) dan B (di slot baru) satu sama lain
        if ($newHariA === $newHariB && $this->tumpang($newMulaiA, $newSelesaiA, $newMulaiB, $newSelesaiB)) {
            if (! empty(array_intersect($entryA['dosens'], $entryB['dosens']))) {
                return null;
            }
            if ($this->cohortsListKonflik($entryA['cohorts'] ?? array_filter([$entryA['cohort'] ?? null]), $entryB['cohorts'] ?? array_filter([$entryB['cohort'] ?? null]))) {
                return null;
            }
        }

        // Tentukan alokasi ruangan yang valid & bebas bentrok untuk A dan B di slot baru
        $roomPair = $this->resolveRuanganSwap(
            $entries,
            $entryA,
            $entryB,
            $newHariA,
            $newMulaiA,
            $newSelesaiA,
            $newHariB,
            $newMulaiB,
            $newSelesaiB,
            $allRooms,
            $labMetaByName,
            $labMetaByCode
        );

        if ($roomPair === null) {
            return null;
        }

        $origA = $entries[$idA];
        $origB = $entries[$idB];

        $entries[$idA]['hari'] = $newHariA;
        $entries[$idA]['mulai'] = $newMulaiA;
        $entries[$idA]['selesai'] = $newSelesaiA;
        $entries[$idA]['ruangan_id'] = $roomPair['ruanganA'];
        $entries[$idA]['laboratory_id'] = $roomPair['labA'];

        $entries[$idB]['hari'] = $newHariB;
        $entries[$idB]['mulai'] = $newMulaiB;
        $entries[$idB]['selesai'] = $newSelesaiB;
        $entries[$idB]['ruangan_id'] = $roomPair['ruanganB'];
        $entries[$idB]['laboratory_id'] = $roomPair['labB'];

        $newEval = $this->evaluasiBiayaOptimasi($entries);

        $entries[$idA] = $origA;
        $entries[$idB] = $origB;

        if (
            $newEval['ketua_cost'] >= $currentEval['ketua_cost']
            || $newEval['cohort_long_gaps'] > $currentEval['cohort_long_gaps']
        ) {
            return null;
        }

        if (
            $newEval['ketua_cost'] > $bestCost
            || ($newEval['ketua_cost'] === $bestCost && $newEval['earliness_cost'] >= $bestEarliness)
        ) {
            return null;
        }

        if ($requireNoHigherMaxGap && $newEval['max_ketua_gap'] > $currentEval['max_ketua_gap']) {
            return null;
        }

        return [
            'cost' => $newEval['ketua_cost'],
            'earliness' => $newEval['earliness_cost'],
            'move' => [
                'type' => 'swap',
                'idA' => $idA,
                'idB' => $idB,
                'hariA' => $newHariA,
                'mulaiA' => $newMulaiA,
                'selesaiA' => $newSelesaiA,
                'ruanganA' => $roomPair['ruanganA'],
                'labA' => $roomPair['labA'],
                'hariB' => $newHariB,
                'mulaiB' => $newMulaiB,
                'selesaiB' => $newSelesaiB,
                'ruanganB' => $roomPair['ruanganB'],
                'labB' => $roomPair['labB'],
            ],
        ];
    }

    protected function apakahWaktuSlotValid(string $hari, int $mulai, int $selesai): bool
    {
        if (! in_array($hari, $this->hariTersedia, true)) {
            return false;
        }
        if ($mulai < 450 || $selesai > 1080 || $selesai <= $mulai) {
            return false;
        }
        // Proteksi Sholat Jumat (11:50 - 12:50)
        if ($hari === 'Jumat' && $mulai < 770 && $selesai > 710) {
            return false;
        }
        // Proteksi istirahat siang (12:30 - 13:00)
        if ($mulai < 780 && $selesai > 750) {
            return false;
        }

        return true;
    }

    protected function cohortsKonflik(string $c1, string $c2): bool
    {
        if ($c1 === $c2) {
            return true;
        }

        $p1 = explode('|', $c1);
        $p2 = explode('|', $c2);

        if (count($p1) >= 2 && count($p2) >= 2 && $p1[0] === $p2[0] && $p1[1] === $p2[1]) {
            // Jika salah satu tidak punya label kelas (berlaku untuk seluruh semester), maka bentrok
            if (count($p1) < 3 || count($p2) < 3) {
                return true;
            }
        }

        return false;
    }

    protected function cohortsListKonflik(array $listA, array $listB): bool
    {
        foreach ($listA as $c1) {
            foreach ($listB as $c2) {
                if ($this->cohortsKonflik((string) $c1, (string) $c2)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function adaKonflikDosenAtauCohort(
        array $entries,
        array $movingEntry,
        string $hari,
        int $mulai,
        int $selesai,
        array $excludeIds
    ): bool {
        $movingCohorts = $movingEntry['cohorts'] ?? array_filter([$movingEntry['cohort'] ?? null]);
        foreach ($entries as $id => $other) {
            if (in_array($id, $excludeIds, true)) {
                continue;
            }
            if ($other['hari'] !== $hari) {
                continue;
            }
            if (! $this->tumpang($mulai, $selesai, $other['mulai'], $other['selesai'])) {
                continue;
            }

            if (! empty($movingEntry['dosens']) && ! empty($other['dosens'])) {
                if (! empty(array_intersect($movingEntry['dosens'], $other['dosens']))) {
                    return true;
                }
            }

            $otherCohorts = $other['cohorts'] ?? array_filter([$other['cohort'] ?? null]);
            if (! empty($movingCohorts) && ! empty($otherCohorts) && $this->cohortsListKonflik($movingCohorts, $otherCohorts)) {
                return true;
            }
        }

        return false;
    }

    protected function ruanganBebasPadaEntries(
        array $entries,
        ?int $ruanganId,
        string $hari,
        int $mulai,
        int $selesai,
        array $excludeIds
    ): bool {
        if ($ruanganId === null) {
            return true;
        }

        foreach ($entries as $id => $other) {
            if (in_array($id, $excludeIds, true)) {
                continue;
            }
            if ($other['hari'] !== $hari || $other['ruangan_id'] !== $ruanganId) {
                continue;
            }
            if ($this->tumpang($mulai, $selesai, $other['mulai'], $other['selesai'])) {
                return false;
            }
        }

        return true;
    }

    protected function apakahRuanganCocokUntukMk(
        MataKuliahDetail $mk,
        Ruangan $room,
        ?int $currentRoomId,
        array $labMetaByName,
        array $labMetaByCode
    ): bool {
        if ($mk->tanpa_ruangan) {
            return false;
        }
        if ($currentRoomId !== null && (int) $room->id === $currentRoomId) {
            return true;
        }
        if (! $room->is_active) {
            return false;
        }

        if ($mk->butuh_lab) {
            if ($room->tipe !== 'Lab') {
                return false;
            }
        } elseif ($this->isFakultasScope || $this->isFakultasCourseObject($mk)) {
            $isAudit = in_array($room->tipe, ['Aula', 'Auditorium'], true);
            $isClaimedFakultasRoom = $this->allowFakultasClassrooms
                && $room->tipe === 'Ruang Kelas'
                && strtolower(trim((string) $room->prodi)) === 'fakultas'
                && (! Schema::hasTable('study_program_rooms') || ! StudyProgramRoom::where('room_id', $room->id)->exists());

            if (! $isAudit && ! $isClaimedFakultasRoom) {
                return false;
            }
        } elseif (! in_array($room->tipe, ['Ruang Kelas', 'Aula', 'Auditorium'], true)) {
            return false;
        }

        $targetAllowedIds = $mk->butuh_lab ? $this->allowedLabIds : $this->allowedClassroomIds;
        if ($this->strictProdiAllocation || $targetAllowedIds !== null) {
            if (empty($targetAllowedIds) || ! in_array((int) $room->id, $targetAllowedIds, true)) {
                return false;
            }
        }

        if ((int) $room->kapasitas < (int) $mk->kapasitas_per_kelas) {
            return false;
        }

        if ($mk->butuh_lab) {
            $targetProdiKey = $this->resolveMkProdiKey($mk);
            $allocatedKeys = $room->getAllocatedProdiKeys();
            if ($targetProdiKey && ! empty($allocatedKeys) && ! in_array($targetProdiKey, $allocatedKeys, true)) {
                return false;
            }

            if (! empty($mk->jenis_praktikum)) {
                $wantedType = mb_strtolower(trim((string) $mk->jenis_praktikum));
                $meta = $labMetaByName[$room->nama] ?? ($room->kode ? ($labMetaByCode[$room->kode] ?? null) : null);
                $lt = $meta['lab_type'] ?? '';
                if ($lt !== '' && $lt !== $wantedType && ! str_contains($lt, $wantedType) && ! str_contains($wantedType, $lt)) {
                    return false;
                }
            }
        }

        return true;
    }

    protected function resolveLabIdUntukRuangan(MataKuliahDetail $mk, ?Ruangan $room, array $labMetaByName, array $labMetaByCode): ?int
    {
        if (! $mk->butuh_lab || ! $room) {
            return null;
        }

        $meta = $labMetaByName[$room->nama] ?? ($room->kode ? ($labMetaByCode[$room->kode] ?? null) : null);

        return $meta['id'] ?? null;
    }

    /**
     * @return array{ruangan_id: ?int, laboratory_id: ?int}|false
     */
    protected function pilihRuanganBebasUntukOptimasi(
        array $entries,
        array $entry,
        string $hari,
        int $mulai,
        int $selesai,
        array $excludeIds,
        Collection $allRooms,
        array $labMetaByName,
        array $labMetaByCode,
        ?array $reservedRoomSlot = null
    ) {
        /** @var MataKuliahDetail $mk */
        $mk = $entry['mk'];
        if ($mk->tanpa_ruangan) {
            return ['ruangan_id' => null, 'laboratory_id' => null];
        }

        $isReserved = function (int $roomId) use ($reservedRoomSlot, $hari, $mulai, $selesai): bool {
            if (! $reservedRoomSlot || $reservedRoomSlot['ruangan_id'] !== $roomId) {
                return false;
            }

            return $reservedRoomSlot['hari'] === $hari
                && $this->tumpang($mulai, $selesai, $reservedRoomSlot['mulai'], $reservedRoomSlot['selesai']);
        };

        // Prioritas 1: pertahankan ruangan yang sama jika tersedia di slot target
        if (
            $entry['ruangan_id'] !== null
            && ! $isReserved($entry['ruangan_id'])
            && $this->ruanganBebasPadaEntries($entries, $entry['ruangan_id'], $hari, $mulai, $selesai, $excludeIds)
        ) {
            return [
                'ruangan_id' => $entry['ruangan_id'],
                'laboratory_id' => $entry['laboratory_id'],
            ];
        }

        // Prioritas 2: cari ruangan lain yang cocok dan kosong di slot target
        $candidateRooms = ($this->isFakultasScope || $this->isFakultasCourseObject($mk)) && ! $mk->butuh_lab
            ? $this->filterDanUrutkanRuanganFakultas($allRooms)
            : $allRooms;

        foreach ($candidateRooms as $room) {
            if (! $this->apakahRuanganCocokUntukMk($mk, $room, $entry['ruangan_id'], $labMetaByName, $labMetaByCode)) {
                continue;
            }
            if ($isReserved((int) $room->id)) {
                continue;
            }
            if ($this->ruanganBebasPadaEntries($entries, (int) $room->id, $hari, $mulai, $selesai, $excludeIds)) {
                return [
                    'ruangan_id' => (int) $room->id,
                    'laboratory_id' => $this->resolveLabIdUntukRuangan($mk, $room, $labMetaByName, $labMetaByCode),
                ];
            }
        }

        return false;
    }

    /**
     * @return array{ruanganA: ?int, labA: ?int, ruanganB: ?int, labB: ?int}|null
     */
    protected function resolveRuanganSwap(
        array $entries,
        array $entryA,
        array $entryB,
        string $newHariA,
        int $newMulaiA,
        int $newSelesaiA,
        string $newHariB,
        int $newMulaiB,
        int $newSelesaiB,
        Collection $allRooms,
        array $labMetaByName,
        array $labMetaByCode
    ): ?array {
        $exclude = [$entryA['id'], $entryB['id']];
        $overlapAB = $newHariA === $newHariB && $this->tumpang($newMulaiA, $newSelesaiA, $newMulaiB, $newSelesaiB);

        // Mode 1: Pertahankan ruangan masing-masing (paling aman untuk swap Teori <-> Lab maupun beda kapasitas)
        $rA = $entryA['ruangan_id'];
        $rB = $entryB['ruangan_id'];
        $sameRoomOverlap = $overlapAB && $rA !== null && $rA === $rB;
        if (
            ! $sameRoomOverlap
            && $this->ruanganBebasPadaEntries($entries, $rA, $newHariA, $newMulaiA, $newSelesaiA, $exclude)
            && $this->ruanganBebasPadaEntries($entries, $rB, $newHariB, $newMulaiB, $newSelesaiB, $exclude)
        ) {
            return [
                'ruanganA' => $rA,
                'labA' => $entryA['laboratory_id'],
                'ruanganB' => $rB,
                'labB' => $entryB['laboratory_id'],
            ];
        }

        // Mode 2: Tukar ruangan sekaligus (A pakai ruangan B, B pakai ruangan A) jika keduanya kompatibel
        $roomObjA = $rA !== null ? $allRooms->get($rA) : null;
        $roomObjB = $rB !== null ? $allRooms->get($rB) : null;
        if (
            $roomObjA && $roomObjB
            && ! ($overlapAB && $rA === $rB)
            && $this->apakahRuanganCocokUntukMk($entryA['mk'], $roomObjB, $rA, $labMetaByName, $labMetaByCode)
            && $this->apakahRuanganCocokUntukMk($entryB['mk'], $roomObjA, $rB, $labMetaByName, $labMetaByCode)
            && $this->ruanganBebasPadaEntries($entries, $rB, $newHariA, $newMulaiA, $newSelesaiA, $exclude)
            && $this->ruanganBebasPadaEntries($entries, $rA, $newHariB, $newMulaiB, $newSelesaiB, $exclude)
        ) {
            return [
                'ruanganA' => $rB,
                'labA' => $this->resolveLabIdUntukRuangan($entryA['mk'], $roomObjB, $labMetaByName, $labMetaByCode),
                'ruanganB' => $rA,
                'labB' => $this->resolveLabIdUntukRuangan($entryB['mk'], $roomObjA, $labMetaByName, $labMetaByCode),
            ];
        }

        // Mode 3: Cari ruangan bebas kompatibel masing-masing secara independen
        $choiceA = $this->pilihRuanganBebasUntukOptimasi(
            $entries,
            $entryA,
            $newHariA,
            $newMulaiA,
            $newSelesaiA,
            $exclude,
            $allRooms,
            $labMetaByName,
            $labMetaByCode
        );
        if ($choiceA === false) {
            return null;
        }

        $choiceB = $this->pilihRuanganBebasUntukOptimasi(
            $entries,
            $entryB,
            $newHariB,
            $newMulaiB,
            $newSelesaiB,
            $exclude,
            $allRooms,
            $labMetaByName,
            $labMetaByCode,
            [
                'ruangan_id' => $choiceA['ruangan_id'],
                'hari' => $newHariA,
                'mulai' => $newMulaiA,
                'selesai' => $newSelesaiA,
            ]
        );
        if ($choiceB === false) {
            return null;
        }

        return [
            'ruanganA' => $choiceA['ruangan_id'],
            'labA' => $choiceA['laboratory_id'],
            'ruanganB' => $choiceB['ruangan_id'],
            'labB' => $choiceB['laboratory_id'],
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Reset & muat state semester lain */
    /* ------------------------------------------------------------------ */

    protected function reset(int $semester, ?string $prodi, array $options = []): void
    {
        $this->log = [];
        $this->peringatan = [];
        $this->kegagalan = [];
        $this->slotPilihan = [];
        $this->pakaiRuangan = [];
        $this->pakaiDosen = [];
        $this->pakaiDosenKetua = [];
        $this->kunciCohort = [];
        $this->tersimpan = [];
        $this->generatedJadwalIds = [];
        $this->allowedClassroomIds = null;
        $this->allowedLabIds = null;
        $this->strictProdiAllocation = false;
        $this->hariTersedia = array_values(array_intersect(self::HARI, $options['hari'] ?? self::HARI));
        $this->slotMulaiTersedia = array_values(array_intersect(self::SLOT_MULAI, $options['jam_mulai'] ?? self::SLOT_MULAI));

        if (empty($this->hariTersedia)) {
            $this->hariTersedia = self::HARI;
        }

        if (empty($this->slotMulaiTersedia)) {
            $this->slotMulaiTersedia = self::SLOT_MULAI;
        }

        $this->sinkronkanRuanganDanLaboratoriumProdi();

        if (! empty($options['strict_prodi_allocation'])) {
            $this->strictProdiAllocation = true;
            $this->allowedClassroomIds = array_values(array_unique(array_map('intval', $options['allowed_classroom_ids'] ?? [])));
            $this->allowedLabIds = array_values(array_unique(array_map('intval', $options['allowed_lab_ids'] ?? [])));
        } else {
            $this->deteksiAlokasiRuanganProdiOtomatis($prodi, isset($options['prodi_id']) ? (int) $options['prodi_id'] : null);
        }

        $this->resolveFakultasRoomOptions($prodi, $options);

        // Bersihkan semua jadwal otomatis (is_manual = false) pada semester & prodi ini,
        // termasuk jadwal otomatis lama dari MK yang kini dikecualikan (Ulang, KP, Skripsi, Kukerta/KKN, PPS)
        $mkQuery = MataKuliahDetail::where('semester', $semester);
        $this->applyProdiFilter($mkQuery, $prodi);
        $idsMk = $mkQuery->pluck('id');

        if ($idsMk->isNotEmpty()) {
            $idsRombelLama = Rombel::whereIn('mata_kuliah_detail_id', $idsMk)->pluck('id');

            // Hapus HANYA jadwal otomatis (pertahankan jadwal manual)
            Jadwal::whereIn('rombel_id', $idsRombelLama)
                ->where('is_manual', false)
                ->delete();

            // Hapus rombel otomatis yang sudah tidak memiliki jadwal (manual) lagi
            Rombel::whereIn('mata_kuliah_detail_id', $idsMk)
                ->where('is_manual', false)
                ->whereDoesntHave('jadwals')
                ->delete();
        }

        $existing = Jadwal::with('rombel.mataKuliah')->where('is_active', 1)->get();

        foreach ($existing as $j) {
            $mulai = $this->menit($j->jam_mulai);
            $selesai = $this->menit($j->jam_selesai);

            $this->pakaiRuangan[] = [
                'hari' => $j->hari,
                'ruangan_id' => $j->ruangan_id,
                'mulai' => $mulai,
                'selesai' => $selesai,
            ];

            if ($j->dosen_id) {
                $this->pakaiDosenKetua[(int) $j->dosen_id][] = [
                    'hari' => $j->hari,
                    'mulai' => $mulai,
                    'selesai' => $selesai,
                ];
            }

            $dosenIds = array_filter([
                $j->dosen_id,
                $j->dosen_anggota_1_id,
                $j->dosen_anggota_2_id,
                $j->dosen_anggota_3_id,
            ]);
            foreach ($dosenIds as $dId) {
                $this->pakaiDosen[$dId][] = [
                    'hari' => $j->hari,
                    'mulai' => $mulai,
                    'selesai' => $selesai,
                ];
            }

            $mk = $j->rombel?->mataKuliah;
            if ($mk && $mk->tipe !== 'Pilihan') {
                foreach ($this->cohortsUntukMk($mk, null, $j->rombel?->kelas ?: $mk->kelas) as $coh) {
                    $this->kunciCohort[$coh][] = [
                        'hari' => $j->hari,
                        'mulai' => $mulai,
                        'selesai' => $selesai,
                    ];
                }
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* Helper */
    /* ------------------------------------------------------------------ */

    /**
     * Sinkronkan data laboratorium (`laboratories`) aktif beserta alokasi Prodi-nya
     * ke tabel tunggal `ruangan` agar engine penjadwalan dapat menggunakan laboratorium spesifik Prodi.
     */
    protected function sinkronkanRuanganDanLaboratoriumProdi(): void
    {
        if (! Schema::hasTable('ruangan')) {
            return;
        }

        if (Schema::hasTable('laboratories')) {
            $labs = Laboratory::with('studyPrograms')->where('status', 'ACTIVE')->get();
            foreach ($labs as $lab) {
                $prodiNames = $lab->studyPrograms->pluck('nama')->filter()->values()->all();
                $prodiStr = ! empty($prodiNames) ? implode(', ', $prodiNames) : null;
                Ruangan::syncFromLaboratory($lab, $prodiStr);
            }
        }
    }

    /**
     * Deteksi otomatis alokasi Ruangan & Laboratorium khusus Prodi bila Prodi tersebut
     * telah memiliki alokasi di `study_program_rooms` atau `study_program_laboratories`.
     */
    protected function deteksiAlokasiRuanganProdiOtomatis(?string $prodiName, ?int $prodiId = null): void
    {
        if (! Schema::hasTable('prodi')) {
            return;
        }

        $norm = strtolower(trim((string) $prodiName));
        if ($prodiId === null && in_array($norm, ['', 'all', 'universitas', 'fakultas', 'fakultas_all', 'mkwu', 'mkwf'], true)) {
            return;
        }

        $prodiModel = null;
        if ($prodiId !== null) {
            $prodiModel = Prodi::find($prodiId);
        } elseif ($norm !== '') {
            $prodiModel = Prodi::whereRaw('LOWER(nama) = ?', [$norm])
                ->orWhereRaw('LOWER(nama) LIKE ?', ["%{$norm}%"])
                ->first();
        }

        if (! $prodiModel) {
            return;
        }

        if (Schema::hasTable('study_program_rooms') && Schema::hasTable('ruangan')) {
            $roomAllocs = StudyProgramRoom::with('room')
                ->where('study_program_id', $prodiModel->id)
                ->get()
                ->filter(fn ($a) => $a->room && $a->room->is_active);

            if ($roomAllocs->isNotEmpty()) {
                $this->allowedClassroomIds = $roomAllocs->pluck('room_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
            }
        }

        if (Schema::hasTable('study_program_laboratories') && Schema::hasTable('laboratories')) {
            $labAllocs = StudyProgramLaboratory::with('laboratory')
                ->where('study_program_id', $prodiModel->id)
                ->get()
                ->filter(fn ($a) => $a->laboratory && $a->laboratory->status === 'ACTIVE');

            if ($labAllocs->isNotEmpty()) {
                $ids = [];
                foreach ($labAllocs as $alloc) {
                    $ids[] = Ruangan::syncFromLaboratory($alloc->laboratory, $prodiModel->nama)->id;
                }
                $this->allowedLabIds = array_values(array_unique($ids));
            }
        }
    }

    /**
     * Hitung jeda efektif antar dua slot pada hari yang sama setelah mengurangi
     * jam istirahat siang (12:30-13:00 = 30 menit) atau Sholat Jumat (11:50-12:50 = 60 menit).
     */
    protected function hitungEffectiveGap(string $hari, int $selesaiSebelumnya, int $mulaiBerikutnya): int
    {
        $rawGap = max(0, $mulaiBerikutnya - $selesaiSebelumnya);
        if ($hari === 'Jumat') {
            if ($selesaiSebelumnya <= 710 && $mulaiBerikutnya >= 770) {
                return max(0, $rawGap - 60);
            }
        } elseif ($selesaiSebelumnya <= 750 && $mulaiBerikutnya >= 780) {
            return max(0, $rawGap - 30);
        }

        return $rawGap;
    }

    protected function hitungDurasiMk(MataKuliahDetail $mk): int
    {
        return $mk->getDurasiMenit();
    }

    protected function tumpang(int $a1, int $a2, int $b1, int $b2): bool
    {
        return $a1 < $b2 && $a2 > $b1;
    }

    protected function menit($waktu): int
    {
        $waktu = (string) $waktu;
        [$j, $m] = array_map('intval', explode(':', $waktu));

        return $j * 60 + $m;
    }

    protected function format(int $menit): string
    {
        return sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60);
    }

    /**
     * Kembalikan seluruh kunci cohort yang terkait dengan MK ini:
     * - Cohort utama (`prodi` + `semester` + `kelas`)
     * - Tambahan cohort untuk setiap Prodi peserta pada `prodi_quotas` (MKWU/MKWF lintas prodi atau khusus prodi)
     *   agar seluruh Prodi peserta berbagi jadwal yang sama dan tidak bentrok pada jam tersebut.
     *
     * @return list<string>
     */
    protected function cohortsUntukMk(MataKuliahDetail $mk, ?string $fallbackProdi = null, ?string $kelasOverride = null): array
    {
        $kelasRaw = $kelasOverride !== null ? trim($kelasOverride) : trim((string) ($mk->kelas ?? ''));
        $kelasNorm = $kelasRaw !== '' ? strtoupper($kelasRaw) : null;
        $singleKelas = ($kelasNorm !== null && ! str_contains($kelasNorm, ',')) ? $kelasNorm : null;

        $cohorts = [
            $this->namaCohort($mk->prodi ?: $fallbackProdi, (int) $mk->semester, $singleKelas),
        ];

        foreach ($mk->getNormalizedProdiQuotas() as $pq) {
            $pNama = trim((string) ($pq['prodi_nama'] ?? ''));
            if ($pNama !== '') {
                $cohorts[] = $this->namaCohort($pNama, (int) $mk->semester, $singleKelas);
            }
        }

        return array_values(array_unique(array_filter($cohorts)));
    }

    protected function namaCohort(?string $prodi, int $semester, ?string $kelas = null): string
    {
        $p = strtolower(trim($prodi ?? ''));
        if (str_contains($p, 'informatika')) {
            $prodiClean = 'Informatika';
        } elseif (str_contains($p, 'elektro')) {
            $prodiClean = 'Elektro';
        } else {
            $prodiClean = $prodi ?: 'umum';
        }

        $base = $prodiClean.'|'.$semester;

        return $kelas ? $base.'|'.$kelas : $base;
    }

    protected function hasil(int $semester, int $jumlah, ?string $catatan = null, array $statistik = []): array
    {
        $slot = $this->slotPilihan[$semester] ?? [];

        return [
            'semester' => $semester,
            'jumlah_jadwal' => $jumlah,
            'log' => $this->log,
            'peringatan' => $this->peringatan,
            'kegagalan' => $this->kegagalan,
            'catatan' => $catatan,
            'slot_pilihan' => $slot,
            'kuota_pilihan' => count($slot),
            'statistik' => $statistik,
        ];
    }
}
