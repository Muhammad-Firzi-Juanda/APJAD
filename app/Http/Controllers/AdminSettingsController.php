<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSettingsController extends Controller
{
    public function index(): View
    {
        $isEnabled = AppSetting::isAdminEmergencyAccessEnabled();
        $settingMeta = AppSetting::with('updater')
            ->where('key', AppSetting::KEY_ADMIN_ROLE_ACCESS)
            ->first();

        return view('admin.pengaturan', [
            'isEnabled' => $isEnabled,
            'settingMeta' => $settingMeta,
            'activeMenu' => 'admin-settings',
        ]);
    }

    public function updateRoleAccess(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'enabled' => 'required|boolean',
        ]);

        $enabled = $request->boolean('enabled');
        AppSetting::setAdminEmergencyAccess($enabled, $request->user()?->id);

        $message = $enabled
            ? 'Akses Role Darurat (Fakultas, Jurusan, Prodi) berhasil DIAKTIFKAN (ON). Menu Akses Role kini tampil di sidebar.'
            : 'Akses Role Darurat (Fakultas, Jurusan, Prodi) berhasil DINONAKTIFKAN (OFF).';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'enabled' => $enabled,
                'message' => $message,
            ]);
        }

        return redirect()->route('admin.settings.index')->with('flash_success', $message);
    }
}
