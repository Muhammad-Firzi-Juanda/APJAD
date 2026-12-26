<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\MataKuliahDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DosenController extends Controller
{
    /**
     * Halaman Data Dosen (di dalam menu Mata Kuliah).
     */
    public function index(Request $request): View
    {
        $query = Dosen::where('is_active', true)
            ->orderBy('inisial')
            ->orderBy('nama');

        if ($request->filled('q')) {
            $keyword = trim((string) $request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('inisial', 'like', "%{$keyword}%")
                    ->orWhere('nama', 'like', "%{$keyword}%");
            });
        }

        $dosens = $query->get();

        return view('admin.dosen', compact('dosens'));
    }

    /**
     * Simpan Data Dosen Baru (hanya Kode Dosen & Nama Dosen).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'inisial' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:100'],
        ], [
            'inisial.required' => 'Kode Dosen wajib diisi!',
            'inisial.max' => 'Kode Dosen maksimal 20 karakter!',
            'nama.required' => 'Nama Dosen wajib diisi!',
            'nama.max' => 'Nama Dosen maksimal 100 karakter!',
        ]);

        $kode = strtoupper(trim($validated['inisial']));
        $nama = trim($validated['nama']);

        $exists = Dosen::where('is_active', true)
            ->whereRaw('UPPER(TRIM(inisial)) = ?', [$kode])
            ->exists();

        if ($exists) {
            return back()->withInput()
                ->withErrors(['inisial' => "Kode Dosen '{$kode}' sudah digunakan oleh dosen lain!"])
                ->with('flash_error', "Kode Dosen '{$kode}' sudah digunakan!");
        }

        Dosen::create([
            'inisial' => $kode,
            'nama' => $nama,
            'jabatan' => 'Ketua & Anggota',
            'prodi' => null,
            'is_active' => true,
        ]);

        return redirect()->route('admin.dosen.index')
            ->with('flash_success', "Dosen [{$kode}] {$nama} berhasil ditambahkan.");
    }

    /**
     * Perbarui Data Dosen (hanya Kode Dosen & Nama Dosen).
     */
    public function update(Request $request, Dosen $dosen): RedirectResponse
    {
        $validated = $request->validate([
            'inisial' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:100'],
        ], [
            'inisial.required' => 'Kode Dosen wajib diisi!',
            'nama.required' => 'Nama Dosen wajib diisi!',
        ]);

        $kode = strtoupper(trim($validated['inisial']));
        $nama = trim($validated['nama']);

        $exists = Dosen::where('is_active', true)
            ->where('id', '!=', $dosen->id)
            ->whereRaw('UPPER(TRIM(inisial)) = ?', [$kode])
            ->exists();

        if ($exists) {
            return back()->withInput()
                ->withErrors(['inisial' => "Kode Dosen '{$kode}' sudah digunakan oleh dosen lain!"])
                ->with('flash_error', "Kode Dosen '{$kode}' sudah digunakan!");
        }

        $dosen->update([
            'inisial' => $kode,
            'nama' => $nama,
        ]);

        return redirect()->route('admin.dosen.index')
            ->with('flash_success', "Data dosen [{$kode}] {$nama} berhasil diperbarui.");
    }

    /**
     * Cek apakah dosen sedang dipakai pada jadwal kuliah aktif atau mata kuliah unit lain (untuk role Prodi).
     */
    protected function getDeletionBlockingReason(Dosen $dosen): ?string
    {
        $usedInActiveJadwal = Jadwal::where('is_active', true)
            ->where(function ($q) use ($dosen) {
                $q->where('dosen_id', $dosen->id)
                    ->orWhere('dosen_anggota_1_id', $dosen->id)
                    ->orWhere('dosen_anggota_2_id', $dosen->id)
                    ->orWhere('dosen_anggota_3_id', $dosen->id);
            })
            ->exists();

        if ($usedInActiveJadwal) {
            return "Dosen [{$dosen->inisial}] {$dosen->nama} masih terdaftar pada jadwal kuliah aktif sehingga tidak dapat dihapus.";
        }

        $user = Auth::user();
        if ($user && $user->role === UserRole::PRODI && $user->prodi) {
            $prodiName = $user->prodi->nama;
            $cleanName = trim(preg_replace('/^(S1|D3|D4|S2)\s+/i', '', $prodiName));
            $ownAliases = array_values(array_unique(array_filter([
                $prodiName,
                $cleanName,
                'S1 '.$cleanName,
            ])));
            if (str_contains(strtolower($prodiName), 'informatik')) {
                $ownAliases = array_values(array_unique(array_merge($ownAliases, ['Teknik Informatika', 'S1 Teknik Informatika', 'Teknik Informatik'])));
            }
            if (str_contains(strtolower($prodiName), 'elektro')) {
                $ownAliases = array_values(array_unique(array_merge($ownAliases, ['Teknik Elektro', 'S1 Teknik Elektro'])));
            }

            $usedInOtherUnitMk = MataKuliahDetail::where('is_active', true)
                ->where(function ($q) use ($dosen) {
                    $q->where('dosen_ketua_id', $dosen->id)
                        ->orWhere('dosen_anggota_id', $dosen->id)
                        ->orWhere('dosen_anggota_2_id', $dosen->id)
                        ->orWhere('dosen_anggota_3_id', $dosen->id);
                })
                ->where(function ($q) use ($ownAliases) {
                    $q->whereNull('prodi')->orWhereNotIn('prodi', $ownAliases);
                })
                ->exists();

            if ($usedInOtherUnitMk) {
                return "Dosen [{$dosen->inisial}] {$dosen->nama} sedang mengampu mata kuliah pada unit/prodi lain sehingga tidak dapat dihapus melalui akun Prodi.";
            }
        }

        return null;
    }

    /**
     * Hapus Data Dosen.
     */
    public function destroy(Dosen $dosen): RedirectResponse
    {
        if ($reason = $this->getDeletionBlockingReason($dosen)) {
            return redirect()->route('admin.dosen.index')
                ->with('flash_error', $reason);
        }

        $label = "[{$dosen->inisial}] {$dosen->nama}";
        $dosen->delete();

        return redirect()->route('admin.dosen.index')
            ->with('flash_success', "Dosen {$label} berhasil dihapus.");
    }

    /**
     * Hapus massal Data Dosen yang dipilih.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'selected_ids' => ['required', 'array', 'min:1'],
            'selected_ids.*' => ['integer'],
        ], [
            'selected_ids.required' => 'Pilih minimal satu dosen untuk dihapus.',
            'selected_ids.min' => 'Pilih minimal satu dosen untuk dihapus.',
        ]);

        $dosens = Dosen::whereIn('id', $validated['selected_ids'])->get();
        $deletableIds = [];
        $blockedLabels = [];

        foreach ($dosens as $dosen) {
            if ($this->getDeletionBlockingReason($dosen) !== null) {
                $blockedLabels[] = "[{$dosen->inisial}] {$dosen->nama}";
            } else {
                $deletableIds[] = $dosen->id;
            }
        }

        $deletedCount = empty($deletableIds) ? 0 : Dosen::whereIn('id', $deletableIds)->delete();

        if (! empty($blockedLabels)) {
            $blockedSummary = implode(', ', array_slice($blockedLabels, 0, 5));
            if (count($blockedLabels) > 5) {
                $blockedSummary .= ' dan '.(count($blockedLabels) - 5).' lainnya';
            }

            if ($deletedCount === 0) {
                return redirect()->route('admin.dosen.index')
                    ->with('flash_error', "Tidak ada dosen yang dihapus karena masih aktif digunakan pada jadwal atau mata kuliah unit lain: {$blockedSummary}.");
            }

            return redirect()->route('admin.dosen.index')
                ->with('flash_success', "{$deletedCount} data dosen berhasil dihapus.")
                ->with('flash_error', count($blockedLabels)." dosen tidak dihapus karena masih digunakan pada jadwal aktif / mata kuliah unit lain: {$blockedSummary}.");
        }

        return redirect()->route('admin.dosen.index')
            ->with('flash_success', "{$deletedCount} data dosen berhasil dihapus.");
    }

    /**
     * Unduh template Excel Data Dosen (hanya Kode Dosen & Nama Dosen).
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('data_dosen');

        $sheet->fromArray([['kode_dosen', 'nama_dosen']], null, 'A1');
        $sheet->fromArray([
            ['BS', 'Dr. Budi Santoso, M.Kom'],
            ['SA', 'Siti Aminah, M.Kom'],
            ['MRR', 'Muhamad Radzi Rathomi, M.Cs'],
        ], null, 'A2');

        $sheet->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0860BE'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);

        $path = tempnam(sys_get_temp_dir(), 'dosen_tpl_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return response()->download($path, 'template_data_dosen.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * Preview file import Excel Data Dosen.
     */
    public function previewImport(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $extension = strtolower($request->file('file')->getClientOriginalExtension());
        if (! in_array($extension, ['xlsx', 'xls', 'csv', 'ods', 'txt'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Format file tidak didukung. Harap gunakan file .xlsx, .xls, .csv, atau .ods.',
            ], 422);
        }

        try {
            $items = $this->parseSpreadsheet($request->file('file')->getRealPath());

            return response()->json([
                'success' => true,
                'data' => [
                    'items' => $items,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca spreadsheet: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Import Data Dosen dari file Excel / verified preview.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['nullable', 'file', 'max:10240'],
            'verified_items' => ['nullable', 'string'],
        ]);

        $items = [];
        if ($request->filled('verified_items')) {
            $decoded = json_decode($request->verified_items, true);
            if (is_array($decoded) && ! empty($decoded)) {
                $items = $decoded;
            }
        }

        if (empty($items) && $request->hasFile('file')) {
            $items = $this->parseSpreadsheet($request->file('file')->getRealPath());
        }

        if (empty($items)) {
            return redirect()->route('admin.dosen.index')
                ->with('flash_error', 'Tidak ada data dosen yang valid untuk diimpor.');
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($items as $item) {
            $kode = $this->normalizeKodeDosen((string) ($item['inisial'] ?? $item['kode_dosen'] ?? ''));
            $nama = $this->normalizeNamaDosen((string) ($item['nama'] ?? $item['nama_dosen'] ?? ''));

            if ($kode === '' || $nama === '') {
                continue;
            }

            $namaKey = mb_strtolower($nama);

            // 1. Pertama cek berdasarkan Kode Dosen
            $existingByCode = Dosen::where('is_active', true)
                ->whereRaw('UPPER(TRIM(inisial)) = ?', [$kode])
                ->first();

            if ($existingByCode) {
                if ($this->normalizeNamaKey($existingByCode->nama) === $namaKey) {
                    $skipped++;

                    continue;
                }

                if ($this->findActiveDosenByNormalizedName($namaKey, $existingByCode->id) !== null) {
                    $skipped++;

                    continue;
                }

                $existingByCode->update([
                    'inisial' => $kode,
                    'nama' => $nama,
                    'is_active' => true,
                ]);
                $updated++;

                continue;
            }

            // 2. Kedua cek berdasarkan Nama Dosen; jika sama jangan dimasukkan lagi
            if ($this->findActiveDosenByNormalizedName($namaKey) !== null) {
                $skipped++;

                continue;
            }

            Dosen::create([
                'inisial' => $kode,
                'nama' => $nama,
                'jabatan' => 'Ketua & Anggota',
                'prodi' => null,
                'is_active' => true,
            ]);
            $created++;
        }

        $message = "Import Data Dosen selesai: {$created} ditambahkan, {$updated} diperbarui";
        if ($skipped > 0) {
            $message .= ", {$skipped} dilewati (kode/nama dosen sudah ada)";
        }
        $message .= '.';

        return redirect()->route('admin.dosen.index')
            ->with('flash_success', $message);
    }

    /**
     * Baca dan petakan kolom Kode Dosen & Nama Dosen dari spreadsheet.
     *
     * @return list<array{inisial: string, nama: string, status: string, reason: string}>
     */
    protected function parseSpreadsheet(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        if ($reader instanceof Csv) {
            $sample = file_get_contents($path, false, null, 0, 8192) ?: '';
            $commaCount = substr_count($sample, ',');
            $semicolonCount = substr_count($sample, ';');
            $tabCount = substr_count($sample, "\t");

            if ($semicolonCount > $commaCount && $semicolonCount > $tabCount) {
                $reader->setDelimiter(';');
            } elseif ($tabCount > $commaCount && $tabCount > $semicolonCount) {
                $reader->setDelimiter("\t");
            } else {
                $reader->setDelimiter(',');
            }
        }

        $spreadsheet = $reader->load($path);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        if (empty($rows)) {
            return [];
        }

        $kodeAliases = ['kode_dosen', 'kode dosen', 'kode', 'kd_dosen', 'kd dosen', 'inisial', 'singkatan', 'code', 'initial'];
        $namaAliases = ['nama_dosen', 'nama dosen', 'nama', 'nama lengkap', 'nama lengkap dosen', 'dosen', 'name', 'lecturer'];

        $headerRowIndex = null;
        $kodeCol = null;
        $namaCol = null;

        $scanLimit = min(20, count($rows));
        for ($i = 0; $i < $scanLimit; $i++) {
            $row = $rows[$i] ?? [];
            $foundKode = null;
            $foundNama = null;
            foreach ($row as $colIdx => $cell) {
                $norm = strtolower(trim(preg_replace('/\s+/', ' ', (string) $cell)));
                if ($foundKode === null && in_array($norm, $kodeAliases, true)) {
                    $foundKode = $colIdx;
                } elseif ($foundNama === null && in_array($norm, $namaAliases, true)) {
                    $foundNama = $colIdx;
                }
            }
            if ($foundKode !== null && $foundNama !== null) {
                $headerRowIndex = $i;
                $kodeCol = $foundKode;
                $namaCol = $foundNama;
                break;
            }
        }

        if ($headerRowIndex === null) {
            $headerRowIndex = -1;
            $kodeCol = 0;
            $namaCol = 1;
        }

        $activeDosens = Dosen::where('is_active', true)->get(['id', 'inisial', 'nama']);
        $existingByCode = [];
        $existingByName = [];

        foreach ($activeDosens as $dosen) {
            $kodeKey = $this->normalizeKodeDosen($dosen->inisial);
            $namaKey = $this->normalizeNamaKey($dosen->nama);

            if ($kodeKey !== '' && ! isset($existingByCode[$kodeKey])) {
                $existingByCode[$kodeKey] = [
                    'id' => $dosen->id,
                    'nama_key' => $namaKey,
                ];
            }
            if ($namaKey !== '' && ! isset($existingByName[$namaKey])) {
                $existingByName[$namaKey] = [
                    'id' => $dosen->id,
                    'kode' => $kodeKey,
                ];
            }
        }

        $items = [];
        $seenCodes = [];
        $seenNames = [];

        for ($r = $headerRowIndex + 1; $r < count($rows); $r++) {
            $row = $rows[$r] ?? [];
            $kode = $this->normalizeKodeDosen((string) ($row[$kodeCol] ?? ''));
            $nama = $this->normalizeNamaDosen((string) ($row[$namaCol] ?? ''));
            $namaKey = mb_strtolower($nama);

            if ($kode === '' && $nama === '') {
                continue;
            }

            // Skip baris sub-header jika ada
            if (in_array(strtolower($kode), $kodeAliases, true) || in_array(strtolower($nama), $namaAliases, true)) {
                continue;
            }

            $status = 'baru';
            $reason = 'Data dosen baru akan ditambahkan.';

            // 1. Pertama cek Kode Dosen
            if ($kode !== '' && isset($seenCodes[$kode])) {
                $status = 'duplikat';
                $reason = 'Kode dosen duplikat di dalam file.';
            } elseif ($kode !== '' && isset($existingByCode[$kode])) {
                $existingRecord = $existingByCode[$kode];
                if ($namaKey !== '' && $existingRecord['nama_key'] === $namaKey) {
                    $status = 'duplikat';
                    $reason = 'Kode dan nama dosen sudah terdaftar.';
                } elseif ($namaKey !== '' && isset($existingByName[$namaKey]) && $existingByName[$namaKey]['id'] !== $existingRecord['id']) {
                    $status = 'duplikat';
                    $reason = 'Nama dosen sudah digunakan oleh kode dosen lain.';
                } else {
                    $status = 'update';
                    $reason = 'Kode dosen sudah ada; nama dosen akan diperbarui.';
                }
                // 2. Kedua cek Nama Dosen
            } elseif ($namaKey !== '' && (isset($seenNames[$namaKey]) || isset($existingByName[$namaKey]))) {
                $status = 'duplikat';
                $reason = 'Nama dosen sudah terdaftar (tidak dimasukkan lagi).';
            }

            if ($kode !== '') {
                $seenCodes[$kode] = true;
            }
            if ($namaKey !== '') {
                $seenNames[$namaKey] = true;
            }

            $items[] = [
                'inisial' => $kode,
                'nama' => $nama,
                'status' => $status,
                'reason' => $reason,
            ];
        }

        return $items;
    }

    protected function normalizeKodeDosen(?string $kode): string
    {
        return mb_substr(strtoupper(trim((string) $kode)), 0, 20);
    }

    protected function normalizeNamaDosen(?string $nama): string
    {
        $collapsed = trim((string) preg_replace('/\s+/', ' ', (string) $nama));

        return mb_substr($collapsed, 0, 100);
    }

    protected function normalizeNamaKey(?string $nama): string
    {
        return mb_strtolower($this->normalizeNamaDosen($nama));
    }

    protected function findActiveDosenByNormalizedName(string $namaKey, ?int $excludeId = null): ?Dosen
    {
        if ($namaKey === '') {
            return null;
        }

        $query = Dosen::where('is_active', true);
        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->get(['id', 'inisial', 'nama', 'is_active'])->first(
            fn (Dosen $dosen) => $this->normalizeNamaKey($dosen->nama) === $namaKey
        );
    }
}
