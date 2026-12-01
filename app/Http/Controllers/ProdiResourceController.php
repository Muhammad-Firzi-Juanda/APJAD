<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Laboratory;
use App\Models\Prodi;
use App\Models\Room;
use App\Models\Ruangan;
use App\Models\StudyProgramLaboratory;
use App\Models\StudyProgramRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProdiResourceController extends Controller
{
    private function resolveProdi(): Prodi
    {
        $user = Auth::user();
        if (! $user) {
            abort(403, 'Akses ditolak.');
        }

        if ($user->role === UserRole::ADMIN) {
            if (request()->filled('prodi_id')) {
                $requested = Prodi::with('jurusan')->find((int) request('prodi_id'));
                if ($requested) {
                    session(['admin_active_prodi_id' => $requested->id]);

                    return $requested;
                }
            }

            if (session('admin_active_prodi_id')) {
                $fromSession = Prodi::with('jurusan')->find((int) session('admin_active_prodi_id'));
                if ($fromSession) {
                    return $fromSession;
                }
            }

            $fallback = Prodi::with('jurusan')->where('status', 'ACTIVE')->orderBy('id')->first()
                ?? Prodi::with('jurusan')->orderBy('id')->first();

            if (! $fallback) {
                abort(404, 'Belum ada Program Studi aktif di sistem.');
            }

            return $fallback;
        }

        if (! $user->prodi_id) {
            abort(403, 'Akses ditolak: Akun Prodi wajib memiliki Program Studi yang valid.');
        }

        $prodi = Prodi::with('jurusan')->find($user->prodi_id);
        if (! $prodi) {
            abort(403, 'Program Studi tidak ditemukan.');
        }

        return $prodi;
    }

    private function resolveFacultyId(Prodi $prodi): int
    {
        return (int) ($prodi->fakultas_id ?? $prodi->jurusan?->fakultas_id ?? 1);
    }

    /**
     * 1 Halaman Terpadu Ruangan & Laboratorium khusus role Prodi (Navbar Tab: Ruangan | Laboratorium).
     */
    public function index(Request $request): View
    {
        $prodi = $this->resolveProdi();
        $facultyId = $this->resolveFacultyId($prodi);
        $activeTab = $request->query('tab') === 'laboratorium' ? 'laboratorium' : 'ruangan';

        $rooms = Room::with(['allocations.studyProgram'])
            ->where('faculty_id', $facultyId)
            ->where('is_active', true)
            ->whereNotIn('tipe', ['Lab', 'Aula'])
            ->orderBy('id')
            ->get();

        $laboratories = Laboratory::with(['allocations.studyProgram', 'targetProdi'])
            ->where('faculty_id', $facultyId)
            ->where('status', 'ACTIVE')
            ->orderBy('id')
            ->get();

        $allProdis = Prodi::where('fakultas_id', $facultyId)
            ->where('status', 'ACTIVE')
            ->orderBy('nama')
            ->get();

        $practicumTypes = Laboratory::getAvailablePracticumTypes($facultyId);

        $myRoomsCount = $rooms->filter(fn ($r) => $r->allocations->contains('study_program_id', $prodi->id))->count();
        $availableRoomsCount = $rooms->filter(fn ($r) => $r->allocations->isEmpty() && strtolower(trim((string) $r->prodi)) !== 'fakultas')->count();
        $myLabsCount = $laboratories->filter(fn ($l) => $l->isFakultasScope() || $l->allocations->contains('study_program_id', $prodi->id))->count();
        $availableLabsCount = $laboratories->filter(fn ($l) => ! $l->isFakultasScope() && $l->allocations->isEmpty() && ($l->target_prodi_id === null || (int) $l->target_prodi_id === (int) $prodi->id))->count();

        return view('prodi.resources', compact(
            'prodi',
            'allProdis',
            'practicumTypes',
            'activeTab',
            'rooms',
            'laboratories',
            'myRoomsCount',
            'availableRoomsCount',
            'myLabsCount',
            'availableLabsCount'
        ));
    }

    /**
     * Prodi mengambil / mengalokasikan ruangan yang masih tersedia untuk prodi-nya.
     */
    public function claimRoom(Room $room): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $facultyId = $this->resolveFacultyId($prodi);

        if ((int) $room->faculty_id !== $facultyId) {
            abort(403, 'Ruangan bukan milik Fakultas Anda.');
        }

        $existingOther = StudyProgramRoom::with('studyProgram')
            ->where('room_id', $room->id)
            ->where('study_program_id', '!=', $prodi->id)
            ->first();

        if ($existingOther) {
            $ownerName = $existingOther->studyProgram->nama ?? 'Prodi lain';

            return redirect()->route('prodi.resources.index', ['tab' => 'ruangan'])
                ->with('flash_error', "Ruangan {$room->name} sudah dialokasikan untuk {$ownerName} dan tidak dapat diambil.");
        }

        if (strtolower(trim((string) $room->prodi)) === 'fakultas') {
            return redirect()->route('prodi.resources.index', ['tab' => 'ruangan'])
                ->with('flash_error', "Ruangan {$room->name} sedang dialokasikan oleh Fakultas dan tidak dapat diambil.");
        }

        StudyProgramRoom::firstOrCreate([
            'room_id' => $room->id,
            'study_program_id' => $prodi->id,
        ]);

        $room->update(['prodi' => $prodi->nama]);

        return redirect()->route('prodi.resources.index', ['tab' => 'ruangan'])
            ->with('flash_success', "Ruangan {$room->name} berhasil dialokasikan untuk {$prodi->nama}.");
    }

    /**
     * Prodi membatalkan alokasi ruangan miliknya sendiri (Prodi lain dilarang keras membatalkan).
     */
    public function releaseRoom(Room $room): RedirectResponse
    {
        $prodi = $this->resolveProdi();

        $myAllocation = StudyProgramRoom::where('room_id', $room->id)
            ->where('study_program_id', $prodi->id)
            ->first();

        if (! $myAllocation) {
            abort(403, 'Anda tidak berhak membatalkan alokasi ruangan milik Program Studi lain.');
        }

        $myAllocation->delete();

        $room->update(['prodi' => null]);

        return redirect()->route('prodi.resources.index', ['tab' => 'ruangan'])
            ->with('flash_success', "Alokasi ruangan {$room->name} untuk {$prodi->nama} berhasil dibatalkan.");
    }

    /**
     * Prodi mengambil / mengalokasikan laboratorium yang masih tersedia untuk prodi-nya.
     */
    public function claimLab(Laboratory $laboratory): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $facultyId = $this->resolveFacultyId($prodi);

        if ((int) $laboratory->faculty_id !== $facultyId) {
            abort(403, 'Laboratorium bukan milik Fakultas Anda.');
        }

        if ($laboratory->isFakultasScope()) {
            return redirect()->route('prodi.resources.index', ['tab' => 'laboratorium'])
                ->with('flash_error', "Laboratorium {$laboratory->name} merupakan Lab Fakultas yang sudah otomatis dapat digunakan oleh seluruh Program Studi tanpa perlu diklaim eksklusif.");
        }

        if ($laboratory->target_prodi_id !== null && (int) $laboratory->target_prodi_id !== (int) $prodi->id) {
            $targetName = $laboratory->targetProdi->nama ?? 'Prodi lain';

            return redirect()->route('prodi.resources.index', ['tab' => 'laboratorium'])
                ->with('flash_error', "Laboratorium {$laboratory->name} adalah Lab khusus untuk {$targetName} dan hanya dapat diklaim oleh Prodi tersebut.");
        }

        $existingOther = StudyProgramLaboratory::with('studyProgram')
            ->where('laboratory_id', $laboratory->id)
            ->where('study_program_id', '!=', $prodi->id)
            ->first();

        if ($existingOther) {
            $ownerName = $existingOther->studyProgram->nama ?? 'Prodi lain';

            return redirect()->route('prodi.resources.index', ['tab' => 'laboratorium'])
                ->with('flash_error', "Laboratorium {$laboratory->name} sudah dialokasikan untuk {$ownerName} dan tidak dapat diambil.");
        }

        StudyProgramLaboratory::firstOrCreate([
            'laboratory_id' => $laboratory->id,
            'study_program_id' => $prodi->id,
        ]);

        Ruangan::syncFromLaboratory($laboratory, $prodi->nama);

        return redirect()->route('prodi.resources.index', ['tab' => 'laboratorium'])
            ->with('flash_success', "Laboratorium {$laboratory->name} berhasil dialokasikan untuk {$prodi->nama}.");
    }

    /**
     * Prodi membatalkan alokasi laboratorium miliknya sendiri (Prodi lain dilarang keras membatalkan).
     */
    public function releaseLab(Laboratory $laboratory): RedirectResponse
    {
        $prodi = $this->resolveProdi();

        $myAllocation = StudyProgramLaboratory::where('laboratory_id', $laboratory->id)
            ->where('study_program_id', $prodi->id)
            ->first();

        if (! $myAllocation) {
            abort(403, 'Anda tidak berhak membatalkan alokasi laboratorium milik Program Studi lain.');
        }

        $myAllocation->delete();

        Ruangan::syncFromLaboratory($laboratory, null);

        return redirect()->route('prodi.resources.index', ['tab' => 'laboratorium'])
            ->with('flash_success', "Alokasi laboratorium {$laboratory->name} untuk {$prodi->nama} berhasil dibatalkan.");
    }

    /**
     * Tambah Ruangan baru dari role Prodi (status awal Tersedia, bisa langsung diambil/edit/hapus).
     */
    public function storeRoom(Request $request): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $facultyId = $this->resolveFacultyId($prodi);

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

        return redirect()->route('prodi.resources.index', ['tab' => 'ruangan'])
            ->with('flash_success', "Ruangan {$room->name} berhasil ditambahkan.");
    }

    /**
     * Edit Ruangan — HANYA diizinkan jika ruangan belum diambil/dialokasikan oleh Prodi mana pun.
     */
    public function updateRoom(Request $request, Room $room): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $facultyId = $this->resolveFacultyId($prodi);

        if ((int) $room->faculty_id !== $facultyId) {
            abort(403, 'Ruangan bukan milik Fakultas Anda.');
        }

        if (StudyProgramRoom::where('room_id', $room->id)->exists() || strtolower(trim((string) $room->prodi)) === 'fakultas') {
            return redirect()->route('prodi.resources.index', ['tab' => 'ruangan'])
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
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : $room->code,
            'name' => trim($validated['name']),
            'capacity' => (int) $validated['capacity'],
        ]);

        return redirect()->route('prodi.resources.index', ['tab' => 'ruangan'])
            ->with('flash_success', "Ruangan {$room->name} berhasil diperbarui.");
    }

    /**
     * Hapus Ruangan — HANYA diizinkan jika ruangan belum diambil/dialokasikan oleh Prodi mana pun.
     */
    public function destroyRoom(Room $room): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $facultyId = $this->resolveFacultyId($prodi);

        if ((int) $room->faculty_id !== $facultyId) {
            abort(403, 'Ruangan bukan milik Fakultas Anda.');
        }

        if (StudyProgramRoom::where('room_id', $room->id)->exists() || strtolower(trim((string) $room->prodi)) === 'fakultas') {
            return redirect()->route('prodi.resources.index', ['tab' => 'ruangan'])
                ->with('flash_error', "Ruangan {$room->name} sedang dialokasikan. Batalkan alokasi terlebih dahulu sebelum menghapus.");
        }

        $name = $room->name;
        $room->delete();

        return redirect()->route('prodi.resources.index', ['tab' => 'ruangan'])
            ->with('flash_success', "Ruangan {$name} berhasil dihapus.");
    }

    /**
     * Tambah Laboratorium baru dari role Prodi.
     */
    public function storeLab(Request $request): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $facultyId = $this->resolveFacultyId($prodi);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('laboratories', 'name')->where(fn ($q) => $q->where('faculty_id', $facultyId)),
            ],
            'lab_type' => 'nullable|string|max:100',
            'scope' => 'nullable|in:FAKULTAS,PRODI',
            'target_prodi_id' => 'nullable|integer|exists:prodi,id',
            'capacity' => 'required|integer|min:1|max:500',
        ]);

        $resolvedLabType = trim((string) ($validated['lab_type'] ?? '')) ?: null;

        $scope = strtoupper((string) ($validated['scope'] ?? 'PRODI')) === 'FAKULTAS' ? 'FAKULTAS' : 'PRODI';
        $targetProdiId = $scope === 'PRODI' && ! empty($validated['target_prodi_id'])
            ? (int) $validated['target_prodi_id']
            : null;

        $lab = Laboratory::create([
            'faculty_id' => $facultyId,
            'name' => trim($validated['name']),
            'lab_type' => $resolvedLabType,
            'scope' => $scope,
            'target_prodi_id' => $targetProdiId,
            'capacity' => (int) $validated['capacity'],
            'status' => 'ACTIVE',
        ]);

        Ruangan::syncFromLaboratory($lab, null);

        return redirect()->route('prodi.resources.index', ['tab' => 'laboratorium'])
            ->with('flash_success', "Laboratorium {$lab->name} berhasil ditambahkan.");
    }

    /**
     * Edit Laboratorium — HANYA diizinkan jika lab belum diambil/dialokasikan oleh Prodi mana pun.
     */
    public function updateLab(Request $request, Laboratory $laboratory): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $facultyId = $this->resolveFacultyId($prodi);

        if ((int) $laboratory->faculty_id !== $facultyId) {
            abort(403, 'Laboratorium bukan milik Fakultas Anda.');
        }

        if (StudyProgramLaboratory::where('laboratory_id', $laboratory->id)->exists()) {
            return redirect()->route('prodi.resources.index', ['tab' => 'laboratorium'])
                ->with('flash_error', "Laboratorium {$laboratory->name} sedang dialokasikan. Batalkan alokasi terlebih dahulu sebelum mengedit.");
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('laboratories', 'name')
                    ->where(fn ($q) => $q->where('faculty_id', $facultyId))
                    ->ignore($laboratory->id),
            ],
            'lab_type' => 'nullable|string|max:100',
            'scope' => 'nullable|in:FAKULTAS,PRODI',
            'target_prodi_id' => 'nullable|integer|exists:prodi,id',
            'capacity' => 'required|integer|min:1|max:500',
        ]);

        $resolvedLabType = trim((string) ($validated['lab_type'] ?? '')) ?: null;

        $scope = $request->has('scope')
            ? (strtoupper((string) $validated['scope']) === 'FAKULTAS' ? 'FAKULTAS' : 'PRODI')
            : ($laboratory->scope ?: 'PRODI');
        $targetProdiId = $scope === 'FAKULTAS'
            ? null
            : ($request->has('target_prodi_id')
                ? (! empty($validated['target_prodi_id']) ? (int) $validated['target_prodi_id'] : null)
                : $laboratory->target_prodi_id);

        $laboratory->update([
            'name' => trim($validated['name']),
            'lab_type' => $resolvedLabType,
            'scope' => $scope,
            'target_prodi_id' => $targetProdiId,
            'capacity' => (int) $validated['capacity'],
        ]);

        Ruangan::syncFromLaboratory($laboratory, null);

        return redirect()->route('prodi.resources.index', ['tab' => 'laboratorium'])
            ->with('flash_success', "Laboratorium {$laboratory->name} berhasil diperbarui.");
    }

    /**
     * Hapus Laboratorium — HANYA diizinkan jika lab belum diambil/dialokasikan oleh Prodi mana pun.
     */
    public function destroyLab(Laboratory $laboratory): RedirectResponse
    {
        $prodi = $this->resolveProdi();
        $facultyId = $this->resolveFacultyId($prodi);

        if ((int) $laboratory->faculty_id !== $facultyId) {
            abort(403, 'Laboratorium bukan milik Fakultas Anda.');
        }

        if (StudyProgramLaboratory::where('laboratory_id', $laboratory->id)->exists()) {
            return redirect()->route('prodi.resources.index', ['tab' => 'laboratorium'])
                ->with('flash_error', "Laboratorium {$laboratory->name} sedang dialokasikan. Batalkan alokasi terlebih dahulu sebelum menghapus.");
        }

        $name = $laboratory->name;
        Ruangan::deleteSyncedFromLaboratory($laboratory);
        $laboratory->delete();

        return redirect()->route('prodi.resources.index', ['tab' => 'laboratorium'])
            ->with('flash_success', "Laboratorium {$name} berhasil dihapus.");
    }
}
