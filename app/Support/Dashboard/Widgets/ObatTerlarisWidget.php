<?php

namespace App\Support\Dashboard\Widgets;

/**
 * Best-selling obat & produk per clinic, split by erm_obat.kategori (Revenue::obatJenisSql): Obat (incl.
 * racikan), Produk, Lainnya (Bhp, Lainnya, empty, or no linked obat).
 */
class ObatTerlarisWidget extends BestSellerWidget
{
    protected function sections(): array
    {
        return [
            ['category' => 'obat', 'label' => 'Obat & produk', 'limit' => 5, 'empty' => 'Belum ada obat terjual.', 'jenis' => [
                'obat' => ['label' => 'Obat'],
                'produk' => ['label' => 'Produk'],
                'lainnya' => ['label' => 'Lainnya', 'limit' => 3],
            ]],
        ];
    }
}
