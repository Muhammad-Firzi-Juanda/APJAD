<?php

namespace App\Services;

use App\Models\SavedSchedule;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ScheduleExportService
{
    public const HEADERS = [
        'No',
        'Semester',
        'Hari',
        'Jam',
        'Kode MK',
        'Nama Mata Kuliah',
        'Kelas',
        'SKS',
        'Kapasitas',
        'Kategori / Prodi',
        'Ruangan',
        'Dosen Ketua',
        'Tim Anggota Dosen',
        'Tipe',
    ];

    private const HARI_ORDER = [
        'Senin' => 1,
        'Selasa' => 2,
        'Rabu' => 3,
        'Kamis' => 4,
        'Jumat' => 5,
        'Sabtu' => 6,
    ];

    public function buildFilename(SavedSchedule $savedSchedule, string $extension): string
    {
        $slug = Str::slug((string) ($savedSchedule->title ?: 'jadwal-kuliah')) ?: 'jadwal-kuliah';
        $stamp = ($savedSchedule->created_at ?? now())->format('Ymd_His');

        return "{$slug}_{$stamp}.{$extension}";
    }

    public function exportToXlsx(SavedSchedule $savedSchedule): string
    {
        $spreadsheet = new Spreadsheet;
        $items = $this->sortSnapshotItems($savedSchedule->snapshot_items);

        $mainSheet = $spreadsheet->getActiveSheet();
        $this->populateWorksheet($mainSheet, 'Semua Jadwal', $savedSchedule, $items);

        $groupedBySemester = [];
        foreach ($items as $item) {
            $smt = (int) ($item['semester'] ?? 1);
            $groupedBySemester[$smt][] = $item;
        }
        ksort($groupedBySemester);

        if (count($groupedBySemester) > 1) {
            foreach ($groupedBySemester as $smt => $smtItems) {
                $sheetTitle = $this->sanitizeSheetTitle("Semester {$smt}");
                $sheet = $spreadsheet->createSheet();
                $this->populateWorksheet($sheet, $sheetTitle, $savedSchedule, $smtItems, "Semester {$smt}");
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        $path = tempnam(sys_get_temp_dir(), 'apjad_jadwal_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    public function exportToCsv(SavedSchedule $savedSchedule): string
    {
        $items = $this->sortSnapshotItems($savedSchedule->snapshot_items);
        $path = tempnam(sys_get_temp_dir(), 'apjad_jadwal_csv_').'.csv';

        $handle = fopen($path, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Gagal membuat file CSV sementara.');
        }

        // UTF-8 BOM agar Excel langsung membaca karakter UTF-8 dengan benar
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::HEADERS);

        foreach ($items as $idx => $item) {
            fputcsv($handle, $this->formatItemRow($idx + 1, $item));
        }

        fclose($handle);

        return $path;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function sortSnapshotItems(array $items): array
    {
        usort($items, function (array $a, array $b): int {
            $smtCmp = ((int) ($a['semester'] ?? 0)) <=> ((int) ($b['semester'] ?? 0));
            if ($smtCmp !== 0) {
                return $smtCmp;
            }

            $hariA = self::HARI_ORDER[$a['hari'] ?? ''] ?? 99;
            $hariB = self::HARI_ORDER[$b['hari'] ?? ''] ?? 99;
            if ($hariA !== $hariB) {
                return $hariA <=> $hariB;
            }

            $jamCmp = strcmp((string) ($a['jam_mulai'] ?? '99:99'), (string) ($b['jam_mulai'] ?? '99:99'));
            if ($jamCmp !== 0) {
                return $jamCmp;
            }

            $kodeCmp = strcmp((string) ($a['kode_mk'] ?? ''), (string) ($b['kode_mk'] ?? ''));
            if ($kodeCmp !== 0) {
                return $kodeCmp;
            }

            return strcmp((string) ($a['kelas'] ?? ''), (string) ($b['kelas'] ?? ''));
        });

        return $items;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function populateWorksheet(
        Worksheet $sheet,
        string $sheetTitle,
        SavedSchedule $savedSchedule,
        array $items,
        ?string $subtitleContext = null
    ): void {
        $sheet->setTitle($this->sanitizeSheetTitle($sheetTitle));

        $titleText = (string) ($savedSchedule->title ?: 'Arsip Jadwal Kuliah');
        if ($subtitleContext !== null) {
            $titleText .= " — {$subtitleContext}";
        }

        $sheet->setCellValue('A1', $titleText);
        $sheet->mergeCells('A1:N1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => '0F172A'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $savedAt = ($savedSchedule->created_at ?? now())->format('d M Y, H:i');
        $itemCount = count($items);
        $itemManual = count(array_filter($items, fn (array $i) => ! empty($i['is_manual'])));
        $itemAuto = $itemCount - $itemManual;
        $itemSks = array_sum(array_map(fn (array $i) => (int) ($i['sks'] ?? 0), $items));

        $metaParts = array_filter([
            $savedSchedule->periode_label ? "Periode: {$savedSchedule->periode_label}" : null,
            $savedSchedule->scope_label ? "Cakupan: {$savedSchedule->scope_label}" : null,
            "Disimpan: {$savedAt} ({$savedSchedule->saved_by_name})",
            "Total: {$itemCount} Jadwal ({$itemManual} Manual, {$itemAuto} Otomatis) • {$itemSks} SKS",
        ]);
        $sheet->setCellValue('A2', implode(' | ', $metaParts));
        $sheet->mergeCells('A2:N2');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => [
                'size' => 10,
                'color' => ['rgb' => '475569'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $headerRow = 3;
        if (! empty($savedSchedule->notes)) {
            $sheet->setCellValue('A3', 'Catatan: '.trim((string) $savedSchedule->notes));
            $sheet->mergeCells('A3:N3');
            $sheet->getStyle('A3')->applyFromArray([
                'font' => [
                    'italic' => true,
                    'size' => 10,
                    'color' => ['rgb' => '334155'],
                ],
            ]);
            $sheet->getRowDimension(3)->setRowHeight(18);
            $headerRow = 4;
        }

        $sheet->fromArray([self::HEADERS], null, "A{$headerRow}");
        $sheet->getStyle("A{$headerRow}:N{$headerRow}")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 10,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0860BE'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);

        $dataStartRow = $headerRow + 1;
        $currentRow = $dataStartRow;

        foreach ($items as $idx => $item) {
            $rowValues = $this->formatItemRow($idx + 1, $item);
            $sheet->fromArray([$rowValues], null, "A{$currentRow}");

            $rowStyle = [
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
            ];

            if ($idx % 2 === 1) {
                $rowStyle['fill'] = [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F8FAFC'],
                ];
            }

            $sheet->getStyle("A{$currentRow}:N{$currentRow}")->applyFromArray($rowStyle);
            $sheet->getStyle("A{$currentRow}:B{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G{$currentRow}:I{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("N{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $currentRow++;
        }

        if ($currentRow === $dataStartRow) {
            $sheet->setCellValue("A{$dataStartRow}", 'Tidak ada data jadwal pada arsip ini.');
            $sheet->mergeCells("A{$dataStartRow}:N{$dataStartRow}");
            $sheet->getStyle("A{$dataStartRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    /**
     * @param  array<string, mixed>  $item
     * @return list<int|string>
     */
    private function formatItemRow(int $no, array $item): array
    {
        $anggota = array_values(array_filter([
            $item['dosen_anggota_1'] ?? null,
            $item['dosen_anggota_2'] ?? null,
            $item['dosen_anggota_3'] ?? null,
        ], fn ($v) => is_string($v) && trim($v) !== ''));

        $kategoriParts = array_values(array_filter([
            $item['kategori'] ?? null,
            ! empty($item['prodi_quota_summary'])
                ? $item['prodi_quota_summary']
                : (! empty($item['prodi']) && ($item['prodi'] !== ($item['kategori'] ?? null)) ? $item['prodi'] : null),
        ]));

        return [
            $no,
            'Semester '.($item['semester'] ?? '-'),
            (string) ($item['hari'] ?? '-'),
            (string) ($item['waktu'] ?? (($item['jam_mulai'] ?? '').' - '.($item['jam_selesai'] ?? ''))),
            (string) ($item['kode_mk'] ?? '-'),
            (string) ($item['nama_mk'] ?? '-'),
            (string) ($item['kelas'] ?? 'A'),
            (int) ($item['sks'] ?? 0),
            (int) ($item['kapasitas'] ?? 40),
            ! empty($kategoriParts) ? implode(' — ', $kategoriParts) : '-',
            (string) ($item['ruangan'] ?? '-'),
            (string) ($item['dosen_ketua'] ?? '-'),
            ! empty($anggota) ? implode(', ', $anggota) : '-',
            ! empty($item['is_manual']) ? 'Input Manual' : 'Otomatis',
        ];
    }

    private function sanitizeSheetTitle(string $title): string
    {
        $clean = str_replace(['\\', '/', '?', '*', '[', ']', ':'], '-', trim($title));
        if ($clean === '') {
            $clean = 'Jadwal';
        }

        return mb_substr($clean, 0, 31);
    }
}
