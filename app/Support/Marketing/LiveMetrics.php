<?php

namespace App\Support\Marketing;

use InvalidArgumentException;

/**
 * The figures of a live broadcast, named and ordered like TikTok's own LIVE report, so they can be copied from top to bottom.
 * Percentages are typed as shown: TikTok divides them by a number it does not show on that screen.
 */
final class LiveMetrics
{
    /** key => [label, type (rp|int|persen|detik), only for live selling, calculated] */
    public const KOLOM = [
        'gmv' => ['Perolehan GMV', 'rp', true, false],
        'produk_terjual' => ['Produk terjual di LIVE', 'int', true, false],
        'penonton' => ['Penonton', 'int', false, false],
        'impresi' => ['Impresi', 'int', false, false],
        'tayangan' => ['Tayangan', 'int', false, false],
        'gmv_per_jam' => ['GMV per jam', 'rp', true, true],
        'impresi_per_jam' => ['Impresi per jam', 'int', false, true],
        'gpm' => ['GPM Sesi LIVE', 'rp', true, true],
        'durasi_tonton' => ['Durasi menonton rata-rata per tayangan', 'detik', false, false],
        'persen_komentar' => ['Persentase komentar', 'persen', false, false],
        'rasio_follower' => ['Rasio Follower', 'persen', false, false],
        'rasio_ketuk_pratinjau' => ['Rasio ketuk tayang (lewat pratinjau LIVE)', 'persen', false, false],
        'rasio_ketuk' => ['Rasio ketuk tayang', 'persen', false, true],
        'ctr' => ['CTR LIVE', 'persen', true, false],
        'persen_pesanan' => ['Persentase pesanan (pesanan SKU)', 'persen', true, false],
        'persen_dibagikan' => ['Jumlah konten dibagikan', 'persen', false, false],
        'rasio_like' => ['Rasio Like', 'persen', false, false],
        'tayangan_1m' => ['Tayangan >1 mnt', 'int', false, false],
    ];

    /** Platform => what must be filled in. Shopee and Instagram show other figures, so only the viewers are sure to be there. */
    public const PLATFORM = [
        'TikTok' => ['gmv', 'produk_terjual', 'penonton', 'impresi', 'tayangan'],
        'Shopee' => ['penonton'],
        'Instagram' => ['penonton'],
    ];

    /** Platforms without selling during the live. */
    public const TANPA_JUALAN = ['Instagram'];

    /** Largest value per type that fits its column. */
    private const MAKS = ['rp' => 999_999_999_999, 'int' => 4_000_000_000, 'persen' => 99_999_999, 'detik' => 86_400];

    /** @return string[] */
    public static function wajib(string $platform): array
    {
        return self::PLATFORM[$platform] ?? [];
    }

    /** Every figure this platform has. @return string[] */
    public static function kolom(string $platform): array
    {
        $jual = !in_array($platform, self::TANPA_JUALAN, true);

        return array_keys(array_filter(self::KOLOM, fn ($k) => $jual || !$k[2]));
    }

    /** The figures typed in for this platform. @return string[] */
    public static function isian(string $platform): array
    {
        return array_values(array_filter(self::kolom($platform), fn ($k) => !self::KOLOM[$k][3]));
    }

    /**
     * A figure as copied from the app ("1.250", "998,51%", "1m 20s"); null when empty.
     * Shortened figures ("1,2K") are refused: reading them as 12 would spoil the report unnoticed.
     */
    public static function baca(string $type, ?string $typed): int|float|null
    {
        $t = trim((string) $typed);
        if ($t === '') {
            return null;
        }
        $nilai = match ($type) {
            'rp', 'int' => self::bulat($type === 'rp' ? trim(preg_replace('/^rp\.?/i', '', $t)) : $t),
            'persen' => self::persen(trim(rtrim($t, '%'))),
            'detik' => self::detik($t),
        };
        if ($nilai > self::MAKS[$type]) {
            throw new InvalidArgumentException('angkanya terlalu besar.');
        }

        return $nilai;
    }

