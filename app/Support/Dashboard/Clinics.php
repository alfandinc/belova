<?php

namespace App\Support\Dashboard;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The clinics as the dashboard shows them: short name, logo and a fixed color per clinic (the same hues as
 * the login page / sidebar accent: Premiere blue, Skin pink, Dental green). Widgets show each clinic in its
 * own section (x-dash.clinic) instead of mixing clinics in one number. Colors are CSS variables with a
 * dark-theme value in dashboard/partials/widget_styles.
 */
class Clinics
{
    /** keyword in erm_klinik.nama => short name + color token, in display order */
    private const KNOWN = [
        'premiere' => ['short' => 'Premiere', 'color' => 'var(--dw-klinik-premiere)'],
        'skin' => ['short' => 'Skin', 'color' => 'var(--dw-klinik-skin)'],
        'dental' => ['short' => 'Dental', 'color' => 'var(--dw-klinik-dental)'],
    ];

    private static ?Collection $all = null;

    /** id => (object) [id, nama, short, color, logo (url|null)], ordered Premiere, Skin, Dental, then others. */
    public static function all(): Collection
    {
        // Color set on Admin Panel > Klinik Setting wins; guarded because production's schema can lag behind
        $hasColor = Schema::hasColumn('erm_klinik', 'color');

        return self::$all ??= DB::table('erm_klinik')->orderBy('id')->get(array_merge(['id', 'nama', 'logo'], $hasColor ? ['color'] : []))
            ->map(function ($klinik) {
                $keyword = self::keyword($klinik->nama);
                // Only a plain hex code goes into the inline style
                $setting = preg_match('/^#[0-9a-f]{6}$/i', trim((string) ($klinik->color ?? ''))) ? trim($klinik->color) : null;

                return (object) [
                    'id' => (int) $klinik->id,
                    'nama' => $klinik->nama,
                    'short' => $keyword ? self::KNOWN[$keyword]['short'] : $klinik->nama,
                    'color' => $setting ?? ($keyword ? self::KNOWN[$keyword]['color'] : Fmt::OTHER),
                    // Text on a solid header in that color: white or dark, whichever contrasts more
                    'ink' => $setting ? self::inkOn($setting) : '#ffffff',
                    'logo' => $klinik->logo ? asset('storage/' . $klinik->logo) : null,
                    'rank' => $keyword ? array_search($keyword, array_keys(self::KNOWN)) : 99,
                ];
            })
            ->sortBy('rank')
            ->keyBy('id');
    }

    /** Pseudo clinic for rows without a clinic (e.g. direct sales), shown after the real clinics. */
    public static function none(): object
    {
        return (object) ['id' => null, 'nama' => 'Tanpa klinik', 'short' => 'Tanpa klinik', 'color' => Fmt::OTHER, 'ink' => '#1e293b', 'logo' => null];
    }

    /** '#ffffff' or a dark ink for text on $hex, by WCAG contrast. */
    private static function inkOn(string $hex): string
    {
        $dark = '#1e293b';
        $channel = function (string $h): float {
            $c = hexdec($h) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };
        $lum = fn (string $hex) => 0.2126 * $channel(substr($hex, 1, 2)) + 0.7152 * $channel(substr($hex, 3, 2)) + 0.0722 * $channel(substr($hex, 5, 2));
        $bg = $lum($hex);

        $onWhite = 1.05 / ($bg + 0.05);
        $onDark = ($bg + 0.05) / ($lum($dark) + 0.05);

        return $onWhite >= $onDark ? '#ffffff' : $dark;
    }

    /** The clinic of an id ('' / null / unknown => none()). */
    public static function find(int|string|null $id): object
    {
        return ($id !== null && $id !== '') ? (self::all()->get((int) $id) ?? self::none()) : self::none();
    }

    /**
     * One entry per clinic for x-dash.clinic sections: ['klinik' => clinic] + $build($rowsOfThatClinic, $klinik).
     * $rows: rows with a klinik_id property. Every clinic is listed (also without rows, so the sections
     * keep their place) unless $onlyWithData; rows without a known clinic form a last "Tanpa klinik" section.
     */
    public static function sections(iterable $rows, callable $build, bool $onlyWithData = false): array
    {
        $groups = collect($rows)->groupBy(fn ($r) => self::find($r->klinik_id ?? null)->id ?? 'none');

        $sections = self::all()
            ->when($onlyWithData, fn ($all) => $all->filter(fn ($k) => $groups->has($k->id)))
            ->map(fn ($k) => ['klinik' => $k] + $build($groups->get($k->id, collect()), $k))
            ->values();

        if ($groups->has('none')) {
            $sections->push(['klinik' => self::none()] + $build($groups->get('none'), self::none()));
        }

        return $sections->all();
    }

    public static function color(int|string|null $id): string
    {
        return self::find($id)->color;
    }

    private static function keyword(string $nama): ?string
    {
        $nama = strtolower($nama);
        foreach (array_keys(self::KNOWN) as $keyword) {
            if (str_contains($nama, $keyword)) {
                return $keyword;
            }
        }

        return null;
    }
}
