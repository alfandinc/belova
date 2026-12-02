<?php

namespace App\Support\Dashboard\Widgets;

/** Best-selling tindakan per clinic, split into medis / vaksin / slimming by the Paket flags. Lab has its own widget. */
class TindakanTerlarisWidget extends BestSellerWidget
{
    protected function sections(): array
    {
        return [
            ['category' => 'tindakan', 'label' => 'Tindakan', 'limit' => 5, 'empty' => 'Belum ada tindakan terjual.', 'jenis' => [
                'medis' => ['label' => 'Tindakan medis'],
                'vaksin' => ['label' => 'Vaksin', 'limit' => 3],
                'slimming' => ['label' => 'Slimming', 'limit' => 3],
            ]],
        ];
    }
}
