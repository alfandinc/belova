<?php

namespace App\Support\Marketing;

use App\Models\ERM\Visitation;
use App\Models\Marketing\Promo;
use Illuminate\Support\Facades\DB;

/** What each code of a promo brought in, to compare e.g. the code shared on Instagram with the one sent by WhatsApp. */
class KodeHasil
{
    /**
     * Money comes from the lines the code discounted, in paid invoices, less approved returs. New patients: the visit
     * the code was used in is their first at that clinic.
     *
     * @return array<int, array{pasien_baru: int, potongan: float, omset: float}> by id of the shared code, 0 = every single-use code together
     */
    public static function of(Promo $promo): array
    {
        $dipakai = fn () => DB::table('marketing_promo_vouchers as v')->where('v.promo_id', $promo->id)->whereNotNull('v.dipakai_at')
            ->selectRaw('COALESCE(v.induk_id, 0) as kode_id')->groupByRaw('COALESCE(v.induk_id, 0)');

        $uang = $dipakai()
            ->join('finance_invoices as i', 'i.id', '=', 'v.invoice_id')->where('i.status', 'paid')
            ->join('finance_invoice_items as it', fn ($j) => $j->on('it.invoice_id', '=', 'i.id')->on('it.promo_id', '=', 'v.promo_id'))
            ->selectRaw('SUM(GREATEST(0, it.unit_price * it.quantity - it.final_amount)) as potongan, SUM(' . CampaignHasil::omsetSql() . ') as omset')
            ->get()->keyBy('kode_id');

        $baru = $dipakai()
            ->join('erm_visitations as k', 'k.id', '=', 'v.visitation_id')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('erm_visitations as p')
                ->whereColumn('p.pasien_id', 'k.pasien_id')->whereColumn('p.klinik_id', 'k.klinik_id')
                ->where('p.status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN)
                ->whereColumn('p.tanggal_visitation', '<', 'k.tanggal_visitation'))
            ->selectRaw('COUNT(DISTINCT k.pasien_id) as n')
            ->pluck('n', 'kode_id');

        return $uang->keys()->merge($baru->keys())->unique()->mapWithKeys(fn ($id) => [(int) $id => [
            'pasien_baru' => (int) ($baru[$id] ?? 0),
            'potongan' => (float) ($uang[$id]->potongan ?? 0),
            'omset' => (float) ($uang[$id]->omset ?? 0),
        ]])->all();
    }
}
