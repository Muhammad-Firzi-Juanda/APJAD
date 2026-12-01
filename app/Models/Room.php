<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    /**
     * Menggunakan 1 tabel tunggal 'ruangan' (bersama model Ruangan).
     */
    protected $table = 'ruangan';

    protected $fillable = [
        'faculty_id',
        'kode',
        'nama',
        'tipe',
        'prodi',
        'kapasitas',
        'gedung',
        'lantai',
        'is_active',
        // Alias kompatibilitas untuk form & test Fakultas/Prodi
        'code',
        'name',
        'capacity',
        'type',
        'status',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function getCodeAttribute(): ?string
    {
        return $this->attributes['kode'] ?? null;
    }

    public function setCodeAttribute(?string $value): void
    {
        $this->attributes['kode'] = $value !== null ? strtoupper(trim($value)) : null;
    }

    public function getNameAttribute(): ?string
    {
        return $this->attributes['nama'] ?? null;
    }

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['nama'] = $value !== null ? trim($value) : '';
    }

    public function getCapacityAttribute(): int
    {
        return (int) ($this->attributes['kapasitas'] ?? 40);
    }

    public function setCapacityAttribute($value): void
    {
        $this->attributes['kapasitas'] = (int) $value;
    }

    public function getTypeAttribute(): string
    {
        $raw = strtolower(trim((string) ($this->attributes['tipe'] ?? 'Ruang Kelas')));

        return match ($raw) {
            'lab', 'labor', 'laboratory' => 'LABORATORY',
            'aula', 'auditorium' => 'AUDITORIUM',
            default => 'CLASSROOM',
        };
    }

    public function setTypeAttribute(?string $value): void
    {
        $raw = strtolower(trim((string) ($value ?? '')));

        $this->attributes['tipe'] = match ($raw) {
            'lab', 'labor', 'laboratory' => 'Lab',
            'aula', 'auditorium' => 'Aula',
            'lainnya' => 'Lainnya',
            default => 'Ruang Kelas',
        };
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

    public function studyPrograms(): BelongsToMany
    {
        return $this->belongsToMany(Prodi::class, 'study_program_rooms', 'room_id', 'study_program_id')
            ->withTimestamps();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StudyProgramRoom::class, 'room_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
