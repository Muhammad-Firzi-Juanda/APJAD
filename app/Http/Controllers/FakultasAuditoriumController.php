<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Fakultas;
use App\Models\Room;
use App\Models\Ruangan;
use App\Models\StudyProgramRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FakultasAuditoriumController extends Controller
{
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

    private function assertAuditoriumBelongsToFaculty(Ruangan $auditorium, int $facultyId): void
    {
        if (! in_array($auditorium->tipe, ['Auditorium', 'Aula'], true)) {
            abort(403, 'Akses ditolak: Ruangan yang dipilih bukan merupakan Auditorium.');
        }

        if ($auditorium->faculty_id !== null && (int) $auditorium->faculty_id !== $facultyId) {
            abort(403, 'Akses ditolak: Auditorium bukan milik Fakultas Anda.');
        }
    }

    /**
     * Halaman CRUD Auditorium (khusus MKWU & MKWF) di modul Resources Fakultas.
     */
    public function index(Request $request): View
    {
        $facultyId = $this->getFacultyId();

        $query = Ruangan::whereIn('tipe', ['Auditorium', 'Aula'])
            ->where(function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId)
                    ->orWhereNull('faculty_id');
            });

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%")
                    ->orWhere('gedung', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'ACTIVE') {
                $query->where('is_active', true);
            } elseif ($request->status === 'INACTIVE') {
                $query->where('is_active', false);
            }
        }

        $auditoriums = $query->orderBy('kode')->get();

        $activeTab = $request->query('tab') === 'ruangan' ? 'ruangan' : 'auditorium';

        $rooms = Room::with(['allocations.studyProgram'])
            ->where(function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId)
                    ->orWhereNull('faculty_id');
            })
            ->where('is_active', true)
            ->whereNotIn('tipe', ['Lab', 'Aula', 'Auditorium'])
            ->orderBy('id')
            ->get();

        $myFakultasRoomsCount = $rooms->filter(fn ($r) => $r->allocations->isEmpty() && strtolower(trim((string) $r->prodi)) === 'fakultas')->count();
        $availableRoomsCount = $rooms->filter(fn ($r) => $r->allocations->isEmpty() && strtolower(trim((string) $r->prodi)) !== 'fakultas')->count();

        return view('fakultas.resources.auditoriums', compact(
            'auditoriums',
            'rooms',
            'activeTab',
            'myFakultasRoomsCount',
            'availableRoomsCount'
        ));
    }

    /**
     * Tambah Auditorium baru (langsung tersimpan di tabel ruangan dengan tipe Aula & faculty_id).
     */
    public function store(Request $request): RedirectResponse
    {
        $facultyId = $this->getFacultyId();

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('ruangan', 'kode')],
            'nama' => ['required', 'string', 'max:100'],
            'kapasitas' => ['required', 'integer', 'min:20', 'max:1000'],
            'gedung' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'kode.required' => 'Kode Auditorium wajib diisi!',
            'kode.unique' => 'Kode Auditorium sudah digunakan oleh ruangan lain!',
            'nama.required' => 'Nama Auditorium wajib diisi!',
            'kapasitas.required' => 'Kapasitas kursi wajib diisi!',
        ]);

        Ruangan::create([
            'faculty_id' => $facultyId,
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'tipe' => 'Aula',
            'prodi' => 'Fakultas',
            'kapasitas' => (int) $validated['kapasitas'],
            'gedung' => $validated['gedung'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()->route('fakultas.auditoriums.index')
            ->with('flash_success', 'Auditorium '.$validated['nama'].' berhasil ditambahkan untuk penjadwalan MKWU & MKWF.');
    }

    /**
     * Perbarui data Auditorium.
     */
    public function update(Request $request, Ruangan $auditorium): RedirectResponse
    {
        $facultyId = $this->getFacultyId();
        $this->assertAuditoriumBelongsToFaculty($auditorium, $facultyId);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('ruangan', 'kode')->ignore($auditorium->id)],
            'nama' => ['required', 'string', 'max:100'],
            'kapasitas' => ['required', 'integer', 'min:20', 'max:1000'],
            'gedung' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $auditorium->update([
            'faculty_id' => $auditorium->faculty_id ?? $facultyId,
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'tipe' => 'Aula',
            'kapasitas' => (int) $validated['kapasitas'],
            'gedung' => $validated['gedung'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $auditorium->is_active,
        ]);

        return redirect()->route('fakultas.auditoriums.index')
            ->with('flash_success', 'Data Auditorium '.$validated['nama'].' berhasil diperbarui.');
    }

    /**
     * Ubah status aktif/nonaktif Auditorium.
     */
    public function toggleStatus(Ruangan $auditorium): RedirectResponse
    {
        $facultyId = $this->getFacultyId();
        $this->assertAuditoriumBelongsToFaculty($auditorium, $facultyId);

        $auditorium->is_active = ! $auditorium->is_active;
        $auditorium->save();

        $statusText = $auditorium->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('fakultas.auditoriums.index')
            ->with('flash_success', "Auditorium {$auditorium->nama} berhasil {$statusText}.");
    }

    /**
     * Hapus Auditorium.
     */
    public function destroy(Ruangan $auditorium): RedirectResponse
    {
        $facultyId = $this->getFacultyId();
        $this->assertAuditoriumBelongsToFaculty($auditorium, $facultyId);

        $nama = $auditorium->nama;
        $auditorium->delete();

        return redirect()->route('fakultas.auditoriums.index')
            ->with('flash_success', "Auditorium {$nama} berhasil dihapus.");
    }

    /**
     * Tambah Ruangan Kelas baru dari halaman Auditorium & Ruangan Fakultas.
     */
    public function storeRoom(Request $request): RedirectResponse
    {
        $facultyId = $this->getFacultyId();

        $validated = $request->validate([
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('ruangan', 'kode')->where(fn ($q) => $q->where('faculty_id', $facultyId)),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('ruangan', 'nama')->where(fn ($q) => $q->where('faculty_id', $facultyId)),
            ],
            'capacity' => 'required|integer|min:1|max:500',
        ]);

        $code = ! empty($validated['code'])
            ? strtoupper(trim($validated['code']))
            : 'R-'.strtoupper(substr(preg_replace('/[^A-Z0-9]/i', '', $validated['name']), 0, 8)).'-'.rand(10, 99);

        $room = Room::create([
            'faculty_id' => $facultyId,
            'code' => $code,
            'name' => trim($validated['name']),
            'capacity' => (int) $validated['capacity'],
            'type' => 'CLASSROOM',
            'status' => 'ACTIVE',
        ]);

        return redirect()->route('fakultas.auditoriums.index', ['tab' => 'ruangan'])
            ->with('flash_success', "Ruangan {$room->name} berhasil ditambahkan.");
    }

    /**
     * Edit Ruangan Kelas — hanya jika ruangan belum diambil/dialokasikan oleh Prodi maupun Fakultas.
     */
    public function updateRoom(Request $request, Room $room): RedirectResponse
    {
        $facultyId = $this->getFacultyId();

        if ($room->faculty_id !== null && (int) $room->faculty_id !== $facultyId) {
            abort(403, 'Ruangan bukan milik Fakultas Anda.');
        }

        if (StudyProgramRoom::where('room_id', $room->id)->exists() || strtolower(trim((string) $room->prodi)) === 'fakultas') {
            return redirect()->route('fakultas.auditoriums.index', ['tab' => 'ruangan'])
                ->with('flash_error', "Ruangan {$room->name} sedang dialokasikan. Batalkan alokasi terlebih dahulu sebelum mengedit.");
        }

        $validated = $request->validate([
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('ruangan', 'kode')
                    ->where(fn ($q) => $q->where('faculty_id', $facultyId))
                    ->ignore($room->id),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('ruangan', 'nama')
                    ->where(fn ($q) => $q->where('faculty_id', $facultyId))
                    ->ignore($room->id),
            ],
            'capacity' => 'required|integer|min:1|max:500',
        ]);

        $room->update([
            'faculty_id' => $room->faculty_id ?? $facultyId,
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : $room->code,
            'name' => trim($validated['name']),
            'capacity' => (int) $validated['capacity'],
        ]);

        return redirect()->route('fakultas.auditoriums.index', ['tab' => 'ruangan'])
            ->with('flash_success', "Ruangan {$room->name} berhasil diperbarui.");
    }

    /**
     * Hapus Ruangan Kelas — hanya jika ruangan belum diambil/dialokasikan oleh Prodi maupun Fakultas.
     */
    public function destroyRoom(Room $room): RedirectResponse
    {
        $facultyId = $this->getFacultyId();

        if ($room->faculty_id !== null && (int) $room->faculty_id !== $facultyId) {
            abort(403, 'Ruangan bukan milik Fakultas Anda.');
        }

        if (StudyProgramRoom::where('room_id', $room->id)->exists() || strtolower(trim((string) $room->prodi)) === 'fakultas') {
            return redirect()->route('fakultas.auditoriums.index', ['tab' => 'ruangan'])
                ->with('flash_error', "Ruangan {$room->name} sedang dialokasikan. Batalkan alokasi terlebih dahulu sebelum menghapus.");
        }

        $name = $room->name;
        $room->delete();

        return redirect()->route('fakultas.auditoriums.index', ['tab' => 'ruangan'])
            ->with('flash_success', "Ruangan {$name} berhasil dihapus.");
    }

    /**
     * Fakultas mengambil / mengalokasikan ruangan kelas yang tersedia (opsional untuk MKWU/MKWF).
     */
    public function claimRoom(Room $room): RedirectResponse
    {
        $facultyId = $this->getFacultyId();

        if ($room->faculty_id !== null && (int) $room->faculty_id !== $facultyId) {
            abort(403, 'Ruangan bukan milik Fakultas Anda.');
        }

        $existingProdi = StudyProgramRoom::with('studyProgram')
            ->where('room_id', $room->id)
            ->first();

        if ($existingProdi) {
            $ownerName = $existingProdi->studyProgram->nama ?? 'Prodi lain';

            return redirect()->route('fakultas.auditoriums.index', ['tab' => 'ruangan'])
                ->with('flash_error', "Ruangan {$room->name} sudah dialokasikan untuk {$ownerName} dan tidak dapat diambil.");
        }

        $room->update([
            'faculty_id' => $room->faculty_id ?? $facultyId,
            'prodi' => 'Fakultas',
        ]);

        return redirect()->route('fakultas.auditoriums.index', ['tab' => 'ruangan'])
            ->with('flash_success', "Ruangan {$room->name} berhasil diambil untuk penggunaan opsional Fakultas.");
    }

    /**
     * Fakultas membatalkan alokasi ruangan kelas yang diambilnya.
     */
    public function releaseRoom(Room $room): RedirectResponse
    {
        $facultyId = $this->getFacultyId();

        if ($room->faculty_id !== null && (int) $room->faculty_id !== $facultyId) {
            abort(403, 'Ruangan bukan milik Fakultas Anda.');
        }

        if (strtolower(trim((string) $room->prodi)) !== 'fakultas') {
            abort(403, 'Anda tidak berhak membatalkan alokasi ruangan yang bukan milik Fakultas.');
        }

        $room->update(['prodi' => null]);

        return redirect()->route('fakultas.auditoriums.index', ['tab' => 'ruangan'])
            ->with('flash_success', "Alokasi ruangan {$room->name} untuk Fakultas berhasil dibatalkan.");
    }
}
