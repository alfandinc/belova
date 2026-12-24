<?php

namespace App\Support\Marketing;

use App\Http\Controllers\EventsController;
use App\Models\ERM\Obat;
use App\Models\ERM\ResepFarmasi;
use App\Models\ERM\RiwayatTindakan;
use App\Models\ERM\Tindakan;
use App\Models\Marketing\Campaign;
use App\Models\Marketing\MarketingEvent;
use App\Models\Marketing\Promo;
use App\Models\Marketing\PromoVoucher;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the events and promos of a campaign brought in, from paid invoices.
 * Event: every invoice of its patients. Promo: the invoice lines it discounted (finance_invoice_items.promo_id);
 * invoices from before that was recorded are estimated from the promo's items.
 */
class CampaignHasil
{
    /** Line amount after its share of the invoice discount, the promo's own part of what was paid. */
    private const BERSIH = 'it.final_amount * (1 - COALESCE(i.discount, 0) / COALESCE(NULLIF(i.subtotal, 0), 1))';

    /**
     * @return array{omset: float, transaksi: int, perkiraan: bool, items: array<string, array{omset: float, transaksi: int, perkiraan: bool}>}
     */
    public static function of(Campaign $c): array
    {
        $c->loadMissing('links', 'program');
        $items = [];
        $eventInvoices = collect();
        $promoLines = collect();
        $perkiraan = false;

        $links = $c->links->groupBy('linkable_type');
        foreach (MarketingEvent::whereIn('id', $links->get('event', collect())->pluck('linkable_id'))->get() as $event) {
            $rows = self::eventInvoices($event);
            $items['event|' . $event->id] = ['omset' => (float) $rows->sum('omset'), 'transaksi' => $rows->count(), 'perkiraan' => false];
            $eventInvoices = $eventInvoices->union($rows->keyBy('id'));
        }
        foreach ($links->get('promo', collect()) as $link) {
            $id = (int) $link->linkable_id;
            $scope = RealisasiScope::forItem($c, 'promo', $id);
            if (!$scope->klinikId || !$scope->started()) {
                continue;
            }
            [$q, $kira] = self::promoLines($scope->klinikId, [$id], $scope->from, $scope->to);
            $rows = $q->get(['it.id', 'i.id as invoice_id', DB::raw(self::omsetSql() . ' as omset')]);
            $kira = $kira && $rows->isNotEmpty();
            $items['promo|' . $id] = ['omset' => (float) $rows->sum('omset'), 'transaksi' => $rows->unique('invoice_id')->count(), 'perkiraan' => $kira];
            $perkiraan = $perkiraan || $kira;
            $promoLines = $promoLines->union($rows->keyBy('id'));
        }

        // a promo used at the campaign's own event is already in that event's invoice: count it once
        $lain = $promoLines->reject(fn ($r) => $eventInvoices->has($r->invoice_id));

        return [
            'omset' => (float) $eventInvoices->sum('omset') + (float) $lain->sum('omset'),
            'transaksi' => $eventInvoices->count() + $lain->unique('invoice_id')->count(),
            'perkiraan' => $perkiraan,
            'items' => $items,
        ];
    }

    /** Paid invoices of the event's patients: id, omset (after retur). */
    public static function eventInvoices(MarketingEvent $event)
    {
        return DB::table('finance_invoices')->where('status', 'paid')
            ->whereIn('visitation_id', app(EventsController::class)->eventVisitsQuery($event)->select('id'))
            ->get(['id', DB::raw('GREATEST(0, total_amount - COALESCE(retur_amount, 0)) as omset')]);
    }

    /**
     * Paid invoice lines (it) sold with these promos, with their invoice (i).
     *
     * @return array{0: Builder, 1: bool} the query, and whether part of the period can only be estimated
     */
    public static function promoLines(int $klinikId, array $promoIds, Carbon $from, Carbon $to): array
    {
        $q = ProgramRealisasi::paidInvoices($klinikId, $from, $to)->join('finance_invoice_items as it', 'it.invoice_id', '=', 'i.id');
        $sejak = self::tercatatSejak();
        $items = collect();
        if (!$sejak || $from->lt($sejak)) {
            // codes did not exist back then, so only automatic promos can have older sales
            $auto = Promo::whereIn('id', $promoIds)->when(PromoVoucher::ready(), fn ($w) => $w->where('cara_pakai', '!=', 'kode'))->pluck('id');
            $items = DB::table('marketing_promo_items')->whereIn('promo_id', $auto)->get(['item_type', 'item_id']);
        }
        $ids = fn (string $type) => $items->where('item_type', $type)->pluck('item_id')->map(fn ($v) => (int) $v)->unique()->values()->all();
        [$tindakan, $obat] = [$ids('tindakan'), $ids('obat')];

        if ($tindakan || $obat) {
            $q->leftJoin('erm_riwayat_tindakan as rt', fn ($j) => $j->on('rt.id', '=', 'it.billable_id')->where('it.billable_type', RiwayatTindakan::class))
                ->leftJoin('erm_resepfarmasi as rf', fn ($j) => $j->on('rf.id', '=', 'it.billable_id')->where('it.billable_type', ResepFarmasi::class));
        }
        $q->where(function ($w) use ($promoIds, $sejak, $tindakan, $obat) {
            if (PromoVoucher::ready()) {
                $w->whereIn('it.promo_id', $promoIds);
            }
            if ($tindakan || $obat) {
                $w->orWhere(function ($lama) use ($sejak, $tindakan, $obat) {
                    if ($sejak) {
                        $lama->whereNull('it.promo_id')->where('i.created_at', '<', $sejak);
                    }
                    $lama->where(fn ($x) => $x
                        ->where(fn ($y) => $y->where('it.billable_type', Tindakan::class)->whereIn('it.billable_id', $tindakan))
                        ->orWhereIn('rt.tindakan_id', $tindakan)
                        ->orWhere(fn ($y) => $y->where('it.billable_type', Obat::class)->whereIn('it.billable_id', $obat))
                        ->orWhereIn('rf.obat_id', $obat));
                });
            }
            if (!PromoVoucher::ready() && !$tindakan && !$obat) {
                $w->whereRaw('1 = 0');
            }
        });

        return [$q, (bool) ($tindakan || $obat)];
    }

    /** What a promo line (it, i) brought in: its part of what was paid, less its approved returs. */
    public static function omsetSql(): string
    {
        static $sql;
        // servers without the approval columns: every retur was applied right away
        $status = fn () => Schema::hasColumn('finance_retur_pembelian', 'status') ? " AND r.status = 'approved'" : '';

        return $sql ??= 'GREATEST(0, ' . self::BERSIH . ' - COALESCE((SELECT SUM(ri.total_amount) FROM finance_retur_pembelian_items ri'
            . ' JOIN finance_retur_pembelian r ON r.id = ri.retur_pembelian_id' . $status() . ' WHERE ri.invoice_item_id = it.id), 0))';
    }

    /** From when invoices note their promo: the first line that has one (null: none yet). */
    private static function tercatatSejak(): ?Carbon
    {
        static $memo = false;
        if ($memo === false) {
            $at = PromoVoucher::ready() ? DB::table('finance_invoice_items')->whereNotNull('promo_id')->min('created_at') : null;
            $memo = $at ? Carbon::parse($at) : null;
        }

        return $memo;
    }
}
