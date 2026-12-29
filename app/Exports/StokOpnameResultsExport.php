<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithMapping;

class StokOpnameResultsExport implements FromCollection, WithHeadings, WithMapping, WithColumnWidths
{
    protected $stokOpnameId;

    public function __construct($stokOpnameId)
    {
        $this->stokOpnameId = $stokOpnameId;
    }

    protected $netTemuan = [];

    public function collection()
    {
        $items = DB::table('erm_stok_opname_items as i')
            ->leftJoin('erm_obat as o', 'o.id', '=', 'i.obat_id')
            ->where('i.stok_opname_id', $this->stokOpnameId)
            ->orderBy('i.obat_id')
            ->orderBy('i.id')
            ->get([
                'i.id', 'i.batch_name', 'i.expiration_date', 'i.stok_sistem', 'i.stok_fisik', 'i.notes', 'o.nama', 'o.kode_obat',
            ]);

        // Net temuan per item (computed, stored selisih of old records may be stale)
        $this->netTemuan = \App\Models\ERM\StokOpnameTemuan::netPerItem('stok_opname_id', [$this->stokOpnameId]);

        return $items;
    }

    public function map($item): array
    {
        // sisa belum terjelaskan = (fisik - sistem) + net temuan; net temuan is the negative of the
        // explained part. Signs: + = fisik lebih, - = fisik kurang.
        // Not counted yet (stok_fisik NULL): no selisih to show
        if ($item->stok_fisik === null) {
            return [
                $item->nama ?? '-',
                $item->kode_obat ?? '',
                $item->batch_name ?? '',
                $item->expiration_date ?? '',
                $item->stok_sistem ?? 0,
                'Belum dihitung',
                '',
                '',
                '',
                $item->notes ?? '',
            ];
        }

        $selisih = (float) $item->stok_fisik - (float) $item->stok_sistem;
        $sisa = $selisih + (float) ($this->netTemuan[$item->id] ?? 0);

        return [
            $item->nama ?? '-',
            $item->kode_obat ?? '',
            $item->batch_name ?? '',
            $item->expiration_date ?? '',
            $item->stok_sistem ?? 0,
            $item->stok_fisik ?? 0,
            $selisih,
            $selisih - $sisa,
            $sisa,
            $item->notes ?? '',
        ];
    }

    /** Fixed: measuring every cell (auto size) took longer than writing the file. */
    public function columnWidths(): array
    {
        return ['A' => 55, 'B' => 14, 'C' => 24, 'D' => 14, 'E' => 13, 'F' => 15, 'G' => 23, 'H' => 20, 'I' => 24, 'J' => 40];
    }

    public function headings(): array
    {
        return [
            'Nama Obat',
            'Kode Obat',
            'Batch',
            'Tanggal ED',
            'Stok Sistem',
            'Stok Fisik',
            'Selisih (Fisik - Sistem)',
            'Terjelaskan Temuan',
            'Sisa Belum Terjelaskan',
            'Catatan',
        ];
    }
}
