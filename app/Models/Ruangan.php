<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Ruangan extends Model
{
    use HasFactory;

    protected $table = 'ruangan';

<<<<<<< HEAD
    protected $fillable = ['kode', 'nama', 'tipe', 'kapasitas', 'gedung', 'lantai', 'is_active', 'prodi_id'];
=======
    protected $fillable = ['faculty_id', 'kode', 'nama', 'tipe', 'prodi', 'kapasitas', 'gedung', 'lantai', 'is_active'];
>>>>>>> f6f968c (Update project)

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Sinkronkan record dari tabel `laboratories` (Laboratorium) ke tabel `ruangan`.
     */
    public static function syncFromLaboratory(Laboratory $lab, ?string $prodiName = null): self
    {
<<<<<<< HEAD
        static::saved(function (Ruangan $ruangan) {
            // Auto-sync ke tabel kanonikal 'ruangan' jika ada
            if (Schema::hasTable('ruangan')) {
                $payload = [
                    'nama' => $ruangan->nama,
                    'tipe' => $ruangan->tipe ?: 'Ruang Kelas',
                    'kapasitas' => $ruangan->kapasitas,
                    'gedung' => $ruangan->gedung,
                    'lantai' => (string) ($ruangan->lantai ?? '1'),
                    'is_active' => (bool) $ruangan->is_active,
                    'updated_at' => now(),
                ];

                if (Schema::hasColumn('ruangan', 'prodi_id')) {
                    $payload['prodi_id'] = $ruangan->prodi_id;
                }

                DB::table('ruangan')->updateOrInsert(
                    ['kode' => $ruangan->kode],
                    $payload
                );
            }

            // Jika tipe Lab, sinkronisasikan juga ke tabel laboratories jika ada dan fakultas tersedia
            if ($ruangan->tipe === 'Lab' && Schema::hasTable('laboratories')) {
                $defaultFacultyId = DB::table('fakultas')->where('kode', 'FTTK')->value('id')
                    ?? DB::table('fakultas')->value('id');

                if ($defaultFacultyId) {
                    DB::table('laboratories')->updateOrInsert(
                        ['name' => $ruangan->nama],
                        [
                            'faculty_id' => $defaultFacultyId,
                            'code' => $ruangan->kode,
                            'capacity' => $ruangan->kapasitas,
                            'lab_type' => 'Praktikum',
                            'status' => $ruangan->is_active ? 'ACTIVE' : 'INACTIVE',
                            'updated_at' => now(),
                        ]
                    );

                    $labId = DB::table('laboratories')->where('name', $ruangan->nama)->value('id');
                    if ($labId && $ruangan->prodi_id && Schema::hasTable('study_program_laboratories')) {
                        DB::table('study_program_laboratories')->updateOrInsert(
                            ['laboratory_id' => $labId, 'study_program_id' => $ruangan->prodi_id],
                            ['updated_at' => now()]
                        );
                    }
                }
            }
        });
=======
        $legacyKode = 'LAB-'.strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $lab->name));
        $kode = ! empty($lab->code)
            ? strtoupper(trim((string) $lab->code))
            : $legacyKode;
