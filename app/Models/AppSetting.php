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

    private static bool $tableConfirmed = false;

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected static function hasSettingsTable(): bool
    {
        if (self::$tableConfirmed) {
            return true;
        }

        if (Schema::hasTable('app_settings')) {
            self::$tableConfirmed = true;

            return true;
        }

        return false;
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
        if (! self::hasSettingsTable()) {
            return $default;
        }

        $attrKey = '_app_setting_bool_'.$key;
        $req = app()->bound('request') ? request() : null;
        $useRequestCache = $req && $req->route() !== null;
        if ($useRequestCache && $req->attributes->has($attrKey)) {
            return (bool) $req->attributes->get($attrKey);
        }

        $record = self::where('key', $key)->first(['value']);
        $val = $record
            ? in_array(strtolower(trim((string) $record->value)), ['1', 'true', 'on', 'yes'], true)
            : $default;

        if ($useRequestCache) {
            $req->attributes->set($attrKey, $val);
        }

        return $val;
    }

    public static function setBool(string $key, bool $value, ?int $updatedBy = null): void
    {
        if (! self::hasSettingsTable()) {
            return;
        }

        self::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value ? '1' : '0',
                'updated_by' => $updatedBy,
            ]
        );

        if (app()->bound('request')) {
            request()->attributes->set('_app_setting_bool_'.$key, $value);
        }
    }

    public static function clearRequestCache(): void
    {
        if (! app()->bound('request')) {
            return;
        }

        $req = request();
        foreach (array_keys($req->attributes->all()) as $attrKey) {
            if (str_starts_with((string) $attrKey, '_app_setting_bool_')) {
                $req->attributes->remove($attrKey);
            }
        }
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
