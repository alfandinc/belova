<?php

namespace App\Support;

/**
 * Tanda vital in the asesmen perawat. Two kinds of limits:
 *  - BATAS: impossible values (typing errors), refused for every age;
 *  - normalUntukUsia(): what is normal at that age. Outside it only shows a note, it never stops the save,
 *    because a sick patient's real value is exactly what has to be recorded.
 */
class TandaVital
{
    public const BATAS = [
        'nadi' => [30, 250],
        'rr' => [8, 100],
        'suhu' => [30, 43],
        'sistolik' => [50, 260],
        'diastolik' => [20, 160],
    ];

    /** [max age in years (exclusive), label, nadi, rr] while awake and at rest */
    private const NORMAL = [
        [1, 'bayi < 1 tahun', [100, 180], [30, 60]],
        [3, '1-2 tahun', [95, 140], [22, 40]],
        [6, '3-5 tahun', [80, 120], [20, 30]],
        [12, '6-11 tahun', [75, 120], [18, 25]],
        [18, '12-17 tahun', [60, 100], [12, 20]],
        [PHP_INT_MAX, 'dewasa', [60, 100], [12, 20]],
    ];

    /** Normal ranges for the notes on the form; null when the age is unknown. Tekanan darah only for adults. */
    public static function normalUntukUsia(?int $tahun): ?array
    {
        if ($tahun === null) {
            return null;
        }
        foreach (self::NORMAL as [$sampai, $label, $nadi, $rr]) {
            if ($tahun < $sampai) {
                return [
                    'label' => $label,
                    'nadi' => $nadi,
                    'rr' => $rr,
                    'suhu' => [36, 37.5],
                    'sistolik' => $tahun >= 18 ? [90, 139] : null,
                    'diastolik' => $tahun >= 18 ? [60, 89] : null,
                ];
            }
        }

        return null;
    }

    /** Validation rules of td / nadi / rr / suhu; required for adults, optional below that. */
    public static function rules(bool $wajib): array
    {
        $awal = $wajib ? 'required' : 'nullable';
        $antara = fn (string $k) => 'between:' . implode(',', self::BATAS[$k]);

        return [
            'td' => [$awal, 'regex:/^\d{2,3}\/\d{2,3}$/', function ($attribute, $value, $fail) {
                if (!preg_match('/^(\d{2,3})\/(\d{2,3})$/', (string) $value, $m)) {
                    return; // the regex rule reports it
                }
                [$sMin, $sMax] = self::BATAS['sistolik'];
                [$dMin, $dMax] = self::BATAS['diastolik'];
                if ($m[1] < $sMin || $m[1] > $sMax || $m[2] < $dMin || $m[2] > $dMax || (int) $m[1] <= (int) $m[2]) {
                    $fail("Tekanan darah {$value} tidak mungkin. Isi sistolik/diastolik, mis. 120/80 (sistolik {$sMin}-{$sMax}, diastolik {$dMin}-{$dMax}).");
                }
            }],
            'nadi' => [$awal, 'integer', $antara('nadi')],
            'rr' => [$awal, 'integer', $antara('rr')],
            'suhu' => [$awal, 'numeric', $antara('suhu')],
        ];
    }

    public static function messages(): array
    {
        $antara = fn (string $nama, string $k) => "{$nama} harus antara " . self::BATAS[$k][0] . ' dan ' . self::BATAS[$k][1] . '. Periksa lagi angkanya.';

        return [
            'td.required' => 'Tekanan darah wajib diisi.',
            'nadi.required' => 'Nadi wajib diisi.',
            'rr.required' => 'Respirasi wajib diisi.',
            'suhu.required' => 'Suhu wajib diisi.',
            'td.regex' => 'Tekanan darah diisi sistolik/diastolik, mis. 120/80.',
            'nadi.between' => $antara('Nadi', 'nadi'),
            'rr.between' => $antara('Respirasi', 'rr'),
            'suhu.between' => $antara('Suhu', 'suhu'),
        ];
    }
}
