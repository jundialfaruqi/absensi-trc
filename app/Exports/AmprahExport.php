<?php

namespace App\Exports;

use App\Models\Amprah;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AmprahExport implements FromArray, WithColumnFormatting, WithColumnWidths, WithEvents, WithHeadings, WithStyles, WithTitle
{
    public function __construct(protected Amprah $amprah)
    {
        $this->amprah->loadMissing('items');
    }

    public function title(): string
    {
        return 'Amprah';
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama',
            'Jabatan',
            'OPD',
            'Bulan',
            'Harga Satuan',
            'Jumlah',
            'Pajak',
            'Jumlah Pajak',
            'Total',
            'TTD',
        ];
    }

    public function array(): array
    {
        $rows = [];
        $items = $this->amprah->items;

        foreach ($items as $index => $item) {
            $excelRow = $index + 2;

            $rows[] = [
                $index + 1,
                $item->nama,
                $item->jabatan ?: '-',
                $item->opd_nama ?: '-',
                (int) $item->bulan_count,
                (float) $item->harga_satuan,
                "=E{$excelRow}*F{$excelRow}",
                ((float) $item->pajak_persen) / 100,
                "=G{$excelRow}*H{$excelRow}",
                "=G{$excelRow}-I{$excelRow}",
                '',
            ];
        }

        if ($items->isNotEmpty()) {
            $lastDataRow = $items->count() + 1;
            $rows[] = [
                'TOTAL',
                '',
                '',
                '',
                '',
                '',
                "=SUM(G2:G{$lastDataRow})",
                '',
                "=SUM(I2:I{$lastDataRow})",
                "=SUM(J2:J{$lastDataRow})",
                '',
            ];
        }

        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 28,
            'C' => 20,
            'D' => 14,
            'E' => 12,
            'F' => 18,
            'G' => 20,
            'H' => 10,
            'I' => 20,
            'J' => 20,
            'K' => 16,
        ];
    }

    public function columnFormats(): array
    {
        $pajakFormat = fmod((float) $this->amprah->pajak_persen, 1.0) === 0.0 ? '0%' : '0.##%';

        return [
            'E' => '0" Bulan"',
            'F' => '"Rp "#,##0',
            'G' => '"Rp "#,##0',
            'H' => $pajakFormat,
            'I' => '"Rp "#,##0',
            'J' => '"Rp "#,##0',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FFF3F4F6'],
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $itemCount = $this->amprah->items->count();
                $highestRow = $itemCount > 0 ? $itemCount + 2 : 1;

                $sheet->getStyle("A1:K{$highestRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FFD1D5DB'],
                        ],
                    ],
                ]);

                $sheet->getStyle("A1:A{$highestRow}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->getRowDimension(1)->setRowHeight(24);

                for ($row = 2; $row <= $itemCount + 1; $row++) {
                    $sheet->getRowDimension($row)->setRowHeight(26);
                }

                if ($itemCount > 0) {
                    $totalRow = $itemCount + 2;
                    $sheet->mergeCells("A{$totalRow}:F{$totalRow}");
                    $sheet->getRowDimension($totalRow)->setRowHeight(24);
                    $sheet->getStyle("A{$totalRow}:K{$totalRow}")->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['argb' => 'FFF9FAFB'],
                        ],
                    ]);
                    $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
            },
        ];
    }
}
