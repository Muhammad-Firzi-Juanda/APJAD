<?php

namespace App\Http\Controllers;

use App\Models\CatatanEvaluasiJadwal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProdiManagementController extends Controller
{
    /**
     * Tindak lanjut / Tanggapan Admin Prodi terhadap Catatan Evaluasi dari Admin Jurusan.
     */
    public function tanggapiCatatan(Request $request, CatatanEvaluasiJadwal $catatan): RedirectResponse
    {
        $user = Auth::user();

        // Validasi kepemilikan prodi
        if ($user->role === 'Prodi') {
            if (! $user->prodi_id || $user->prodi_id !== $catatan->prodi_id) {
                abort(403, 'Akses ditolak: Anda hanya dapat menanggapi catatan evaluasi milik Program Studi Anda.');
            }
        }

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                CatatanEvaluasiJadwal::STATUS_DITINJAU,
                CatatanEvaluasiJadwal::STATUS_DITANGGAPI,
                CatatanEvaluasiJadwal::STATUS_SELESAI,
            ])],
            'tanggapan_prodi' => ['required', 'string', 'max:3000'],
        ]);

        $catatan->update([
            'status' => $validated['status'],
            'tanggapan_prodi' => $validated['tanggapan_prodi'],
            'user_id_penanggap' => $user->id,
            'ditanggapi_pada' => now(),
        ]);

        return redirect()->to(route('prodi.dashboard').'#section-catatan')
            ->with('flash_success', 'Tanggapan catatan evaluasi berhasil dikirim ke Admin Jurusan.');
    }
}
