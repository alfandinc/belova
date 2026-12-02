<?php

namespace App\Support\Dashboard;

use Carbon\Carbon;

/** Age groups of the dashboard (Statistik Pasien, item analysis): one definition so every table agrees. */
class Usia
{
    /** [label, min, max] in whole years; max null = and older */
    public const BUCKETS = [
        ['< 18', 0, 17],
        ['18–24', 18, 24],
        ['25–34', 25, 34],
        ['35–44', 35, 44],
        ['45–54', 45, 54],
        ['55+', 55, null],
    ];

    public const UNKNOWN = 'Tanpa tgl lahir';

    /** Whole years at $ref (Carbon 3 returns fractions; 24.9 stays in "18–24"), null when unknown or invalid. */
    public static function age(?string $tanggalLahir, Carbon $ref): ?int
    {
        if (!$tanggalLahir) {
            return null;
        }

        try {
            $age = (int) floor(Carbon::parse($tanggalLahir)->diffInYears($ref));

            return $age >= 0 && $age < 130 ? $age : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Label of the age group, or UNKNOWN */
    public static function bucket(?string $tanggalLahir, Carbon $ref): string
    {
        $age = self::age($tanggalLahir, $ref);
        if ($age === null) {
            return self::UNKNOWN;
        }

        foreach (self::BUCKETS as [$label, $min, $max]) {
            if ($age >= $min && ($max === null || $age <= $max)) {
                return $label;
            }
        }

        return self::UNKNOWN;
    }

    /** Every label in display order, the unknown group last */
    public static function labels(): array
    {
        return array_merge(array_column(self::BUCKETS, 0), [self::UNKNOWN]);
    }

    /** "P" / "Perempuan" / "female" → Perempuan, "L" / … → Laki-laki, else Tidak diketahui */
    public static function gender(?string $gender): string
    {
        return match (strtolower(trim((string) $gender))) {
            'l', 'male', 'laki-laki', 'lakilaki' => 'Laki-laki',
            'p', 'female', 'perempuan' => 'Perempuan',
            default => 'Tidak diketahui',
        };
    }
}
