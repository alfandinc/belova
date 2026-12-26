<?php

namespace App\Exports\Marketing;

use App\Support\Marketing\LiveMetrics;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Live report of a month: every live per platform, then the totals per host, time of day and platform. */
class LiveExport implements WithMultipleSheets
{
    public function __construct(private array $laporan)
    {
    }

    public function sheets(): array
    {
        $satuan = ['persen' => ' (%)', 'detik' => ' (detik)', 'rp' => ' (Rp)', 'int' => ''];
        $kolom = collect(LiveMetrics::KOLOM);
        $sesi = collect($this->laporan['data'])->map(fn ($r) => array_merge(
            [substr($r['mulai'], 0, 10), substr($r['mulai'], 11), substr($r['selesai'], 11), round($r['menit'] / 60, 2), $r['brand'], $r['platform'], $r['host'], $r['topik'], $r['campaign']['nama'] ?? null],
            $kolom->keys()->map(fn ($k) => $r[$k])->all(),
        ))->all();
        $grup = fn (array $rows) => array_map(fn ($r) => [
            $r['nama'], $r['sesi'], round($r['menit'] / 60, 2), $r['penonton'], $r['penonton_per_sesi'], $r['produk_terjual'], $r['gmv'], $r['gmv_per_jam'],
        ], $rows);
        $kepala = ['Jumlah live', 'Jam live', 'Penonton', 'Penonton per live', 'Produk terjual', 'GMV (Rp)', 'GMV per jam (Rp)'];

        return [
            $this->sheet('Live', array_merge(['Tanggal', 'Mulai', 'Selesai', 'Durasi (jam)', 'Unit', 'Platform', 'Host', 'Topik', 'Campaign'],
                $kolom->map(fn ($k) => $k[0] . $satuan[$k[1]])->values()->all()), $sesi),
            $this->sheet('Per host', array_merge(['Host'], $kepala), $grup($this->laporan['per_host'])),
            $this->sheet('Per jam tayang', array_merge(['Jam tayang'], $kepala), $grup($this->laporan['per_jam'])),
            $this->sheet('Per platform', array_merge(['Platform'], $kepala), $grup($this->laporan['per_platform'])),
        ];
    }

    /** Strict null comparison keeps a real 0 apart from an empty figure. */
    private function sheet(string $title, array $headings, array $rows)
    {
        return new class($title, $headings, $rows) implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStrictNullComparison {
            public function __construct(private string $title, private array $headings, private array $rows)
            {
            }

            public function array(): array
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return $this->headings;
            }

            public function title(): string
            {
                return $this->title;
            }
        };
    }
}
