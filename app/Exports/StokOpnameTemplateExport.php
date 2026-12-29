<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Lembar hitung stok opname: one row per obat with an empty Stok Fisik to fill in. The headings are the ones
 * StokOpnameExcelMatcher recognises, so the filled file can be uploaded back as is.
 */
class StokOpnameTemplateExport implements FromArray, WithHeadings, WithColumnWidths
{
    protected $obats;

    /**
     * @param iterable $obats rows with id, nama, satuan
     */
    public function __construct($obats)
    {
        $this->obats = $obats;
    }

    public function headings(): array
    {
        return ['No', 'obat_id', 'Nama Obat', 'Satuan', 'Stok Fisik'];
    }

    /** Fixed: measuring every cell (auto size) took longer than writing the file. */
    public function columnWidths(): array
    {
        return ['A' => 6, 'B' => 9, 'C' => 55, 'D' => 12, 'E' => 14];
    }

    public function array(): array
    {
        $rows = [];
        foreach ($this->obats as $obat) {
            $rows[] = [count($rows) + 1, $obat->id, $obat->nama, $obat->satuan, ''];
        }

        return $rows;
    }
}
