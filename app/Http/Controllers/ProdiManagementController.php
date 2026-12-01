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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProdiManagementController extends Controller
{
    /**
     * Resolve Prodi aktif untuk role Prodi maupun Admin global (dengan scope switcher session).
     */
    protected function resolveProdi(): ?Prodi
    {
        $user = Auth::user();
        if ($user && $user->role === UserRole::ADMIN) {
            if (request()->filled('prodi_id')) {
                $requested = Prodi::find((int) request('prodi_id'));
                if ($requested) {
                    session(['admin_active_prodi_id' => $requested->id]);

                    return $requested;
                }
            }

            if (session('admin_active_prodi_id')) {
                $fromSession = Prodi::find((int) session('admin_active_prodi_id'));
                if ($fromSession) {
                    return $fromSession;
                }
            }

            return Prodi::where('status', 'ACTIVE')->orderBy('id')->first()
                ?? Prodi::orderBy('id')->first();
        }

        return $user?->prodi;
    }

    /**
     * Get list of normalized prodi names and aliases.
     *
     * @return list<string>
     */
    protected function getProdiNames(?string $prodiName): array
    {
        $prodiName = $prodiName ?? 'Teknik Informatika';
        $cleanName = trim(preg_replace('/^(S1|D3|D4|S2)\s+/i', '', $prodiName));
        $names = [$prodiName, $cleanName, 'S1 '.$cleanName];
        if (str_contains(strtolower($prodiName), 'informatik')) {
            $names = array_merge($names, ['Teknik Informatika', 'S1 Teknik Informatika', 'Teknik Informatik']);
        }
        if (str_contains(strtolower($prodiName), 'elektro')) {
            $names = array_merge($names, ['Teknik Elektro', 'S1 Teknik Elektro']);
        }

        return array_values(array_unique(array_filter($names)));
    }

    public function dosen(): View
    {
        $prodi = $this->resolveProdi();
        $prodiName = $prodi?->nama ?? 'Teknik Informatika';
        $prodiNames = $this->getProdiNames($prodiName);

        $dosens = Dosen::where('is_active', true)
            ->where(function ($q) use ($prodiNames) {
                $q->whereIn('prodi', $prodiNames)
                    ->orWhereNull('prodi')
                    ->orWhere('prodi', '');
            })
            ->orderBy('nama')
            ->get();

        return view('prodi.dosen', compact('dosens', 'prodiName'));
    }

    public function mataKuliah(): View
    {
        $prodi = $this->resolveProdi();
        $prodiName = $prodi?->nama ?? 'Teknik Informatika';
        $prodiNames = $this->getProdiNames($prodiName);

        $mataKuliahs = MataKuliahDetail::with(['dosenKetua', 'dosenAnggota'])
            ->whereIn('prodi', $prodiNames)
            ->where('is_active', true)
            ->orderBy('semester')
            ->orderBy('kode_mk')
            ->get()
            ->groupBy('semester');

        $semesterList = MataKuliahDetail::whereIn('prodi', $prodiNames)
            ->where('is_active', true)
            ->distinct()
            ->pluck('semester')
            ->sort()
            ->values();

        return view('prodi.mata-kuliah', compact('mataKuliahs', 'semesterList', 'prodiName'));
    }

    public function rombel(): View
    {
        $prodi = $this->resolveProdi();
        $prodiName = $prodi?->nama ?? 'Teknik Informatika';
        $prodiNames = $this->getProdiNames($prodiName);

        $rombels = Rombel::with(['mataKuliah', 'dosenPengampu'])
            ->whereHas('mataKuliah', function ($q) use ($prodiNames) {
                $q->whereIn('prodi', $prodiNames);
            })
            ->orderBy('kode_rombel')
            ->get();

        return view('prodi.rombel', compact('rombels', 'prodiName'));
    }

    public function jadwal(): View
    {
        $prodi = $this->resolveProdi();
        $prodiName = $prodi?->nama ?? 'Teknik Informatika';
        $prodiNames = $this->getProdiNames($prodiName);

        $jadwals = Jadwal::with(['rombel.mataKuliah', 'dosen', 'ruangan'])
            ->whereHas('rombel.mataKuliah', function ($q) use ($prodiNames) {
                $q->whereIn('prodi', $prodiNames)
                    ->orWhereIn('kategori', ['MK Universitas', 'MK Fakultas']);
            })
            ->where('is_active', true)
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $perHari = $jadwals->groupBy('hari');
        $semesterList = MataKuliahDetail::whereIn('prodi', $prodiNames)
            ->where('is_active', true)
            ->distinct()
            ->pluck('semester')
            ->sort()
            ->values();

        return view('prodi.jadwal', compact('jadwals', 'perHari', 'hariList', 'semesterList', 'prodiName'));
    }

    public function storeJadwal(Request $request): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $prodiName = $prodi?->nama ?? 'Teknik Informatika';
        $prodiNames = $this->getProdiNames($prodiName);

        $validated = $request->validate([
            'rombel_id' => 'required|exists:rombels,id',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'ruangan_id' => 'required|exists:ruangan,id',
            'dosen_id' => 'required|exists:dosens,id',
        ], [
            'rombel_id.required' => 'Pilih rombel terlebih dahulu!',
            'rombel_id.exists' => 'Rombel tidak valid!',
            'hari.required' => 'Pilih hari!',
            'jam_mulai.required' => 'Jam mulai wajib diisi!',
            'jam_selesai.required' => 'Jam selesai wajib diisi!',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai!',
            'ruangan_id.required' => 'Pilih ruangan!',
            'ruangan_id.exists' => 'Ruangan tidak valid!',
            'dosen_id.required' => 'Pilih dosen!',
            'dosen_id.exists' => 'Dosen tidak valid!',
        ]);

        // Verify rombel belongs to this prodi
        $rombel = Rombel::with('mataKuliah')->findOrFail($validated['rombel_id']);
        if (! in_array($rombel->mataKuliah->prodi, $prodiNames, true)) {
            return back()->with('flash_error', 'Rombel bukan milik prodi Anda!');
        }

        // Verify dosen belongs to this prodi or global master dosen (prodi = null)
        $dosen = Dosen::findOrFail($validated['dosen_id']);
        if (! empty($dosen->prodi) && ! in_array($dosen->prodi, $prodiNames, true)) {
            return back()->with('flash_error', 'Dosen bukan milik prodi Anda!');
        }

        // Verify ruangan is not exclusively owned by another prodi
        $ruangan = Ruangan::findOrFail($validated['ruangan_id']);
        if ($ruangan->prodi_id !== null && $user->prodi_id && (int) $ruangan->prodi_id !== (int) $user->prodi_id) {
            return back()->with('flash_error', 'Ruangan atau laboratorium tersebut diperuntukkan bagi prodi lain!');
        }

        // Check for conflict (same ruangan, same hari, overlapping time)
        $conflict = Jadwal::where('ruangan_id', $validated['ruangan_id'])
            ->where('hari', $validated['hari'])
            ->where('is_active', true)
            ->where(function ($q) use ($validated) {
                $q->where(function ($sub) use ($validated) {
                    $sub->where('jam_mulai', '<', $validated['jam_selesai'])
                        ->where('jam_selesai', '>', $validated['jam_mulai']);
                });
            })
            ->exists();

        if ($conflict) {
            return back()->with('flash_error', 'Ruangan sudah terpakai pada jam tersebut!');
        }

        // Check for dosen conflict
        $dosenConflict = Jadwal::where('dosen_id', $validated['dosen_id'])
            ->where('hari', $validated['hari'])
            ->where('is_active', true)
            ->where(function ($q) use ($validated) {
                $q->where(function ($sub) use ($validated) {
                    $sub->where('jam_mulai', '<', $validated['jam_selesai'])
                        ->where('jam_selesai', '>', $validated['jam_mulai']);
                });
            })
            ->exists();

        if ($dosenConflict) {
            return back()->with('flash_error', 'Dosen sudah memiliki jadwal pada jam tersebut!');
        }

        // Check for rombel conflict
        $rombelConflict = Jadwal::where('rombel_id', $validated['rombel_id'])
            ->where('hari', $validated['hari'])
            ->where('is_active', true)
            ->where(function ($q) use ($validated) {
                $q->where(function ($sub) use ($validated) {
                    $sub->where('jam_mulai', '<', $validated['jam_selesai'])
                        ->where('jam_selesai', '>', $validated['jam_mulai']);
                });
            })
            ->exists();

        if ($rombelConflict) {
            return back()->with('flash_error', 'Rombel sudah memiliki jadwal pada jam tersebut!');
        }

        $jadwal = Jadwal::create([
            'rombel_id' => $validated['rombel_id'],
            'hari' => $validated['hari'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'ruangan_id' => $validated['ruangan_id'],
            'dosen_id' => $validated['dosen_id'],
            'is_active' => true,
            'is_manual' => true,
        ]);

        return redirect()->to(route('prodi.dashboard').'#section-jadwal')
            ->with('flash_success', 'Jadwal berhasil ditambahkan!');
    }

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
