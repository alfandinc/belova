<?php

namespace App\Support\Dashboard\Widgets;

/** Most requested lab examinations per clinic (MCU is billed as lab, so it shows here too). */
class LabTerlarisWidget extends BestSellerWidget
{
    protected function sections(): array
    {
        return [
            ['category' => 'lab', 'label' => 'Lab', 'limit' => 10, 'empty' => 'Belum ada pemeriksaan lab.'],
        ];
    }
}
