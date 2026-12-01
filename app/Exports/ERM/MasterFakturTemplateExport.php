<?php

namespace App\Exports\ERM;

use App\Models\ERM\MasterFaktur;
use App\Models\ERM\Obat;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template for "Upload Excel" update harga: every Master Pembelian row of one pemasok with the current price,
 * and empty "Baru" columns to fill. Read back by MasterFakturUpdateController::uploadPreview (heading slugs).
 */
class MasterFakturTemplateExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize
{
    public function __construct(protected int $pemasokId)
    {
    }

    public function headings(): array
    {
        return [
            'ID', 'Kode Obat', 'Nama Obat', 'Satuan', 'Isi per Box',
            'Harga per Satuan Lama', 'Diskon Lama', 'Tipe Diskon Lama',
            'Harga per Satuan Baru', 'Harga per Box Baru', 'Diskon Baru', 'Tipe Diskon Baru', 'Isi per Box Baru',
        ];
    }

    public function array(): array
    {
        return MasterFaktur::with(['obat' => fn ($q) => $q->withInactive()])
            ->where('pemasok_id', $this->pemasokId)
            ->get()
            ->sortBy(fn ($mf) => $mf->obat->nama ?? '')
            ->map(fn ($mf) => [
                $mf->id,
                $mf->obat->kode_obat ?? '',
                $mf->obat->nama ?? '',
                $mf->obat->satuan_stok ?? '',
                (int) $mf->qty_per_box,
                (float) $mf->harga,
                (float) $mf->diskon,
                $mf->diskon_type === 'percent' ? 'persen' : 'nominal',
                null, null, null, null, null,
            ])
            ->values()
            ->all();
    }

    public function styles(Worksheet $sheet)
    {
        $last = $sheet->getHighestRow();
        $sheet->freezePane('D2');
        $sheet->getStyle('A1:M1')->getFont()->setBold(true);
        // Grey = info (do not edit), yellow = fill in
        $sheet->getStyle('A1:H' . $last)->getFill()->setFillType('solid')->getStartColor()->setARGB('FFF1F3F5');
        $sheet->getStyle('I1:M' . $last)->getFill()->setFillType('solid')->getStartColor()->setARGB('FFFFF3CD');
        $sheet->getStyle('F2:F' . $last)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('I2:J' . $last)->getNumberFormat()->setFormatCode('#,##0.00');

        $note = $last + 2;
        $sheet->setCellValue('A' . $note, 'Petunjuk: isi kolom kuning saja. Harga tanpa PPN ' . Obat::PPN_PERCENT . '% (kecuali dicentang "sudah termasuk PPN" saat upload). '
            . 'Isi Harga per Satuan Baru ATAU Harga per Box Baru. Kolom kosong = tidak berubah. Tipe diskon: persen / nominal. '
            . 'Obat baru boleh ditambah di baris kosong (isi Kode Obat atau Nama Obat), kolom ID dikosongkan. Baris petunjuk ini diabaikan saat upload.');
        $sheet->getStyle('A' . $note)->getFont()->setItalic(true);

        return [];
    }
}
