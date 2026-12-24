<?php

namespace App\Support\Marketing;

use App\Http\Controllers\Marketing\ContentPlanController;
use App\Models\Marketing\ProgramLink;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Business unit (brand value, e.g. "Belova Skin") of an event or promo, so the tabs of Timeline & Program share one unit filter.
 * An item without a unit counts for every unit.
 */
class ItemUnit
{
    /** @return Collection<string, string> klinik name (erm_klinik.nama, lower case) => unit */
    public static function byKlinik(): Collection
    {
        static $map;

        return $map ??= collect(ContentPlanController::brandOptions())->mapWithKeys(fn ($b) => [mb_strtolower($b['title']) => $b['value']]);
    }

    public static function ofKlinik(?string $nama): ?string
    {
        return $nama ? (self::byKlinik()[mb_strtolower($nama)] ?? null) : null;
    }

    /**
     * A promo has no klinik of its own: it takes the unit of its campaign, else of its events when they all share one.
     *
     * @return array<int, string> promo id => unit, only for promos that have one
     */
    public static function ofPromos(): array
    {
        $units = DB::table('marketing_event_promos as ep')
            ->join('marketing_event as e', 'e.id', '=', 'ep.event_id')
            ->join('erm_klinik as k', 'k.id', '=', 'e.klinik_id')
            ->get(['ep.promo_id', 'k.nama'])
            ->groupBy('promo_id')
            ->map(fn ($rows) => $rows->map(fn ($r) => self::ofKlinik($r->nama))->filter()->unique()->values())
            ->filter(fn ($u) => $u->count() === 1)
            ->map(fn ($u) => $u->first())
            ->all();

        if (CampaignUsage::ready()) {
            $units = ProgramLink::with('campaign.program:id,brand')->where('linkable_type', 'promo')->get()
                ->filter(fn ($l) => $l->campaign?->program?->brand)
                ->mapWithKeys(fn ($l) => [(int) $l->linkable_id => $l->campaign->program->brand])
                ->all() + $units;
        }

        return $units;
    }
}
