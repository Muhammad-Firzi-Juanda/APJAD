<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\Fakultas;
use App\Models\Jadwal;
use App\Models\Ruangan;
use Illuminate\Support\Facades\Auth;

class FakultasDashboardController extends Controller
{
    /**
     * Resolve the logged-in user's faculty_id strictly.
     */
    private function getFacultyId(): int
    {
        $user = Auth::user();
        if ($user && $user->role === UserRole::ADMIN) {
            $requestedFacultyId = request()->input('faculty_id') ?? request()->input('fakultas_id');
            if ($requestedFacultyId) {
                return (int) $requestedFacultyId;
            }

            return (int) (Fakultas::active()->orderBy('id')->value('id')
                ?? Fakultas::orderBy('id')->value('id')
                ?? 1);
        }

        if (! $user || ! $user->fakultas_id || $user->jurusan_id !== null || $user->prodi_id !== null) {
            abort(403, 'Akses ditolak: Akun Fakultas wajib memiliki scope Fakultas yang valid.');
        }

        return (int) $user->fakultas_id;
    }

    public function index()
    {
        $facultyId = $this->getFacultyId();
        $faculty = Fakultas::findOrFail($facultyId);

        $jadwalsFlat = Jadwal::with(['rombel.mataKuliah', 'dosen', 'ruangan'])
            ->where('is_active', true)
            ->whereHas('rombel.mataKuliah', function ($q) {
                $q->whereIn('kategori', ['MK Universitas', 'MK Fakultas'])
                    ->orWhere('kode_mk', 'like', 'UNV%')
                    ->orWhere('kode_mk', 'like', 'FST%')
                    ->orWhere('prodi', 'like', '%Universitas%')
                    ->orWhere('prodi', 'like', '%Fakultas%');
            })
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 ELSE 6 END")
            ->orderBy('jam_mulai')
            ->get();

        $totalAuditoriums = Ruangan::whereIn('tipe', ['Auditorium', 'Aula'])
            ->where(function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId)
                    ->orWhereNull('faculty_id');
            })
            ->count();

        // KPI / Ringkasan Fakultas (hanya query yang benar-benar digunakan di Dashboard Fakultas)
        $stats = [
            'total_mkwu' => Course::where('faculty_id', $facultyId)->mkwu()->count(),
            'total_mkwf' => Course::where('faculty_id', $facultyId)->mkwf()->count(),
            'total_auditoriums' => $totalAuditoriums,
            'total_jadwal_fakultas' => $jadwalsFlat->count(),
        ];

        $jadwals = $jadwalsFlat->groupBy('hari');

        return view('fakultas.dashboard', compact(
            'faculty',
            'stats',
            'jadwals'
        ));
    }
}