    private static function bulat(string $t): int
    {
        if (!preg_match('/^(\d{1,15}|\d{1,3}(\.\d{3})+|\d{1,3}(,\d{3})+)$/', $t)) {
            throw new InvalidArgumentException('tulis angka lengkap tanpa singkatan, mis. 1250.');
        }

        return (int) str_replace(['.', ','], '', $t);
    }

    private static function persen(string $t): float
    {
        if (str_contains($t, ',')) {
            $t = str_replace(',', '.', str_replace('.', '', $t));
        }
        if (!preg_match('/^\d{1,9}(\.\d+)?$/', $t)) {
            throw new InvalidArgumentException('tulis persentase seperti di aplikasi, mis. 27,48.');
        }

        return round((float) $t, 2);
    }

    private static function detik(string $t): int
    {
        if (preg_match('/^(\d+):([0-5]\d)$/', $t, $m)) {
            return $m[1] * 60 + (int) $m[2];
        }
        if (!preg_match('/^(?:(\d+)\s*(?:m|mnt|menit|min)\.?)?\s*(?:(\d+)\s*(?:s|d|dtk|detik)?\.?)?$/i', $t, $m) || $t === '') {
            throw new InvalidArgumentException('tulis dalam detik, mis. 13 atau 1m 20s.');
        }

        return (int) ($m[1] ?? 0) * 60 + (int) ($m[2] ?? 0);
    }

    /** The row with TikTok's calculated figures; one stays null when what it is made of is missing. */
    public static function hitung(array $r, int $menit): array
    {
        $bagi = fn ($a, $b, float $kali, int $desimal) => isset($a, $b) && $b > 0 ? round($a / $b * $kali, $desimal) : null;
        $gmv = $r['gmv'] ?? null;
        $impresi = $r['impresi'] ?? null;
        $tayangan = $r['tayangan'] ?? null;

        return [
            'gmv_per_jam' => $bagi($gmv, $menit, 60, 0),
            'impresi_per_jam' => $bagi($impresi, $menit, 60, 0),
            'gpm' => $bagi($gmv, $tayangan, 1000, 0),
            'rasio_ketuk' => $bagi($tayangan, $impresi, 100, 2),
        ] + $r;
    }

    /**
     * Change in % of each figure against the average of the earlier lives; only figures where that says something.
     *
     * @param array<int, array<string, mixed>> $sebelum
     * @return array<string, float>
     */
    public static function banding(array $ini, array $sebelum): array
    {
        $out = [];
        foreach (array_keys(self::KOLOM) as $k) {
            $lama = array_filter(array_column($sebelum, $k), fn ($v) => $v !== null);
            $rata = $lama ? array_sum($lama) / count($lama) : 0;
            if (isset($ini[$k]) && $rata > 0) {
                $out[$k] = round(($ini[$k] - $rata) / $rata * 100, 2);
            }
        }

        return $out;
    }

    /**
     * Totals of result rows (one per platform of a session). A live on two platforms is one session: its hours count once.
     *
     * @param array<int, array<string, mixed>> $rows with session_id, menit, gmv, produk_terjual, penonton
     */
    public static function ringkas(array $rows): array
    {
        $jumlah = function (string $k) use ($rows) {
            $v = array_filter(array_column($rows, $k), fn ($x) => $x !== null);

            return $v ? array_sum($v) : null;
        };
        $sesi = array_column($rows, 'menit', 'session_id');
        $jualan = array_column(array_filter($rows, fn ($r) => $r['gmv'] !== null), 'menit', 'session_id');
        $gmv = $jumlah('gmv');
        $produk = $jumlah('produk_terjual');
        $penonton = (int) $jumlah('penonton');

        return [
            'sesi' => count($sesi),
            'menit' => array_sum($sesi),
            'gmv' => $gmv === null ? null : (float) $gmv,
            'produk_terjual' => $produk === null ? null : (int) $produk,
            'penonton' => $penonton,
            'gmv_per_jam' => $gmv !== null && array_sum($jualan) > 0 ? round($gmv / array_sum($jualan) * 60) : null,
            'penonton_per_sesi' => $sesi ? (int) round($penonton / count($sesi)) : null,
        ];
    }

