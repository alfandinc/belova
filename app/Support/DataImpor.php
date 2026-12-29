<?php

namespace App\Support;

/**
 * The asesmen perawat and asesmen saraf imported from the old system (June 2025) were written one group of columns
 * off: in the asesmen perawat the tensi is in 'kesadaran', the nadi in 'td', the RR in 'nadi', the suhu in 'rr' and the
 * berat badan in 'tb'; in the asesmen saraf everything from 'kepala' to 'hsl' is rotated. The rows are left as they are;
 * whatever prints them reads them through here.
 */
class DataImpor
{
    /** asesmen saraf: real field => column it was imported into */
    private const SARAF = [
        'keadaan_umum' => 'kepala', 'td' => 'leher', 'n' => 'thorax', 'r' => 'abdomen', 's' => 'genitalia',
        'e' => 'ext_atas', 'm' => 'ext_bawah', 'v' => 'keadaan_umum', 'hsl' => 'td',
        'kepala' => 'n', 'leher' => 'r', 'thorax' => 's', 'abdomen' => 'e', 'genitalia' => 'm', 'ext_atas' => 'v', 'ext_bawah' => 'hsl',
    ];

    /** Tanda vital of an asesmen perawat: td, nadi, rr, suhu, tb, bb (null = not filled) */
    public static function vitalPerawat($asesmen): array
    {
        $kosong = array_fill_keys(['td', 'nadi', 'rr', 'suhu', 'tb', 'bb'], null);
        if (!$asesmen) {
            return $kosong;
        }
        // Every asesmen perawat made in this app has its user_id
        if ($asesmen->user_id !== null || str_contains((string) $asesmen->td, '/')) {
            return array_merge($kosong, $asesmen->only(array_keys($kosong)));
        }

        // Only what can really be that measurement: some old rows are mixed up further
        $angka = function ($nilai, float $min, float $max) {
            $nilai = str_replace(',', '.', trim((string) $nilai));

            return is_numeric($nilai) && $nilai >= $min && $nilai <= $max ? $nilai : null;
        };
        $td = str_replace(' ', '', (string) $asesmen->kesadaran);

        return array_merge($kosong, [
            'td' => preg_match('/^\d{2,3}\/\d{2,3}$/', $td) ? $td : null,
            'nadi' => $angka($asesmen->td, ...TandaVital::BATAS['nadi']),
            'rr' => $angka($asesmen->nadi, 8, 60),
            'suhu' => $angka($asesmen->rr, 33, 43),
            'bb' => $angka($asesmen->tb, 2, 300),
        ]);
    }

    /** The general fields of an asesmen dokter (keadaan umum, tanda vital, GCS, organs), put right for an imported asesmen saraf */
    public static function pemeriksaanDokter($asesmen): array
    {
        if (!$asesmen) {
            return [];
        }
        $nilai = collect(array_keys(self::SARAF))->mapWithKeys(fn ($f) => [$f => $asesmen->$f])->all();
        if ($asesmen instanceof \App\Models\ERM\AsesmenSaraf && self::sarafBergeser($asesmen)) {
            $nilai = array_map(fn ($kolom) => $asesmen->$kolom, self::SARAF);
        }

        return $nilai;
    }

    /** An imported asesmen saraf: the tensi is in 'leher' */
    public static function sarafBergeser($asesmen): bool
    {
        return (bool) preg_match('/^\s*\d{2,3}\s*\/\s*\d{2,3}/', (string) $asesmen->leher);
    }
}
