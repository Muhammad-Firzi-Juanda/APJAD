<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedSchedule extends Model
{
    use HasFactory;

    public const SCOPE_FAKULTAS = 'fakultas';

    public const SCOPE_PRODI = 'prodi';

    protected $table = 'saved_schedules';

    protected $fillable = [
        'scope_type',
        'faculty_id',
        'prodi_id',
        'user_id',
        'saved_by_name',
        'saved_by_role',
        'title',
        'tahun_ajaran',
        'semester_mode',
        'periode_label',
        'scope_label',
        'notes',
        'total_jadwal',
        'total_manual',
        'total_otomatis',
        'total_sks',
        'schedule_snapshot',
    ];

    protected $casts = [
        'schedule_snapshot' => 'array',
        'total_jadwal' => 'integer',
        'total_manual' => 'integer',
        'total_otomatis' => 'integer',
        'total_sks' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class, 'faculty_id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getSnapshotItemsAttribute(): array
    {
        $items = $this->schedule_snapshot;

        return is_array($items) ? array_values($items) : [];
    }
}
