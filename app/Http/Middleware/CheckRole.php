<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\AppSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk halaman ini.');
        }

        if (! $user->isActive()) {
            abort(403, 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator sistem.');
        }

        // Fitur Emergency Akses Role untuk Admin Besar (UserRole::ADMIN):
        // Rute modul role Fakultas / Jurusan / Prodi hanya dapat diakses jika switch-nya ON di Pengaturan.
        if ($user->role === UserRole::ADMIN) {
            $operationalRoles = array_values(array_intersect($roles, [
                UserRole::FAKULTAS,
                UserRole::JURUSAN,
                UserRole::PRODI,
            ]));

            if (! empty($operationalRoles)) {
                $allowed = false;
                foreach ($operationalRoles as $opRole) {
                    if (AppSetting::isAdminRoleAccessEnabled(strtolower($opRole))) {
                        $allowed = true;
                        break;
                    }
                }

                if (! $allowed) {
                    $label = implode(' / ', $operationalRoles);
                    $message = "Akses darurat Role {$label} sedang NONAKTIF (OFF). Aktifkan terlebih dahulu pada menu Pengaturan.";

                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json([
                            'success' => false,
                            'message' => $message,
                        ], 403);
                    }

                    return redirect()->route('admin.settings.index')
                        ->with('flash_error', $message);
                }
            }
        }

        return $next($request);
    }
}
