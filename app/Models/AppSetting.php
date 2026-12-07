<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    public const KEY_ADMIN_ROLE_ACCESS = 'admin_emergency_role_access';

    public const KEY_ADMIN_ROLE_FAKULTAS = 'admin_emergency_role_fakultas';

    public const KEY_ADMIN_ROLE_JURUSAN = 'admin_emergency_role_jurusan';

    public const KEY_ADMIN_ROLE_PRODI = 'admin_emergency_role_prodi';

    protected $table = 'app_settings';

    protected $fillable = [
        'key',
        'value',
        'updated_by',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return array<string, string>
     */
    public static function adminRoleAccessKeys(): array
    {
        return [
            'fakultas' => self::KEY_ADMIN_ROLE_FAKULTAS,
            'jurusan' => self::KEY_ADMIN_ROLE_JURUSAN,
            'prodi' => self::KEY_ADMIN_ROLE_PRODI,
        ];
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        if (! Schema::hasTable('app_settings')) {
            return $default;
        }

        $record = self::where('key', $key)->first();
        if (! $record) {
            return $default;
        }

        return in_array(strtolower(trim((string) $record->value)), ['1', 'true', 'on', 'yes'], true);
    }

    public static function setBool(string $key, bool $value, ?int $updatedBy = null): void
    {
        if (! Schema::hasTable('app_settings')) {
            return;
        }

        self::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value ? '1' : '0',
                'updated_by' => $updatedBy,
            ]
        );
    }

    public static function isAdminEmergencyAccessEnabled(): bool
    {
        return self::getBool(self::KEY_ADMIN_ROLE_ACCESS, false);
    }

    public static function setAdminEmergencyAccess(bool $enabled, ?int $updatedBy = null): void
    {
        self::setBool(self::KEY_ADMIN_ROLE_ACCESS, $enabled, $updatedBy);
    }

    /**
     * @return array{fakultas: bool, jurusan: bool, prodi: bool}
     */
    public static function adminRoleAccessMap(): array
    {
        $enabled = self::isAdminEmergencyAccessEnabled();

        return [
            'fakultas' => $enabled,
            'jurusan' => $enabled,
            'prodi' => $enabled,
        ];
    }

    public static function isAdminRoleAccessEnabled(string $roleKey): bool
    {
        $normalized = strtolower(trim($roleKey));
        if (! isset(self::adminRoleAccessKeys()[$normalized])) {
            return false;
        }

        return self::isAdminEmergencyAccessEnabled();
    }

    public static function setAllAdminRoleAccess(bool $enabled, ?int $updatedBy = null): void
    {
        self::setAdminEmergencyAccess($enabled, $updatedBy);
    }
}
