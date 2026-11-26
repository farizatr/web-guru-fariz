<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * File Excel kosong berisi judul kolom yang dibaca oleh SiswaImport.
 */
class SiswaTemplateExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings
{
    /**
     * @return array<int, array<int, string>>
     */
    public function array(): array
    {
        return [];
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ['nis', 'nama'];
    }

    /**
     * Kolom NIS diformat sebagai teks supaya angka 0 di depan tidak hilang.
     *
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return ['A2:A500' => NumberFormat::FORMAT_TEXT];
    }
}
