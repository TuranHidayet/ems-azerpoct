<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class FinancialInvoiceExport implements FromArray, WithHeadings, WithStyles, WithEvents, ShouldAutoSize
{
    protected $invoice;
    protected $rows;

    public function __construct($invoice, $rows)
    {
        $this->invoice = $invoice;
        $this->rows = $rows;
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        // Burada yalnız əsas başlıqları qaytarırıq (yoxsa Excel “array to string” verir)
        return [
            'Xidmət',
            'Məbləğ (AZN)',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        return [
            1 => ['font' => ['bold' => true]]
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                // Üst hissəyə faktura məlumatlarını əlavə edirik
                $sheet = $event->sheet;

                $sheet->insertNewRowBefore(1, 4); // Əvvəlinə 4 boş sətir əlavə edir
                $sheet->setCellValue('A1', 'Hesab-Faktura:');
                $sheet->setCellValue('B1', $this->invoice->invoice_number);

                $sheet->setCellValue('A2', 'Müştəri:');
                $sheet->setCellValue('B2', $this->invoice->client_name);

                $sheet->setCellValue('A3', 'Dövür:');
                $sheet->setCellValue('B3', $this->invoice->period_start . ' - ' . $this->invoice->period_end);

                // Formatlama
                $sheet->getStyle('A1:A3')->getFont()->setBold(true);
                $sheet->getStyle('A5:B5')->getFont()->setBold(true);

                // Alt hissəyə cəmi əlavə edirik
                $lastRow = $sheet->getHighestRow() + 2;
                $sheet->setCellValue("A{$lastRow}", 'Cəmi:');
                $sheet->setCellValue("B{$lastRow}", number_format($this->invoice->total_with_vat, 2) . ' AZN');
                $sheet->getStyle("A{$lastRow}:B{$lastRow}")->getFont()->setBold(true);
            },
        ];
    }
}
