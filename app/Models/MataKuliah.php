<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataKuliah extends Model
{
    use HasFactory;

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
        // Alias lama untuk kompatibilitas
        'kode',
        'nama',
        'pemilik',
    ];

    protected $casts = [
        'butuh_lab' => 'boolean',
        'tanpa_ruangan' => 'boolean',
        'is_active' => 'boolean',
        'status_tawar' => 'boolean',
    ];

    public function getKodeAttribute(): ?string
    {
        return $this->attributes['kode_mk'] ?? null;
    }

    public function setKodeAttribute(?string $value): void
    {
        $this->attributes['kode_mk'] = $value !== null ? strtoupper(trim($value)) : '';
    }

    public function getNamaAttribute(): ?string
    {
        return $this->attributes['nama_mk'] ?? null;
    }

    public function setNamaAttribute(?string $value): void
    {
        $this->attributes['nama_mk'] = $value !== null ? trim($value) : '';
    }

    public function getPemilikAttribute(): ?string
    {
        return $this->attributes['prodi'] ?? null;
    }

    public function setPemilikAttribute(?string $value): void
    {
        $this->attributes['prodi'] = $value;
    }

    public function rombels(): HasMany
    {
        return $this->hasMany(Rombel::class, 'mata_kuliah_detail_id');
    }
}
