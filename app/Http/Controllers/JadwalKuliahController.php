<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class JadwalKuliahController extends Controller
{
    /**
     * Redirect route legacy /jadwal-kuliah ke halaman penjadwalan resmi sesuai role.
     */
    public function index(): RedirectResponse
    {
        $user = Auth::user();

        if ($user?->role === UserRole::PRODI) {
            return redirect()->route('prodi.penjadwalan', ['tab' => 'jadwal']);
        }

        if ($user?->role === UserRole::JURUSAN) {
            return redirect()->route('jurusan.jadwal');
        }

        return redirect()->route('fakultas.penjadwalan', ['tab' => 'jadwal']);
    }
}
