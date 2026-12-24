<?php

namespace App\Support\Marketing;

use App\Models\Marketing\Campaign;
use App\Models\Marketing\Program;
use Carbon\Carbon;

/**
 * What a realisasi is counted over: the clinic, the period (capped at today) and the event / promo /
 * konten items in play. One scope per program, per campaign or per single item of a campaign.
 */
final class RealisasiScope
{
    public function __construct(
        public string $brand,
        public ?int $klinikId,
        public Carbon $from,
        public Carbon $to,
        public array $promoIds = [],
        public array $eventIds = [],
        public array $kontenIds = [],
        public ?string $itemType = null,   // set when the scope is one item of a campaign
    ) {
    }

    /** False while the period has not started yet. */
    public function started(): bool
    {
        return !$this->from->gt(Carbon::today());
    }

    private static function make(string $brand, Carbon $start, Carbon $end, $links, ?string $itemType = null): self
    {
        $ids = fn (string $type) => $links->where('linkable_type', $type)->pluck('linkable_id')->map(fn ($v) => (int) $v)->values()->all();

        return new self(
            $brand,
            ProgramRealisasi::klinikId($brand),
            $start->copy()->startOfDay(),
            Carbon::today()->min($end->copy()->startOfDay()),
            $ids('promo'),
            $ids('event'),
            $ids('konten'),
            $itemType,
        );
    }

    public static function forProgram(Program $p): self
    {
        $p->loadMissing('links.campaign:id,status');
        // items of cancelled / rejected campaigns no longer count for the program
        $links = $p->links->filter(fn ($l) => !$l->campaign_id || ($l->campaign && $l->campaign->isAktif()));

        return self::make($p->brand, $p->tanggal_mulai, $p->tanggal_selesai, $links);
    }

    /** One item of a campaign; a promo counts only while both the campaign and the promo run. */
    public static function forItem(Campaign $c, string $type, int $id): self
    {
        $c->loadMissing('program');
        $start = $c->tanggal_mulai->copy();
        $end = $c->tanggal_selesai->copy();
        if ($type === 'promo' && ($promo = \App\Models\Marketing\Promo::find($id))) {
            if ($promo->start_date) {
                $start = $start->max(Carbon::parse($promo->start_date));
            }
            if ($promo->end_date) {
                $end = $end->min(Carbon::parse($promo->end_date));
            }
        }

        return self::make($c->program->brand, $start, $end, collect([(object) ['linkable_type' => $type, 'linkable_id' => $id]]), $type);
    }
}
