<?php

namespace App\Support\Marketing;

/**
 * Closing summary of a program / campaign: target vs capaian and anggaran vs terpakai as plain text,
 * shown read-only in the "Tulis evaluasi" window so the team writes the evaluasi next to the numbers.
 */
class Closing
{
    /**
     * @param array<int, array{nama:string, target:?float, realisasi:?float, persen:?int, satuan:?string}> $targets
     */
    public static function ringkasan(array $targets, float $anggaran, ?float $terpakai, string $judul = 'Target vs capaian:'): string
    {
        $lines = [];
        if ($targets) {
            $lines[] = $judul;
            foreach ($targets as $t) {
                $satuan = trim((string) ($t['satuan'] ?? ''));
                $rp = strcasecmp($satuan, 'Rp') === 0;
                $fmt = fn ($n) => ($rp ? 'Rp ' : '') . self::num($n);
                $target = $fmt($t['target'] ?? null) . ($satuan !== '' && !$rp ? ' ' . $satuan : '');
                if ($t['realisasi'] === null) {
                    $lines[] = '- ' . $t['nama'] . ': belum ada data (target ' . $target . ')';
                    continue;
                }
                $lines[] = '- ' . $t['nama'] . ': ' . $fmt($t['realisasi']) . ' dari ' . $target
                    . ($t['persen'] !== null ? ' (' . $t['persen'] . '%)' : '');
            }
        }
        $budget = 'Anggaran Rp ' . self::num($anggaran) . ', ';
        if ($terpakai === null) {
            $budget .= 'terpakai belum dicatat';
        } else {
            $budget .= 'terpakai Rp ' . self::num($terpakai) . ($anggaran > 0 ? ' (' . (int) round($terpakai / $anggaran * 100) . '%)' : '');
        }
        $lines[] = $budget;

        return implode("\n", $lines);
    }

    private const PEMISAH = "\n\nCatatan tim:\n";

    /** Evaluasi as stored when a program / campaign is closed: the dated figures, then what the team wrote. */
    public static function gabung(string $ringkasan, string $catatan, string $tanggal): string
    {
        return 'Ringkasan per ' . $tanggal . "\n" . trim($ringkasan) . self::PEMISAH . trim($catatan);
    }

    /**
     * The two parts of a stored evaluasi. Text written before the program was closed (or in older rows) is all catatan.
     *
     * @return array{ringkasan: ?string, catatan: string}
     */
    public static function pisah(?string $evaluasi): array
    {
        $evaluasi = str_replace("\r\n", "\n", (string) $evaluasi);
        $at = str_starts_with($evaluasi, 'Ringkasan per ') ? strpos($evaluasi, self::PEMISAH) : false;

        return $at === false
            ? ['ringkasan' => null, 'catatan' => trim($evaluasi)]
            : ['ringkasan' => substr($evaluasi, 0, $at), 'catatan' => trim(substr($evaluasi, $at + strlen(self::PEMISAH)))];
    }

    /** New catatan in place of the old one; the figures saved at closing stay as they were. */
    public static function gantiCatatan(?string $evaluasi, string $catatan): string
    {
        $ringkasan = self::pisah($evaluasi)['ringkasan'];

        return $ringkasan === null ? trim($catatan) : $ringkasan . self::PEMISAH . trim($catatan);
    }

    private static function num($n): string
    {
        if ($n === null) {
            return '–';
        }
        $n = round((float) $n, 2);

        return number_format($n, abs($n) >= 1000 || floor($n) == $n ? 0 : 2, ',', '.');
    }
}