    /** ringkas() per host / platform / time of day, highest GMV first, then most viewers per live. */
    public static function per(array $rows, string $key): array
    {
        $grup = [];
        foreach ($rows as $r) {
            $grup[$r[$key]][] = $r;
        }
        $out = [];
        foreach ($grup as $nama => $isi) {
            $out[] = ['nama' => (string) $nama] + self::ringkas($isi);
        }
        usort($out, fn ($a, $b) => [$b['gmv'] ?? 0, $b['penonton_per_sesi']] <=> [$a['gmv'] ?? 0, $a['penonton_per_sesi']]);

        return $out;
    }

    /**
     * ringkas() of each month next to the month before it. While the last month is still running only the same days of the month
     * before count, up to day $sampai (null: the last month is complete).
     *
     * @param array<int, array<string, mixed>> $rows also of the month before the first one
     * @param string[] $bulan Y-m, ascending
     */
    public static function perBulan(array $rows, array $bulan, ?int $sampai): array
    {
        $grup = [];
        foreach ($rows as $r) {
            $grup[substr($r['mulai'], 0, 7)][] = $r;
        }

        return array_map(function (string $b) use ($grup, $bulan, $sampai) {
            $berjalan = $sampai !== null && $b === end($bulan);
            $lalu = $grup[date('Y-m', strtotime($b . '-01 -1 month'))] ?? [];
            if ($berjalan) {
                $lalu = array_values(array_filter($lalu, fn ($r) => (int) substr($r['mulai'], 8, 2) <= $sampai));
            }

            return ['bulan' => $b, 'berjalan' => $berjalan] + self::ringkas($grup[$b] ?? []) + ['sebelum' => self::ringkas($lalu)];
        }, $bulan);
    }

    /** One line per live, its platforms added up. */
    public static function perSesi(array $rows): array
    {
        $grup = [];
        foreach ($rows as $r) {
            $grup[$r['session_id']][] = $r;
        }

        return array_values(array_map(fn ($isi) => array_intersect_key($isi[0], array_flip(['session_id', 'mulai', 'selesai', 'host', 'topik', 'brand']))
            + ['platforms' => array_column($isi, 'platform')] + self::ringkas($isi), $grup));
    }

    /**
     * Averages per live for each weekday (1 = Monday) and part of the day that had one; sales only over the lives that sell.
     * The night runs to 05.00, so a live after midnight counts for the day before.
     */
    public static function perWaktu(array $rows): array
    {
        $grup = [];
        foreach ($rows as $r) {
            $grup[(int) date('N', strtotime($r['mulai'] . ' -5 hours')) . '|' . self::jamTayang((int) substr($r['mulai'], 11, 2))][] = $r;
        }
        ksort($grup);
        $out = [];
        foreach ($grup as $kunci => $isi) {
            [$hari, $jam] = explode('|', $kunci);
            $sesi = self::perSesi($isi);
            $rata = function (string $k) use ($sesi) {
                $v = array_filter(array_column($sesi, $k), fn ($x) => $x !== null);

                return $v ? round(array_sum($v) / count($v), 1) : null;
            };
            $out[] = ['hari' => (int) $hari, 'jam' => $jam, 'gmv' => $rata('gmv'), 'penonton' => $rata('penonton'), 'produk_terjual' => $rata('produk_terjual')]
                + self::ringkas($isi);
        }

        return $out;
    }

    /** Part of the day in which a live started. */
    public static function jamTayang(int $jam): string
    {
        return match (true) {
            $jam >= 5 && $jam < 11 => 'Pagi (05–11)',
            $jam >= 11 && $jam < 15 => 'Siang (11–15)',
            $jam >= 15 && $jam < 18 => 'Sore (15–18)',
            default => 'Malam (18–05)',
        };
    }
}
