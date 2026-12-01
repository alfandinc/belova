<?php

namespace App\Imports\ERM;

use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Reads the update-harga template (MasterFakturTemplateExport) with Excel::toCollection;
 * keys are the heading slugs (harga_per_satuan_baru, ...). Processing is in MasterFakturUpdateController.
 */
class MasterFakturHargaImport implements WithHeadingRow, WithCalculatedFormulas
{
}
