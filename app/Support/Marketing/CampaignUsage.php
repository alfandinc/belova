<?php

namespace App\Support\Marketing;

use App\Models\Marketing\Program;
use App\Models\Marketing\ProgramLink;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Which campaign an event / promo belongs to, for the modules that own them (Events, Promo). */
class CampaignUsage
{
    /** The table comes with a migration: until it has run, those modules keep working without campaign names. */
    public static function ready(): bool
    {
        static $ready;

        return $ready ??= Schema::hasTable('marketing_program_links') && Schema::hasColumn('marketing_program_links', 'campaign_id');
    }

    /**
     * @return array<int, array{nama:string, status:string, url:?string}> keyed by item id; url only for who may open Program Kerja
     */
    public static function names(string $type, iterable $ids): array
    {
        $ids = collect($ids)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty() || !self::ready()) {
            return [];
        }
        $viewer = Program::isViewer(Auth::user());

        return ProgramLink::with('campaign:id,nama,status')->where('linkable_type', $type)->whereIn('linkable_id', $ids)->get()
            ->filter(fn ($l) => $l->campaign)
            ->mapWithKeys(fn ($l) => [(int) $l->linkable_id => [
                'nama' => $l->campaign->nama,
                'status' => $l->campaign->status,
                'url' => $viewer ? url('/marketing/program/' . $l->program_id . '/campaign/' . $l->campaign_id) : null,
            ]])->all();
    }

    /** Why the item may not be deleted, or null. A closed campaign and recorded spending are kept as they were. */
    public static function deleteBlocker(string $type, int $id): ?string
    {
        $link = self::link($type, $id);
        if (!$link || !$link->campaign) {
            return null;
        }
        $label = ProgramLink::TYPE_LABEL[$type];
        if ($link->campaign->status === 'selesai') {
            return $label . ' ini bagian dari campaign "' . $link->campaign->nama . '" yang sudah selesai, jadi tidak bisa dihapus.';
        }
        if ($link->campaign->kebutuhan()->where('linkable_type', $type)->where('linkable_id', $id)->whereNotNull('realisasi')->exists()) {
            return $label . ' ini punya biaya terpakai di campaign "' . $link->campaign->nama . '", jadi tidak bisa dihapus.';
        }

        return null;
    }

    /** Take a deleted item out of its campaign, with its measures and planned costs. */
    public static function release(string $type, int $id, string $nama): void
    {
        $link = self::link($type, $id);
        if (!$link) {
            return;
        }
        DB::transaction(function () use ($link, $type, $id, $nama) {
            if ($c = $link->campaign) {
                $c->targets()->where('linkable_type', $type)->where('linkable_id', $id)->delete();
                $c->kebutuhan()->where('linkable_type', $type)->where('linkable_id', $id)->delete();
                $c->logStatus('lepas_item', null, null, ProgramLink::TYPE_LABEL[$type] . ' dihapus: ' . $nama);
            }
            $link->delete();
        });
    }

    private static function link(string $type, int $id): ?ProgramLink
    {
        return self::ready() ? ProgramLink::with('campaign')->where('linkable_type', $type)->where('linkable_id', $id)->first() : null;
    }
}
