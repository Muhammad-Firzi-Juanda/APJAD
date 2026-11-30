<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\MataKuliah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MataKuliahController extends Controller
{
    protected function authorizeMataKuliahAccess(?MataKuliah $mataKuliah = null): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403, 'Akses ditolak.');
        }

        if ($user->role === UserRole::PRODI && $mataKuliah !== null) {
            if ($mataKuliah->tipe !== 'Prodi' || ! $user->prodi_id || (int) $mataKuliah->level_id !== (int) $user->prodi_id) {
                abort(403, 'Akses ditolak: Anda hanya dapat mengubah mata kuliah milik Program Studi Anda.');
            }
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'kode' => 'required|string|max:30|unique:mata_kuliah,kode',
            'sks' => 'required|integer|min:1|max:6',
            'semester' => 'required|integer|min:1|max:8',
            'tipe' => 'required|in:Fakultas,Prodi',
            'level_id' => 'required|integer',
            'deskripsi' => 'nullable|string',
        ], [
            'nama.required' => 'Nama mata kuliah wajib diisi!',
            'kode.required' => 'Kode mata kuliah wajib diisi!',
            'kode.unique' => 'Kode mata kuliah sudah ada!',
            'sks.required' => 'SKS wajib diisi!',
            'semester.required' => 'Semester wajib diisi!',
            'tipe.required' => 'Tipe wajib dipilih!',
            'level_id.required' => 'Pilih Fakultas/Prodi terlebih dahulu!',
        ]);

        if ($user?->role === UserRole::PRODI) {
            if (! $user->prodi_id) {
                abort(403, 'Akun Prodi tidak memiliki scope prodi yang valid.');
            }
            $validated['tipe'] = 'Prodi';
            $validated['level_id'] = (int) $user->prodi_id;
        }

        MataKuliah::create($validated);

        return redirect()->route('jadwal-kuliah.index')->with('flash_success', 'Mata kuliah berhasil ditambahkan!');
    }

    public function update(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $this->authorizeMataKuliahAccess($mataKuliah);
        $user = Auth::user();

        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'kode' => 'required|string|max:30|unique:mata_kuliah,kode,'.$mataKuliah->id,
            'sks' => 'required|integer|min:1|max:6',
            'semester' => 'required|integer|min:1|max:8',
            'tipe' => 'required|in:Fakultas,Prodi',
            'level_id' => 'required|integer',
            'deskripsi' => 'nullable|string',
        ], [
            'nama.required' => 'Nama mata kuliah wajib diisi!',
            'kode.required' => 'Kode mata kuliah wajib diisi!',
            'kode.unique' => 'Kode mata kuliah sudah ada!',
            'sks.required' => 'SKS wajib diisi!',
            'semester.required' => 'Semester wajib diisi!',
            'tipe.required' => 'Tipe wajib dipilih!',
            'level_id.required' => 'Pilih Fakultas/Prodi terlebih dahulu!',
        ]);

        if ($user?->role === UserRole::PRODI) {
            $validated['tipe'] = 'Prodi';
            $validated['level_id'] = (int) $user->prodi_id;
        }

        $mataKuliah->update($validated);

        return redirect()->route('jadwal-kuliah.index')->with('flash_success', 'Mata kuliah berhasil diperbarui!');
    }

    public function destroy(Request $request, ?MataKuliah $mataKuliah = null): RedirectResponse
    {
        if (! $mataKuliah || ! $mataKuliah->exists) {
            $mkId = (int) $request->input('mata_kuliah_id');
            $mataKuliah = MataKuliah::findOrFail($mkId);
        }

        $this->authorizeMataKuliahAccess($mataKuliah);
        $mataKuliah->delete();

        return redirect()->route('jadwal-kuliah.index')->with('flash_success', 'Mata kuliah berhasil dihapus!');
    }
}
