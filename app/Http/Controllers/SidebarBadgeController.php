<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AppSetting;
use App\Models\CatatanEvaluasiJadwal;
use App\Models\Jurusan;
use App\Models\Prodi;
use App\Services\JurusanMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SidebarBadgeController extends Controller
{
    public function __construct(
        protected JurusanMonitoringService $monitoringService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json([
                'prodi_catatan_pending' => 0,
                'jurusan_conflicts' => 0,
                'jurusan_catatan_pending' => 0,
            ]);
        }

        $prodiCatatanPending = 0;
        $jurusanConflicts = 0;
        $jurusanCatatanPending = 0;

        $pendingStatuses = [
            CatatanEvaluasiJadwal::STATUS_MENUNGGU,
            CatatanEvaluasiJadwal::STATUS_DITINJAU,
        ];

        // Prodi pending notes
        if ($user->role === UserRole::PRODI && $user->prodi_id) {
            $prodiCatatanPending = CatatanEvaluasiJadwal::where('prodi_id', $user->prodi_id)
                ->whereIn('status', $pendingStatuses)
                ->count();
        } elseif ($user->role === UserRole::ADMIN && AppSetting::isAdminEmergencyAccessEnabled()) {
            $activeProdiId = (int) ($request->query('prodi_id') ?: session('admin_active_prodi_id') ?: 0);
            if ($activeProdiId <= 0) {
                $activeProdiId = (int) (Prodi::where('status', 'ACTIVE')->orderBy('id')->value('id')
                    ?? Prodi::orderBy('id')->value('id')
                    ?? 0);
            }
            if ($activeProdiId > 0) {
                $prodiCatatanPending = CatatanEvaluasiJadwal::where('prodi_id', $activeProdiId)
                    ->whereIn('status', $pendingStatuses)
                    ->count();
            }
        }

        // Jurusan conflicts & pending notes
        if ($user->role === UserRole::JURUSAN) {
            $jurusan = $this->monitoringService->resolveJurusan($user);
            $jurusanConflicts = count($this->monitoringService->detectCrossProdiConflicts($jurusan));
            $jurusanCatatanPending = CatatanEvaluasiJadwal::where('jurusan_id', $jurusan->id)
                ->whereIn('status', $pendingStatuses)
                ->count();
        } elseif ($user->role === UserRole::ADMIN && AppSetting::isAdminEmergencyAccessEnabled()) {
            $activeJurusanId = (int) ($request->query('jurusan_id') ?: session('admin_active_jurusan_id') ?: 0);
            $jurusan = $activeJurusanId > 0
                ? Jurusan::with(['prodi', 'fakultas'])->find($activeJurusanId)
                : Jurusan::with(['prodi', 'fakultas'])->orderBy('id')->first();

            if ($jurusan) {
                $jurusanConflicts = count($this->monitoringService->detectCrossProdiConflicts($jurusan));
                $jurusanCatatanPending = CatatanEvaluasiJadwal::where('jurusan_id', $jurusan->id)
                    ->whereIn('status', $pendingStatuses)
                    ->count();
            }
        }

        return response()->json([
            'prodi_catatan_pending' => $prodiCatatanPending,
            'jurusan_conflicts' => $jurusanConflicts,
            'jurusan_catatan_pending' => $jurusanCatatanPending,
        ]);
    }
}
