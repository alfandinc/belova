<?php

namespace App\Console\Commands;

use App\Models\Akuntansi\Cek;
use App\Services\Akuntansi\Otomatis\ProsesService;
use Illuminate\Console\Command;

class ProsesAkuntansi extends Command
{
    protected $signature = 'akuntansi:proses {--coba : Hanya laporkan, tidak menulis apa pun}';

    protected $description = 'Cocokkan pembukuan dengan semua transaksi: buat jurnal yang terlewat dan perbarui Perlu Dicek';

    public function handle(ProsesService $proses): int
    {
        if (!Cek::siap()) {
            $this->error('Tabel akuntansi tahap 2 belum ada. Jalankan migration dulu.');

            return self::FAILURE;
        }
        $r = $proses->semua((bool) $this->option('coba'));
        $this->info(($this->option('coba') ? 'COBA, tidak ada yang ditulis. ' : '') . "Diperiksa {$r['diperiksa']}, jurnal " . ($this->option('coba') ? 'yang akan ' : '') . "dibuat {$r['dibuat']}, dibalik {$r['dibalik']}, gagal {$r['gagal']}.");
        foreach (array_slice($r['masalah'], 0, 200) as $m) {
            $this->line('- ' . $m);
        }
        if (count($r['masalah']) > 200) {
            $this->line('... dan ' . (count($r['masalah']) - 200) . ' lainnya.');
        }

        return $r['gagal'] ? self::FAILURE : self::SUCCESS;
    }
}
