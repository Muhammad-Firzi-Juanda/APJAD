<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataKuliahDetail extends Model
{
    use HasFactory;

    protected $table = 'mata_kuliah';

    public const MENIT_PER_SKS_TEORI = 50;

    public const MENIT_PER_SKS_PRAKTIKUM = 150;

    public function isPraktikum(): bool
    {
        return (bool) $this->butuh_lab;
    }

    public function getMenitPerSks(): int
    {
        return $this->isPraktikum() ? self::MENIT_PER_SKS_PRAKTIKUM : self::MENIT_PER_SKS_TEORI;
    }

    public function getDurasiMenit(): int
    {
        return max(1, (int) $this->sks) * $this->getMenitPerSks();
    }

    protected $fillable = [
        'faculty_id', 'course_category_id', 'kode_mk', 'nama_mk', 'sks', 'semester', 'kelas', 'tipe', 'kategori', 'prodi', 'prodi_quotas',
        'dosen_ketua_id', 'dosen_anggota_id', 'dosen_anggota_2_id', 'dosen_anggota_3_id', 'jumlah_kelas',
        'kapasitas_per_kelas', 'butuh_lab', 'jenis_praktikum', 'tanpa_ruangan', 'catatan', 'is_active',
        'status_verifikasi', 'status_tawar',
    ];

    protected $casts = [
        'butuh_lab' => 'boolean',
        'tanpa_ruangan' => 'boolean',
        'is_active' => 'boolean',
        'status_tawar' => 'boolean',
        'prodi_quotas' => 'array',
    ];

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class, 'faculty_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'course_category_id');
    }

    public function dosenKetua(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_ketua_id');
    }

    public function dosenAnggota(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_anggota_id');
    }

    public function dosenAnggota2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_anggota_2_id');
    }

    public function dosenAnggota3(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_anggota_3_id');
    }

    /**
     * @return array<int, array{role: string, dosen: Dosen}>
     */
    public function getTimDosenAttribute(): array
    {
        $team = [];
        if ($this->dosenKetua) {
            $team[] = ['role' => 'Ketua', 'dosen' => $this->dosenKetua];
        }
        if ($this->dosenAnggota) {
            $team[] = ['role' => 'Anggota 1', 'dosen' => $this->dosenAnggota];
        }
        if ($this->dosenAnggota2) {
            $team[] = ['role' => 'Anggota 2', 'dosen' => $this->dosenAnggota2];
        }
        if ($this->dosenAnggota3) {
            $team[] = ['role' => 'Anggota 3', 'dosen' => $this->dosenAnggota3];
        }

        return $team;
    }

    public function rombels(): HasMany
    {
        return $this->hasMany(Rombel::class);
    }

    public function scopeSemester($query, $semester)
    {
        return $query->where('semester', $semester);
    }

    public function scopeWajib($query)
    {
        return $query->where('tipe', 'Wajib');
    }

    public function scopePilihan($query)
    {
        return $query->where('tipe', 'Pilihan');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeProdi($query, $prodi)
    {
        return $query->where('prodi', $prodi);
    }

    /**
     * Scope untuk menyaring mata kuliah reguler (mengecualikan MK Ulang).
     */
    public function scopeBukanUlang($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('kelas')
                ->orWhereRaw('UPPER(TRIM(kelas)) != ?', ['ULANG']);
        })
            ->where('kode_mk', 'not like', '%-ULANG%')
            ->where('kode_mk', 'not like', '%ULANG%')
            ->where('nama_mk', 'not like', '%(ULANG)%')
            ->where('nama_mk', 'not like', '%[ULANG]%');
    }

    /**
     * Scope untuk menyaring mata kuliah yang layak di-generate otomatis
     * (mengecualikan Ulang, KP, Skripsi, Kukerta/KKN, dan PPS / Proyek Pengembangan Sistem).
     */
    public function scopeLayakGenerateOtomatis($query)
    {
        return $query->bukanUlang()
            ->where('nama_mk', 'not like', '%Skripsi%')
            ->where('nama_mk', 'not like', '%Kukerta%')
            ->where('nama_mk', 'not like', '%Kuliah Kerja Nyata%')
            ->where('nama_mk', 'not like', '%Kerja Praktek%')
            ->where('nama_mk', 'not like', '%Kerja Praktik%')
            ->where('nama_mk', 'not like', '%Proyek Pengembangan Sistem%')
            ->where('nama_mk', 'not like', '%Projek Pengembangan Sistem%');
    }

    /**
     * Memeriksa apakah mata kuliah ini merupakan kelas mengulang / MK Ulang.
     */
    public function isUlang(): bool
    {
        $kelas = strtoupper(trim((string) ($this->kelas ?? '')));
        $kode = strtoupper(trim((string) ($this->kode_mk ?? '')));
        $nama = strtoupper(trim((string) ($this->nama_mk ?? '')));

        return $kelas === 'ULANG'
            || str_contains($kode, '-ULANG')
            || str_contains($kode, 'ULANG')
            || str_contains($nama, '(ULANG)')
            || str_contains($nama, '[ULANG]')
            || (bool) preg_match('/\b(ULANG|MENGULANG)\b/i', $nama);
    }

    /**
     * Memeriksa apakah mata kuliah ini dikecualikan dari proses generate jadwal otomatis:
     * Ulang, KP, Skripsi, Kukerta/KKN, dan PPS.
     */
    public function isDikecualikanGenerate(): bool
    {
        if ($this->isUlang()) {
            return true;
        }

        $kode = strtoupper(trim((string) ($this->kode_mk ?? '')));
        $cleanKode = strtoupper(trim((string) $this->clean_kode_mk));
        $nama = strtoupper(trim((string) ($this->nama_mk ?? '')));

        // 1. KP (Kerja Praktek / Kerja Praktik)
        if (
            preg_match('/\b(KP|KERJA\s*PRAKTEK|KERJA\s*PRAKTIK|PRAKTEK\s*KERJA|PRAKTIK\s*KERJA)\b/i', $nama)
            || $cleanKode === 'KP'
            || str_ends_with($cleanKode, '-KP')
            || preg_match('/\bKP\b/i', $kode)
        ) {
            return true;
        }

        // 2. Skripsi / Tugas Akhir
        if (
            preg_match('/\b(SKRIPSI|TUGAS\s*AKHIR)\b/i', $nama)
            || str_contains($kode, 'SKRIPSI')
        ) {
            return true;
        }

        // 3. Kukerta / KKN
        if (
            preg_match('/\b(KUKERTA|KKN|KULIAH\s*KERJA\s*NYATA|KULIAH\s*KERJA\s*TERPADU)\b/i', $nama)
            || str_contains($kode, 'KUKERTA')
            || str_contains($kode, 'KKN')
        ) {
            return true;
        }

        // 4. PPS (Proyek Pengembangan Sistem)
        if (
            preg_match('/\b(pps|proyek\s*pengembangan\s*sistem|projek\s*pengembangan\s*sistem)\b/i', $nama)
            || $cleanKode === 'PPS'
            || str_ends_with($cleanKode, '-PPS')
            || preg_match('/\bPPS\b/i', $kode)
        ) {
            return true;
        }

        return false;
    }

    /**
     * Kode mata kuliah murni tanpa imbuhan kelas (-A, -B, dll).
     */
    public function getCleanKodeMkAttribute(): string
    {
        return preg_replace('/-[A-Za-z0-9]+$/', '', $this->kode_mk ?? '');
    }

    /**
     * Label kelas saja (A, B, C, D, ULANG) sesuai data.
     */
    public function getKelasLabelAttribute(): string
    {
        if (! empty($this->kelas)) {
            return strtoupper(trim($this->kelas));
        }

        if (preg_match('/-([A-Za-z0-9]+)$/', $this->kode_mk ?? '', $matches)) {
            return strtoupper($matches[1]);
        }

        return 'A';
    }

    /**
     * Daftar alokasi kuota per Prodi untuk kelas tunggal maupun kelas gabungan lintas Prodi.
     *
     * @return list<array{prodi_id: int|null, prodi_nama: string, kuota: int}>
     */
    public function getNormalizedProdiQuotas(): array
    {
        $raw = $this->prodi_quotas;
        if (! is_array($raw) || empty($raw)) {
            return [];
        }

        $result = [];
        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $nama = trim((string) ($item['prodi_nama'] ?? ''));
            $kuota = (int) ($item['kuota'] ?? 0);
            if ($nama === '' || $kuota <= 0) {
                continue;
            }
            $result[] = [
                'prodi_id' => isset($item['prodi_id']) && $item['prodi_id'] !== '' ? (int) $item['prodi_id'] : null,
                'prodi_nama' => $nama,
                'kuota' => $kuota,
            ];
        }

        return $result;
    }

    public function getProdiQuotaSummaryAttribute(): ?string
    {
        $items = $this->getNormalizedProdiQuotas();
        if (empty($items)) {
            return null;
        }

        return implode(', ', array_map(
            fn (array $item) => "{$item['prodi_nama']} ({$item['kuota']})",
            $items
        ));
    }

    public function getIsGabunganProdiAttribute(): bool
    {
        return count($this->getNormalizedProdiQuotas()) > 1;
    }

    /**
     * @return list<string>
     */
    public function getTargetProdiNames(): array
    {
        return array_values(array_unique(array_column($this->getNormalizedProdiQuotas(), 'prodi_nama')));
    }
}
