<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Prodi;
use App\Models\Ruangan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class RuanganController extends Controller
{
    /**
     * Pastikan hanya Admin Global atau Fakultas yang dapat mengelola ruangan.
     */
    protected function authorizeRoomManager(): void
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, [UserRole::ADMIN, UserRole::FAKULTAS], true)) {
            abort(403, 'Akses ditolak: Pengelolaan ruangan & laboratorium hanya diizinkan untuk Admin Global atau Fakultas.');
        }
    }

    /**
     * Tampilkan daftar ruangan (redirect ke tab ruangan di halaman penjadwalan).
     */
    public function index(): RedirectResponse
    {
        return redirect()->route('penjadwalan.index')->with('tab_aktif', 'tab-ruangan');
    }

    /**
     * Form tambah ruangan (redirect ke tab ruangan).
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('penjadwalan.index')->with('tab_aktif', 'tab-ruangan');
    }

    /**
     * Ambil data satu ruangan (untuk kebutuhan AJAX modal edit).
     */
    public function show(Ruangan $ruangan): JsonResponse
    {
        $this->authorizeRoomManager();

        return response()->json($ruangan->load('prodi'));
    }

    /**
     * Simpan ruangan baru ke database.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorizeRoomManager();
        $validated = $request->validate([
<<<<<<< HEAD
            'kode' => ['required', 'string', 'max:30', 'unique:ruangans,kode'],
=======
            'kode' => ['required', 'string', 'max:20', 'unique:ruangan,kode'],
>>>>>>> f6f968c (Update project)
            'nama' => ['required', 'string', 'max:100'],
            'tipe' => ['required', 'string', Rule::in(['Lab', 'Ruang Kelas', 'Aula', 'Auditorium', 'Lainnya'])],
            'prodi' => ['nullable', 'string', 'max:100'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:500'],
            'gedung' => ['nullable', 'string', 'max:50'],
            'lantai' => ['nullable', 'string', 'max:10'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
            'is_active' => ['nullable'],
        ], [
            'kode.required' => 'Kode ruangan wajib diisi.',
            'kode.unique' => 'Kode ruangan sudah digunakan.',
            'nama.required' => 'Nama ruangan wajib diisi.',
            'tipe.required' => 'Tipe ruangan wajib dipilih.',
            'kapasitas.required' => 'Kapasitas ruangan wajib diisi.',
        ]);

        if (($validated['tipe'] ?? '') === 'Lab' && empty($validated['prodi'])) {
            $key = Ruangan::normalizeProdiKey($validated['nama']) ?? Ruangan::normalizeProdiKey($validated['kode']);
            $validated['prodi'] = match ($key) {
                'informatika' => 'Teknik Informatika',
                'elektro' => 'Teknik Elektro',
                default => null,
            };
        }

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : true;

        // Auto-detect prodi_id dari kode jika tidak diisi langsung
        if (empty($validated['prodi_id']) && ! empty($validated['kode'])) {
            $validated['prodi_id'] = $this->inferProdiIdFromKode($validated['kode']);
        }

        $ruangan = Ruangan::create($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'data' => $ruangan->load('prodi'),
                'message' => "Ruangan {$ruangan->kode} berhasil ditambahkan!",
            ]);
        }

        return redirect()
            ->route('penjadwalan.index')
            ->with('tab_aktif', 'tab-ruangan')
            ->with('flash_success', "Ruangan {$ruangan->kode} berhasil ditambahkan!");
    }

    /**
     * Form edit ruangan (redirect ke tab ruangan).
     */
    public function edit(Ruangan $ruangan): RedirectResponse
    {
        return redirect()->route('penjadwalan.index')->with('tab_aktif', 'tab-ruangan');
    }

    /**
     * Update data ruangan yang ada.
     */
    public function update(Request $request, Ruangan $ruangan): JsonResponse|RedirectResponse
    {
        $this->authorizeRoomManager();
        $validated = $request->validate([
<<<<<<< HEAD
            'kode' => ['required', 'string', 'max:30', Rule::unique('ruangans', 'kode')->ignore($ruangan->id)],
=======
            'kode' => ['required', 'string', 'max:20', Rule::unique('ruangan', 'kode')->ignore($ruangan->id)],
>>>>>>> f6f968c (Update project)
            'nama' => ['required', 'string', 'max:100'],
            'tipe' => ['required', 'string', Rule::in(['Lab', 'Ruang Kelas', 'Aula', 'Auditorium', 'Lainnya'])],
            'prodi' => ['nullable', 'string', 'max:100'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:500'],
            'gedung' => ['nullable', 'string', 'max:50'],
            'lantai' => ['nullable', 'string', 'max:10'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
            'is_active' => ['nullable'],
        ], [
            'kode.required' => 'Kode ruangan wajib diisi.',
            'kode.unique' => 'Kode ruangan sudah digunakan.',
            'nama.required' => 'Nama ruangan wajib diisi.',
            'tipe.required' => 'Tipe ruangan wajib dipilih.',
            'kapasitas.required' => 'Kapasitas ruangan wajib diisi.',
        ]);

        if (($validated['tipe'] ?? '') === 'Lab' && ! $request->has('prodi')) {
            $key = Ruangan::normalizeProdiKey($validated['nama']) ?? Ruangan::normalizeProdiKey($validated['kode']);
            $validated['prodi'] = match ($key) {
                'informatika' => 'Teknik Informatika',
                'elektro' => 'Teknik Elektro',
                default => $ruangan->prodi,
            };
        }

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : $ruangan->is_active;

        if (empty($validated['prodi_id']) && ! empty($validated['kode'])) {
            $validated['prodi_id'] = $this->inferProdiIdFromKode($validated['kode']);
        }

        $ruangan->update($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'data' => $ruangan->load('prodi'),
                'message' => "Ruangan {$ruangan->kode} berhasil diperbarui!",
            ]);
        }

        return redirect()
            ->route('penjadwalan.index')
            ->with('tab_aktif', 'tab-ruangan')
            ->with('flash_success', "Ruangan {$ruangan->kode} berhasil diperbarui!");
    }

    /**
     * Toggle status aktif ruangan.
     */
    public function toggleStatus(Ruangan $ruangan): RedirectResponse
    {
        $this->authorizeRoomManager();
        $ruangan->update(['is_active' => ! $ruangan->is_active]);

        $statusText = $ruangan->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('penjadwalan.index')
            ->with('tab_aktif', 'tab-ruangan')
            ->with('flash_success', "Ruangan {$ruangan->kode} berhasil {$statusText}.");
    }

    /**
     * Hapus ruangan dari database.
     */
    public function destroy(Ruangan $ruangan): RedirectResponse
    {
        $this->authorizeRoomManager();
        if ($ruangan->isDefault()) {
            return redirect()
                ->route('penjadwalan.index')
                ->with('tab_aktif', 'tab-ruangan')
                ->with('flash_error', "Ruangan {$ruangan->kode} adalah ruangan bawaan resmi kampus dan tidak dapat dihapus. Anda dapat menonaktifkannya jika tidak digunakan.");
        }

        if ($ruangan->jadwals()->where('is_active', true)->exists()) {
            return redirect()
                ->route('penjadwalan.index')
                ->with('tab_aktif', 'tab-ruangan')
                ->with('flash_error', "Ruangan {$ruangan->kode} tidak dapat dihapus karena masih digunakan dalam jadwal aktif.");
        }

        $kode = $ruangan->kode;
        $ruangan->delete();

        return redirect()
            ->route('penjadwalan.index')
            ->with('tab_aktif', 'tab-ruangan')
            ->with('flash_success', "Ruangan {$kode} berhasil dihapus.");
    }

    /**
     * Infer prodi_id dari kode ruangan bila ada pengenal prodi (memakai batas token agar TI tidak cocok ke TIND).
     */
    protected function inferProdiIdFromKode(string $kode): ?int
    {
        $kodeUpper = strtoupper(trim($kode));
        $prodis = Prodi::all()->sortByDesc(fn (Prodi $pr) => strlen((string) $pr->kode));

        foreach ($prodis as $pr) {
            $pk = strtoupper(trim((string) $pr->kode));
            if ($pk !== '' && preg_match('/(?:^|[-_])'.preg_quote($pk, '/').'(?:$|[-_0-9])/i', $kodeUpper)) {
                return $pr->id;
            }
            if ($pk === 'TI' && preg_match('/(?:^|[-_])(TIF|INF)(?:$|[-_0-9])/i', $kodeUpper)) {
                return $pr->id;
            }
        }

        return null;
    }
}