>>>>>>> f6f968c (Update project)

        $existing = self::where('nama', $lab->name)
            ->orWhere('kode', $kode)
            ->orWhere('kode', $legacyKode)
            ->first();

        $payload = [
            'faculty_id' => $lab->faculty_id ?? $existing?->faculty_id,
            'kode' => $existing?->kode ?: $kode,
            'nama' => $lab->name,
            'tipe' => 'Lab',
            'prodi' => $prodiName,
            'kapasitas' => $lab->capacity ?: 35,
            'gedung' => $existing?->gedung ?? 'Teknik',
            'lantai' => $existing?->lantai ?? '1',
            'is_active' => $lab->status === 'ACTIVE',
        ];

        if ($existing) {
            $existing->update($payload);

            return $existing->fresh();
        }

        return self::create($payload);
    }

    /**
     * Hapus record `ruangan` bertipe Lab yang tersinkron dari tabel `laboratories` saat lab dihapus.
     */
    public static function deleteSyncedFromLaboratory(Laboratory $lab): int
    {
        $legacyKode = 'LAB-'.strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $lab->name));
        $kode = ! empty($lab->code)
            ? strtoupper(trim((string) $lab->code))
            : $legacyKode;

        return self::where('tipe', 'Lab')
            ->when($lab->faculty_id, fn ($q) => $q->where(function ($sub) use ($lab) {
                $sub->where('faculty_id', $lab->faculty_id)->orWhereNull('faculty_id');
            }))
            ->where(function ($q) use ($lab, $kode, $legacyKode) {
                $q->where('nama', $lab->name)
                    ->orWhere('kode', $kode)
                    ->orWhere('kode', $legacyKode);
            })
            ->delete();
    }

    /**
     * Normalisasi kunci prodi standar (contoh: 'informatika', 'elektro', dll.)
     */
    public static function normalizeProdiKey(?string $text): ?string
    {
        if (! $text) {
            return null;
        }

        $lower = strtolower(trim($text));
        if ($lower === '' || in_array($lower, ['umum', 'semua', 'all', 'fakultas', 'universitas'], true)) {
            return null;
        }

        if (str_contains($lower, 'informatika') || preg_match('/\b(ti|if|inf|tif|simulasi)\b/i', $lower)) {
            return 'informatika';
        }
        if (str_contains($lower, 'elektro') || preg_match('/\b(te|eel|energi)\b/i', $lower)) {
            return 'elektro';
        }
        if (str_contains($lower, 'perkapalan') || preg_match('/\btp\b/i', $lower)) {
            return 'perkapalan';
        }
        if (str_contains($lower, 'industri') || preg_match('/\btind\b/i', $lower)) {
            return 'industri';
        }
        if (str_contains($lower, 'kimia') || preg_match('/\bkim\b/i', $lower)) {
            return 'kimia';
        }
        if (str_contains($lower, 'sipil') || preg_match('/\bts\b/i', $lower)) {
            return 'sipil';
        }
        if (str_contains($lower, 'perencanaan') || preg_match('/\bpwk\b/i', $lower)) {
            return 'pwk';
        }
        if (str_contains($lower, 'arsitektur') || preg_match('/\bars\b/i', $lower)) {
            return 'arsitektur';
        }

        return null;
    }

    /**
     * Mendapatkan daftar kunci prodi yang berhak menggunakan laboratorium ini.
     * Kosong ([]) berarti laboratorium umum / bisa dipakai semua prodi.
     *
     * @return list<string>
     */
    public function getAllocatedProdiKeys(): array
    {
        $keys = [];

        if (! empty($this->prodi)) {
            $k = self::normalizeProdiKey($this->prodi);
            if ($k) {
                $keys[] = $k;
            }
        }

        // Cek relasi alokasi di tabel laboratories -> study_program_laboratories jika ada
        if ($this->tipe === 'Lab' && Schema::hasTable('laboratories') && Schema::hasTable('study_program_laboratories')) {
            $lab = Laboratory::with('studyPrograms')
                ->where(function ($q) {
                    $q->where('name', $this->nama);
                    if (! empty($this->kode)) {
                        $q->orWhere('code', $this->kode);
                    }
                })
                ->first();

            if ($lab && $lab->studyPrograms->isNotEmpty()) {
                foreach ($lab->studyPrograms as $sp) {
                    $k = self::normalizeProdiKey($sp->nama) ?? self::normalizeProdiKey($sp->kode);
                    if ($k) {
                        $keys[] = $k;
                    }
                }
            }
        }

        // Cek juga dari nama/kode laboratorium jika mengandung identitas spesifik Prodi
        if (empty($keys) && $this->tipe === 'Lab') {
            $fromName = self::normalizeProdiKey($this->nama);
            if ($fromName) {
                $keys[] = $fromName;
            } else {
                $fromCode = self::normalizeProdiKey($this->kode);
                if ($fromCode && ! preg_match('/^lab-?0?[1-9]$/i', (string) $this->kode)) {
                    $keys[] = $fromCode;
                }
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * Label peruntukan Prodi untuk tampilan UI.
     */
    public function getPeruntukanProdiLabelAttribute(): string
    {
        if (! empty($this->prodi)) {
            return $this->prodi;
        }

        $keys = $this->getAllocatedProdiKeys();
        if (empty($keys)) {
            return 'Umum / Fakultas';
        }

        $labels = array_map(fn ($k) => match ($k) {
            'informatika' => 'Teknik Informatika',
            'elektro' => 'Teknik Elektro',
            'perkapalan' => 'Teknik Perkapalan',
            'industri' => 'Teknik Industri',
            'kimia' => 'Kimia',
            'sipil' => 'Teknik Sipil',
            'pwk' => 'Perencanaan Wilayah dan Kota',
            'arsitektur' => 'Arsitektur',
            default => ucwords($k),
        }, $keys);

        return implode(', ', $labels);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    public function rombels(): HasMany
    {
        return $this->hasMany(Rombel::class);
    }

    public function scopeLab($query)
    {
        return $query->where('tipe', 'Lab');
    }

    public function scopeRuangKelas($query)
    {
        return $query->where('tipe', 'Ruang Kelas');
    }

    public const DEFAULT_KODES = [
        'R01-FTTK', 'R02-FTTK', 'R03-FTTK', 'R04-FTTK',
        'R05-FTTK', 'R06-FTTK', 'R07-FTTK', 'R08-FTTK',
        'R09-FTTK', 'R10-FTTK', 'R11-FTTK', 'R12-FTTK',
        'LAB-01-FTTK', 'LAB-02-FTTK', 'LAB-BERSAMA',
        'LAB-TIF-01', 'LAB-TIF-02', 'LAB-TE-01', 'LAB-TE-02',
        'LAB-TP-01', 'LAB-TIND-01', 'LAB-KIM-01', 'LAB-TS-01',
        'LAB-PWK-01', 'LAB-ARS-01',
        'AUDIT-01-FTTK', 'AUDIT', 'AUDITORIUM',
    ];

    /**
     * Mengecek apakah ruangan ini merupakan ruangan bawaan/resmi kampus (12 kelas + lab prodi + auditorium).
     */
    public function isDefault(): bool
    {
        return in_array($this->kode, self::DEFAULT_KODES, true)
            || in_array($this->kode, ['R1', 'R2', 'R3', 'R4', 'R5', 'R6', 'R7', 'R8', 'R9', 'R10', 'R11', 'R12', 'LAB1', 'LAB2', 'AUDIT', 'AUDITORIUM', 'AUDIT-01-FTTK'], true)
<<<<<<< HEAD
            || (bool) preg_match('/^(R(0?[1-9]|1[0-2])|LAB-?0?[1-2]|LAB-(TIF|TE|TP|TIND|KIM|TS|PWK|ARS|BERSAMA)(-?0?[1-2])?|AUDIT(-?0?1)?)(-FTTK)?$/i', (string) $this->kode);
=======
            || (bool) preg_match('/^(R-?(0?[1-9]|1[0-2])|LAB-?0?[1-2]|AUDIT(-?0?1)?)(-FTTK)?$/i', (string) $this->kode);
>>>>>>> f6f968c (Update project)
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Memeriksa apakah ruangan (khususnya Laboratorium) sesuai dengan program studi tertentu.
     */
    public function matchesProdi(?string $prodiIdentifier, ?int $prodiId = null): bool
    {
        // Jika bukan Lab, ruangan kelas/auditorium bersifat umum
        if ($this->tipe !== 'Lab') {
            return true;
        }

        // Jika ruangan ini lab bersama / umum (prodi_id null dan kode/nama berisi BERSAMA atau UMUM)
        $kodeUpper = strtoupper((string) $this->kode);
        $namaUpper = strtoupper((string) $this->nama);
        if ($this->prodi_id === null && (str_contains($kodeUpper, 'BERSAMA') || str_contains($namaUpper, 'BERSAMA') || str_contains($namaUpper, 'UMUM'))) {
            return true;
        }

        // Mode umum/fallback ('semua', 'all', 'fakultas', 'universitas') hanya boleh memakai lab bersama (prodi_id === null)
        $p = strtolower(trim((string) $prodiIdentifier));
        if ($prodiId === null && (empty($p) || in_array($p, ['semua', 'all', 'fakultas', 'universitas'], true))) {
            return $this->prodi_id === null;
        }

        // Jika lab sudah terikat ke prodi_id tertentu, validasi ketat berdasarkan prodi_id / relasi Prodi
        if ($this->prodi_id !== null) {
            if ($prodiId !== null) {
                return (int) $this->prodi_id === (int) $prodiId;
            }

            if ($this->prodi) {
                return $this->prodiModelMatchesIdentifier($this->prodi, $p);
            }

            return false;
        }

        // Fallback untuk lab tanpa prodi_id: cocokkan kode/nama lab memakai batas token agar 'ti' tidak cocok ke 'LAB-TIND-01'
        $mapping = [
            'informatika' => ['tif', 'ti', 'inf', 'informatika', 'komputer'],
            'elektro' => ['te', 'eel', 'elektro', 'tenaga', 'kendali'],
            'perkapalan' => ['tp', 'perkapalan', 'hidrodinamika', 'maritim'],
            'industri' => ['tind', 'industri', 'ergonomi'],
            'kimia' => ['kim', 'kimia'],
            'sipil' => ['ts', 'sipil', 'struktur'],
            'wilayah' => ['pwk', 'perencanaan', 'spasial', 'sig'],
            'arsitektur' => ['ars', 'arsitektur', 'gambar', 'maket'],
        ];

        $haystack = strtolower(trim("{$this->kode} {$this->nama}"));
        foreach ($mapping as $key => $keywords) {
            if (str_contains($p, $key) || $p === $keywords[0] || (isset($keywords[1]) && $p === $keywords[1])) {
                foreach ($keywords as $kw) {
                    if (preg_match('/(?:^|[^a-z0-9])'.preg_quote($kw, '/').'(?:[^a-z0-9]|$)/i', $haystack)) {
                        return true;
                    }
                }

                return false;
            }
        }

        return true;
    }

    /**
     * Mencocokkan model Prodi pemilik ruangan dengan identifier prodi pada mata kuliah.
     */
    protected function prodiModelMatchesIdentifier(Prodi $prodi, string $identifierLower): bool
    {
        $prodiKode = strtolower(trim((string) $prodi->kode));
        $prodiNama = strtolower(trim((string) $prodi->nama));
        $prodiClean = strtolower(trim((string) preg_replace('/^(S1|D3|D4|S2)\s+/i', '', (string) $prodi->nama)));

        if ($identifierLower === $prodiKode || $identifierLower === $prodiNama || $identifierLower === $prodiClean) {
            return true;
        }

        if ($prodiClean !== '' && (str_contains($identifierLower, $prodiClean) || str_contains($prodiClean, $identifierLower))) {
            return true;
        }

        if ($prodiKode !== '' && preg_match('/(?:^|[^a-z0-9])'.preg_quote($prodiKode, '/').'(?:[^a-z0-9]|$)/i', $identifierLower)) {
            return true;
        }

        return false;
    }
}
