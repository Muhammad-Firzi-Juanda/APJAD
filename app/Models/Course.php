<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    /**
     * Menggunakan 1 tabel tunggal 'mata_kuliah' (bersama MataKuliah & MataKuliahDetail).
     */
    protected $table = 'mata_kuliah';

    protected $fillable = [
        'faculty_id',
        'course_category_id',
        'kode_mk',
        'nama_mk',
        'sks',
        'semester',
        'kelas',
        'tipe',
        'kategori',
        'prodi',
        'prodi_quotas',
        'dosen_ketua_id',
        'dosen_anggota_id',
        'dosen_anggota_2_id',
        'dosen_anggota_3_id',
        'jumlah_kelas',
        'kapasitas_per_kelas',
        'butuh_lab',
        'jenis_praktikum',
        'tanpa_ruangan',
        'catatan',
        'is_active',
        'status_verifikasi',
        'status_tawar',
        // Alias kompatibilitas untuk form & test Fakultas (MKWU/MKWF)
        'code',
        'name',
        'type',
        'status',
    ];

    protected $casts = [
        'butuh_lab' => 'boolean',
        'tanpa_ruangan' => 'boolean',
        'is_active' => 'boolean',
        'status_tawar' => 'boolean',
        'prodi_quotas' => 'array',
    ];

    public function getCodeAttribute(): ?string
    {
        return $this->attributes['kode_mk'] ?? null;
    }

    public function setCodeAttribute(?string $value): void
    {
        $this->attributes['kode_mk'] = $value !== null ? strtoupper(trim($value)) : '';
    }

    public function getNameAttribute(): ?string
    {
        return $this->attributes['nama_mk'] ?? null;
    }

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['nama_mk'] = $value !== null ? trim($value) : '';
    }

    public function getTypeAttribute(): string
    {
        return ! empty($this->attributes['butuh_lab']) ? 'PRACTICUM' : 'THEORY';
    }

    public function setTypeAttribute(?string $value): void
    {
        $this->attributes['butuh_lab'] = strtoupper(trim((string) ($value ?? 'THEORY'))) === 'PRACTICUM';
    }

    public function getStatusAttribute(): string
    {
        return ! empty($this->attributes['is_active']) ? 'ACTIVE' : 'INACTIVE';
    }

    public function setStatusAttribute(?string $value): void
    {
        $this->attributes['is_active'] = strtoupper(trim((string) ($value ?? 'ACTIVE'))) === 'ACTIVE';
    }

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

    public function rombels(): HasMany
    {
        return $this->hasMany(Rombel::class, 'mata_kuliah_detail_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeMkwu($query)
    {
        return $query->whereHas('category', function ($q) {
            $q->where('code', 'UNV');
        });
    }

    public function scopeMkwf($query)
    {
        return $query->whereHas('category', function ($q) {
            $q->where('code', 'FST');
        });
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
}
