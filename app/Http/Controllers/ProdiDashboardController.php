<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\CatatanEvaluasiJadwal;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\MataKuliahDetail;
use App\Models\Prodi;
use App\Models\Rombel;
use App\Models\Ruangan;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProdiDashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        if ($user->role === UserRole::ADMIN) {
            if (request()->filled('prodi_id')) {
                $prodi = Prodi::find((int) request('prodi_id'));
                if ($prodi) {
                    session(['admin_active_prodi_id' => $prodi->id]);
                }
            }
            $prodi = $prodi ?? (session('admin_active_prodi_id') ? Prodi::find((int) session('admin_active_prodi_id')) : null)
                ?? Prodi::where('status', 'ACTIVE')->orderBy('id')->first()
                ?? Prodi::orderBy('id')->first();
        } else {
            $prodi = $user->prodi;
        }
        $prodiName = $prodi?->nama ?? 'Teknik Informatika';
        $shortProdiName = trim(preg_replace('/^(S1|D3|D4|S2)\s+/i', '', $prodiName));
        $prodiNames = [$prodiName, $shortProdiName, 'S1 '.$shortProdiName];
        if (str_contains(strtolower($prodiName), 'informatik')) {
            $prodiNames = array_merge($prodiNames, ['Teknik Informatika', 'S1 Teknik Informatika', 'Teknik Informatik']);
        }
        if (str_contains(strtolower($prodiName), 'elektro')) {
            $prodiNames = array_merge($prodiNames, ['Teknik Elektro', 'S1 Teknik Elektro']);
        }
        $prodiNames = array_values(array_unique(array_filter($prodiNames)));

        $catatanList = $prodi ? CatatanEvaluasiJadwal::with(['pengirim', 'penanggap', 'jadwal.rombel.mataKuliah'])
            ->where('prodi_id', $prodi->id)
            ->latest()
            ->get() : collect();

        $catatanPendingCount = $catatanList->whereIn('status', [
            CatatanEvaluasiJadwal::STATUS_MENUNGGU,
            CatatanEvaluasiJadwal::STATUS_DITINJAU,
        ])->count();

        // Kumpulkan dosen aktif milik Prodi (baik dari kolom `dosens.prodi` maupun yang mengampu MK/Jadwal Prodi)
        $directDosenIds = Dosen::whereIn('prodi', $prodiNames)->where('is_active', true)->pluck('id')->all();
        $mkDosenIds = MataKuliahDetail::whereIn('prodi', $prodiNames)
            ->where('is_active', true)
            ->get(['dosen_ketua_id', 'dosen_anggota_id', 'dosen_anggota_2_id', 'dosen_anggota_3_id'])
            ->flatMap(fn ($mk) => [$mk->dosen_ketua_id, $mk->dosen_anggota_id, $mk->dosen_anggota_2_id, $mk->dosen_anggota_3_id])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();
        $jadwalDosenIds = Jadwal::whereHas('rombel.mataKuliah', fn ($q) => $q->whereIn('prodi', $prodiNames))
            ->where('is_active', true)
            ->get(['dosen_id', 'dosen_anggota_1_id', 'dosen_anggota_2_id', 'dosen_anggota_3_id'])
            ->flatMap(fn ($j) => [$j->dosen_id, $j->dosen_anggota_1_id, $j->dosen_anggota_2_id, $j->dosen_anggota_3_id])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();
        $prodiDosenIds = array_values(array_unique(array_merge($directDosenIds, $mkDosenIds, $jadwalDosenIds)));

        $dosens = empty($prodiDosenIds)
            ? collect()
            : Dosen::whereIn('id', $prodiDosenIds)->where('is_active', true)->orderBy('nama')->get();

        $stats = [
            'total_dosen' => $dosens->count(),
            'total_mata_kuliah' => MataKuliahDetail::whereIn('prodi', $prodiNames)->where('is_active', true)->count(),
            'total_rombel' => Rombel::whereHas('mataKuliah', function ($q) use ($prodiNames) {
                $q->whereIn('prodi', $prodiNames);
            })->count(),
            'total_jadwal' => Jadwal::whereHas('rombel.mataKuliah', function ($q) use ($prodiNames) {
                $q->whereIn('prodi', $prodiNames);
            })->where('is_active', true)->count(),
            'total_catatan' => $catatanList->count(),
            'total_catatan_pending' => $catatanPendingCount,
        ];

        $rombels = Rombel::with(['mataKuliah', 'dosenPengampu'])
            ->whereHas('mataKuliah', function ($q) use ($prodiNames) {
                $q->whereIn('prodi', $prodiNames);
            })
            ->orderBy('kode_rombel')
            ->get();

        $mataKuliahs = MataKuliahDetail::with(['dosenKetua', 'dosenAnggota'])
            ->whereIn('prodi', $prodiNames)
            ->where('is_active', true)
            ->orderBy('semester')
            ->orderBy('kode_mk')
            ->get()
            ->groupBy('semester');

        $jadwals = Jadwal::with(['rombel.mataKuliah', 'dosen', 'ruangan'])
            ->whereHas('rombel.mataKuliah', function ($q) use ($prodiNames) {
                $q->whereIn('prodi', $prodiNames)
                    ->orWhereIn('kategori', ['MK Universitas', 'MK Fakultas']);
            })
            ->where('is_active', true)
            ->orderBy('hari')
            ->orderBy('dosen_id')
            ->orderBy('jam_mulai')
            ->get();

        // Data untuk modal tambah jadwal (sertakan dosen prodi + katalog master global `prodi = null`)
        $ruangans = Ruangan::where('is_active', true)->orderBy('kode')->get();
        $dosenProdi = Dosen::where('is_active', true)
            ->where(function ($q) use ($prodiNames, $prodiDosenIds) {
                $q->whereIn('prodi', $prodiNames)
                    ->orWhereNull('prodi')
                    ->orWhere('prodi', '');
                if (! empty($prodiDosenIds)) {
                    $q->orWhereIn('id', $prodiDosenIds);
                }
            })
            ->orderBy('nama')
            ->get();
        $rombelProdi = Rombel::with('mataKuliah')
            ->whereHas('mataKuliah', function ($q) use ($prodiNames) {
                $q->whereIn('prodi', $prodiNames);
            })
            ->orderBy('kode_rombel')
            ->get();

        $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $perHari = $jadwals->groupBy('hari');
        $semesterList = MataKuliahDetail::whereIn('prodi', $prodiNames)
            ->where('is_active', true)
            ->distinct()
            ->pluck('semester')
            ->sort()
            ->values();

        $occupiedScheduleSlots = Jadwal::where('is_active', true)
            ->get(['id', 'hari', 'ruangan_id', 'jam_mulai', 'jam_selesai'])
            ->map(fn (Jadwal $j) => [
                'id' => (int) $j->id,
                'hari' => (string) $j->hari,
                'ruangan_id' => $j->ruangan_id ? (int) $j->ruangan_id : null,
                'jam_mulai' => substr((string) $j->jam_mulai, 0, 5),
                'jam_selesai' => substr((string) $j->jam_selesai, 0, 5),
            ])
            ->values()
            ->all();

        return view('prodi.dashboard', compact(
            'stats', 'dosens', 'rombels', 'mataKuliahs',
            'jadwals', 'perHari', 'hariList', 'semesterList',
            'prodi', 'prodiName', 'ruangans', 'dosenProdi', 'rombelProdi',
            'catatanList', 'catatanPendingCount', 'occupiedScheduleSlots'
        ));
    }
}
