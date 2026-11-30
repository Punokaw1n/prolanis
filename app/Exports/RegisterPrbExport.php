<?php

namespace App\Exports;

use App\Models\RiwayatPengambilanObatPrb;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegisterPrbExport
{
    /**
     * @param  Collection<int, RiwayatPengambilanObatPrb>  $riwayatList
     */
    public static function download(Collection $riwayatList, string $periodeLabel, string $mode = 'harian'): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Register PRB');

        $sheet->setCellValue('A1', 'BUKU REGISTER & ABSENSI PASIEN PRB - PUSKESMAS KALIJUDAN');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->setCellValue('A2', 'Periode: '.$periodeLabel);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(10);

        $headers = [
            'No',
            'Tgl Diambil',
            'Nama Pasien',
            'No. HP',
            'Daftar Obat',
        ];
        $sheet->fromArray($headers, null, 'A4');

        $sheet->getStyle('A4:E4')->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '059669'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D1D5DB'],
                ],
            ],
        ]);

        $rowNum = 5;
        foreach ($riwayatList as $index => $riwayat) {
            $pasien = $riwayat->pasienPrb?->pasien;
            $tglDiambil = $riwayat->tanggal_diambil
                ? Carbon::parse($riwayat->tanggal_diambil)->format('d/m/Y')
                : '-';

            $daftarObat = $riwayat->obatPrb->map(function ($obat): string {
                $qty = $obat->jumlah_obat ? " [{$obat->jumlah_obat} butir]" : '';
                $signa = $obat->signa ? " ({$obat->signa})" : '';

                return "{$obat->nama_obat}{$signa}{$qty}";
            })->implode('; ');

            $sheet->setCellValue("A{$rowNum}", $index + 1);
            $sheet->setCellValue("B{$rowNum}", $tglDiambil);
            $sheet->setCellValue("C{$rowNum}", $pasien?->nama ?? '-');
            $sheet->setCellValueExplicit("D{$rowNum}", (string) ($pasien?->no_hp ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue("E{$rowNum}", $daftarObat !== '' ? $daftarObat : '-');

            $rowNum++;
        }

        if ($rowNum > 5) {
            $lastRow = $rowNum - 1;
            $sheet->getStyle("A5:E{$lastRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E5E7EB'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_TOP,
                ],
            ]);
            $sheet->getStyle("A5:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E5:E{$lastRow}")->getAlignment()->setWrapText(true);
        }

        $widths = [
            'A' => 6,
            'B' => 14,
            'C' => 30,
            'D' => 20,
            'E' => 48,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $filename = "register-prb-{$mode}-".now()->format('Y-m-d').'.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
