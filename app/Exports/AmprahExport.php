<?php

namespace App\Exports;

use App\Models\Amprah;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class AmprahExport implements FromArray, WithColumnWidths, WithEvents, WithTitle
{
    public function __construct(protected Amprah $amprah)
    {
        $this->amprah->loadMissing('items');
    }

    public function title(): string
    {
        return 'Amprah';
    }

    public function array(): array
    {
        $rows = [];

        // Row 1: Top spacer
        $rows[] = [''];

        // Row 2: Title
        $rows[] = [strtoupper($this->amprah->judul ?: 'AMPRA HONORARIUM NARASUMBER')];

        // Row 3: Spacer
        $rows[] = [''];

        // Rows 4-8: Metadata block (starts in Col C after A:B merged label)
        $bulanText = trim((string) $this->amprah->bulan_label);
        if ($bulanText === '' && $this->amprah->start_month && $this->amprah->end_month) {
            $startId = $this->amprah->start_month->copy()->locale('id');
            $endId = $this->amprah->end_month->copy()->locale('id');
            $bulanText = $this->amprah->start_month->isSameMonth($this->amprah->end_month)
                ? strtoupper($startId->translatedFormat('F'))
                : ($this->amprah->start_month->year === $this->amprah->end_month->year
                    ? strtoupper($startId->translatedFormat('F').' - '.$endId->translatedFormat('F'))
                    : strtoupper($startId->translatedFormat('F Y').' - '.$endId->translatedFormat('F Y')));
        }

        $rows[] = ['KEGIATAN', '', ': '.($this->amprah->kegiatan ?: '-')];
        $rows[] = ['SUBKEGIATAN', '', ': '.($this->amprah->sub_kegiatan ?: '-')];
        $rows[] = ['NO. REKENING BELANJA', '', ': '.($this->amprah->no_rekening_belanja ?: '-')];
        $rows[] = ['ACARA', '', ': '.($this->amprah->acara ?: '-')];
        $rows[] = ['BULAN', '', ': '.($bulanText ?: '-')];

        // Row 9: Spacer
        $rows[] = [''];

        // Row 10: Table headings
        $rows[] = [
            'No.',
            'NAMA',
            '',
            'JABATAN DALAM TIM',
            'INSTANSI',
            'SATUAN',
            'KEGIATAN',
            '',
            'JUMLAH',
            'PPH',
            '',
            'JUMLAH',
            'JUMLAH YANG DIBAYARKAN',
            'TANDA TANGAN',
            '',
        ];

        // Row 11: Column number row
        $rows[] = [
            '1',
            '2',
            '',
            '3',
            '4',
            '5',
            '6',
            '',
            '7',
            '8',
            '',
            '9',
            '10',
            '11',
            '',
        ];

        // Rows 12+: Personnel items (exclude zero-amount personnel)
        $items = $this->amprah->printableItems();
        foreach ($items as $index => $item) {
            $no = $index + 1;
            $r = 12 + $index;
            $signatureText = "{$no} .....................";

            $rows[] = [
                $no,
                $item->nama,
                '',
                $item->jabatan ?: '-',
                $item->opd_nama ?: '-',
                (float) $item->harga_satuan,
                (int) $item->bulan_count,
                'bln',
                "=F{$r}*G{$r}",
                (float) $item->pajak_persen,
                '%',
                "=I{$r}*J{$r}/100",
                "=I{$r}-L{$r}",
                $no % 2 === 1 ? $signatureText : '',
                $no % 2 === 0 ? $signatureText : '',
            ];
        }

        // Total row
        if ($items->isNotEmpty()) {
            $lastDataRow = 11 + $items->count();
            $rows[] = [
                'TOTAL',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                "=SUM(I12:I{$lastDataRow})",
                '',
                '',
                "=SUM(L12:L{$lastDataRow})",
                "=SUM(M12:M{$lastDataRow})",
                '',
                '',
            ];
        }

        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 20,
            'C' => 14,
            'D' => 20,
            'E' => 16,
            'F' => 16,
            'G' => 7,
            'H' => 7,
            'I' => 18,
            'J' => 6,
            'K' => 5,
            'L' => 17,
            'M' => 20,
            'N' => 18,
            'O' => 18,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $itemCount = $this->amprah->printableItems()->count();
                $lastDataRow = 11 + $itemCount;
                $highestRow = $itemCount > 0 ? $lastDataRow + 1 : 11;

                // Title & metadata merges
                $sheet->mergeCells('A2:O2');
                foreach (range(4, 8) as $metaRow) {
                    $sheet->mergeCells("A{$metaRow}:B{$metaRow}");
                    $sheet->mergeCells("C{$metaRow}:O{$metaRow}");
                }

                // Table heading merges (rows 10 & 11)
                foreach ([10, 11] as $hdrRow) {
                    $sheet->mergeCells("B{$hdrRow}:C{$hdrRow}");
                    $sheet->mergeCells("G{$hdrRow}:H{$hdrRow}");
                    $sheet->mergeCells("J{$hdrRow}:K{$hdrRow}");
                    $sheet->mergeCells("N{$hdrRow}:O{$hdrRow}");
                }

                // Title styling (row 2)
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(8);
                $sheet->getRowDimension(2)->setRowHeight(22);
                $sheet->getRowDimension(3)->setRowHeight(8);
                $sheet->getRowDimension(9)->setRowHeight(10);

                // Metadata rows styling (rows 4-8)
                $sheet->getStyle('A4:O8')->applyFromArray([
                    'font' => ['size' => 10],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A4:B8')->getFont()->setBold(false);
                foreach (range(4, 8) as $metaRow) {
                    $sheet->getRowDimension($metaRow)->setRowHeight(18);
                }

                // Header rows styling (rows 10-11)
                $sheet->getStyle('A10:O11')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFD1D5DB'],
                    ],
                ]);
                $sheet->getRowDimension(10)->setRowHeight(32);
                $sheet->getRowDimension(11)->setRowHeight(18);

                // Table borders (rows 10..highestRow)
                $sheet->getStyle("A10:O{$highestRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FF000000'],
                        ],
                    ],
                ]);

                if ($itemCount > 0) {
                    $pajakNumFormat = fmod((float) $this->amprah->pajak_persen, 1.0) === 0.0 ? '0' : '0.##';

                    for ($row = 12; $row <= $lastDataRow; $row++) {
                        $sheet->mergeCells("B{$row}:C{$row}");
                        $sheet->getRowDimension($row)->setRowHeight(30);
                    }

                    $sheet->getStyle("A12:M{$lastDataRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle("A12:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("B12:C{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("D12:E{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F12:F{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("G12:H{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("I12:I{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("J12:K{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("L12:M{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    // Signature columns bottom-left aligned
                    $sheet->getStyle("N12:O{$lastDataRow}")->applyFromArray([
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_LEFT,
                            'vertical' => Alignment::VERTICAL_BOTTOM,
                        ],
                    ]);

                    // Number formats
                    $sheet->getStyle("F12:F{$lastDataRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
                    $sheet->getStyle("G12:G{$lastDataRow}")->getNumberFormat()->setFormatCode('0');
                    $sheet->getStyle("I12:I{$lastDataRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
                    $sheet->getStyle("J12:J{$lastDataRow}")->getNumberFormat()->setFormatCode($pajakNumFormat);
                    $sheet->getStyle("L12:M{$lastDataRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');

                    // Total row
                    $totalRow = $highestRow;
                    $sheet->mergeCells("A{$totalRow}:H{$totalRow}");
                    $sheet->mergeCells("J{$totalRow}:K{$totalRow}");
                    $sheet->mergeCells("N{$totalRow}:O{$totalRow}");
                    $sheet->getRowDimension($totalRow)->setRowHeight(22);

                    $sheet->getStyle("A{$totalRow}:O{$totalRow}")->applyFromArray([
                        'font' => ['bold' => true],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['argb' => 'FFF3F4F6'],
                        ],
                    ]);
                    $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("I{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("L{$totalRow}:M{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("I{$totalRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
                    $sheet->getStyle("L{$totalRow}:M{$totalRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
                }
            },
        ];
    }
}
