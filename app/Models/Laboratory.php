<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Laboratory extends Model
{
    use HasFactory;

    protected $table = 'laboratories';

    public const SCOPE_FAKULTAS = 'FAKULTAS';

    public const SCOPE_PRODI = 'PRODI';

    protected $fillable = [
        'faculty_id',
        'code',
        'name',
        'capacity',
        'lab_type',
        'scope',
        'target_prodi_id',
        'status', // ACTIVE, INACTIVE
    ];

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class, 'faculty_id');
    }

    public function targetProdi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'target_prodi_id');
    }

    public function isFakultasScope(): bool
    {
        return strtoupper((string) ($this->scope ?: self::SCOPE_PRODI)) === self::SCOPE_FAKULTAS;
    }

    /**
     * Daftar jenis praktikum yang tersedia untuk dropdown pembuatan/edit Laboratorium.
     * Diambil langsung dari kolom `jenis_praktikum` pada data Mata Kuliah Praktikum.
     *
     * @return list<string>
     */
    public static function getAvailablePracticumTypes(?int $facultyId = null): array
    {
        $fromCourses = MataKuliahDetail::query()
            ->when($facultyId, fn ($q) => $q->where(function ($sub) use ($facultyId) {
                $sub->where('faculty_id', $facultyId)->orWhereNull('faculty_id');
            }))
            ->where('butuh_lab', true)
            ->whereNotNull('jenis_praktikum')
            ->where('jenis_praktikum', '!=', '')
            ->distinct()
            ->orderBy('jenis_praktikum')
            ->pluck('jenis_praktikum')
            ->all();

        $merged = [];
        $seenLower = [];
        foreach ($fromCourses as $raw) {
            $clean = trim((string) $raw);
            if ($clean === '') {
                continue;
            }
            $lower = mb_strtolower($clean);
            if (! isset($seenLower[$lower])) {
                $seenLower[$lower] = true;
                $merged[] = $clean;
            }
        }

        return $merged;
    }

    public function studyPrograms(): BelongsToMany
    {
        return $this->belongsToMany(Prodi::class, 'study_program_laboratories', 'laboratory_id', 'study_program_id')
            ->withTimestamps();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StudyProgramLaboratory::class, 'laboratory_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'ACTIVE');
    }
}
