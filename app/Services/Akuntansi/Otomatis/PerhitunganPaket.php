<?php

namespace App\Services\Akuntansi\Otomatis;

use App\Models\ERM\Visitation;
use App\Support\Dashboard\Revenue;
use Illuminate\Support\Facades\DB;

/**
 * Multi-visit packages: paid in full at the first session, earned one session at a time. At the sale the part of the
 * sessions still to come moves to "diterima di muka"; every later session moves its share back to income.
 * Read only.
 */
class PerhitunganPaket
{
    public function __construct(private Peta $peta)
    {
    }

    /** @return array<int, Hasil> usage id => result */
    public function untuk(array $usageIds): array
    {
        $hasil = array_fill_keys($usageIds, null);
        $info = $this->info($usageIds);
        foreach ($hasil as $id => $_) {
            $hasil[$id] = $h = new Hasil();
            $p = $info[$id] ?? null;
            $unit = $p ? $this->peta->unitKlinik->get($p['klinik_id']) : null;
            $bu = $unit ? $this->peta->badanUsaha->get($unit->badan_usaha_id) : null;
            if (!$bu) {
                continue; // no unit: the invoice itself reports it
            }
            $mulai = $bu->tanggal_mulai->toDateString();
            $saatJual = array_filter($p['sesi'], fn ($s) => $s['tanggal'] <= $p['hari']);
            $sisa = $p['nilai'] - array_sum(array_column($saatJual, 'sen'));
            $lanjutan = array_filter($p['sesi'], fn ($s) => $s['tanggal'] > $p['hari'] && $s['tanggal'] >= $mulai && $s['tanggal'] <= now()->toDateString());
            if (($p['hari'] < $mulai || $sisa <= 0) && !$lanjutan) {
                continue;
            }

            $pendapatan = $this->peta->wajib('pendapatan_tindakan', '', $unit, $h, $p['hari']);
            $dimuka = $this->peta->wajib('paket_dimuka', '', $unit, $h, $p['hari']);
            if (!$pendapatan || !$dimuka) {
                continue;
            }
            if ($p['hari'] >= $mulai && $sisa > 0) {
                $belum = $p['total'] - count($saatJual);
                $h->tambah("paket:{$id}", $bu->id, $p['hari'], "Paket {$p['nama']}: {$belum} dari {$p['total']} sesi belum dijalani", $p['nomor'], ['paket', $sisa], [
                    Hasil::baris($pendapatan->id, $unit->id, $sisa), Hasil::baris($dimuka->id, $unit->id, -$sisa),
                ]);
            }
            foreach ($lanjutan as $s) {
                if ($s['sen'] > 0) {
                    $h->tambah("sesi:{$s['id']}", $bu->id, $s['tanggal'], "Sesi {$s['ke']}/{$p['total']} paket {$p['nama']}", $p['nomor'], ['sesi', $s['sen']], [
                        Hasil::baris($dimuka->id, $unit->id, $s['sen']), Hasil::baris($pendapatan->id, $unit->id, -$s['sen']),
                    ]);
                }
            }
        }

        return $hasil;
    }

    /**
     * Value and sessions of packages whose purchase was transacted.
     * @return array<int, array{nilai: int, total: int, hari: string, klinik_id: int, invoice_id: int, item_id: int, nomor: string, nama: string,
     *     sesi: array<int, array{id: int, ke: int, tanggal: string, sen: int}>}>
     */
    public function info(array $usageIds): array
    {
        if (!$usageIds) {
            return [];
        }
        $usage = DB::table('erm_multi_visit_usages as u')->leftJoin('erm_tindakan as t', 't.id', '=', 'u.tindakan_id')->whereIn('u.id', $usageIds)
            ->get(['u.id', 'u.total', 'u.first_visitation_id', 't.nama', 't.multi_visit_total']);
        $sesi = DB::table('erm_riwayat_tindakan as r')->leftJoin('erm_visitations as v', 'v.id', '=', 'r.visitation_id')
            ->whereIn('r.multi_visit_usage_id', $usageIds)->orderBy('r.id')
            ->get(['r.id', 'r.multi_visit_usage_id', 'r.visitation_id', 'v.status_kunjungan', DB::raw('COALESCE(r.tanggal_tindakan, DATE(r.created_at)) as tanggal')])->groupBy('multi_visit_usage_id');
        $invoice = DB::table('finance_invoices as fi')->join('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
            ->whereIn('fi.visitation_id', $usage->pluck('first_visitation_id')->filter()->all())->whereNotNull('fi.transaction_date')->orderBy('fi.id')
            ->get(['fi.id', 'fi.visitation_id', 'fi.invoice_number', 'fi.subtotal', 'fi.discount', 'v.klinik_id', DB::raw(Revenue::reportDateSql('fi') . ' as hari')])->keyBy('visitation_id');
        $item = DB::table('finance_invoice_items')->whereIn('invoice_id', $invoice->pluck('id'))->where('billable_type', 'like', '%RiwayatTindakan')
            ->get(['id', 'invoice_id', 'billable_id', 'quantity', 'final_amount'])->keyBy(fn ($i) => $i->invoice_id . '|' . $i->billable_id);
        $diretur = DB::table('finance_retur_pembelian_items as ri')->join('finance_retur_pembelian as r', 'r.id', '=', 'ri.retur_pembelian_id')
            ->whereIn('ri.invoice_item_id', $item->pluck('id'))->where('r.status', 'approved')->whereNull('r.deleted_at')
            ->groupBy('ri.invoice_item_id')->selectRaw('ri.invoice_item_id, SUM(ri.quantity_returned) as qty')->pluck('qty', 'invoice_item_id');

        $hasil = [];
        foreach ($usage as $u) {
            $baris = $sesi->get($u->id, collect());
            $beli = $baris->firstWhere('visitation_id', $u->first_visitation_id);
            $fi = $invoice->get($u->first_visitation_id);
            $it = $beli && $fi ? $item->get($fi->id . '|' . $beli->id) : null;
            if (!$it || (float) $it->final_amount <= 0) {
                continue;
            }
            // Net of its share of the invoice discount, which is given over the items without admin / ongkir (subtotal)
            $final = (int) round($it->final_amount * 100);
            $nilai = (float) $fi->subtotal > 0 ? $final - (int) round($final * (float) $fi->discount / (float) $fi->subtotal) : $final;
            // A full retur closes the package by lowering its total to the sessions used; the price was for the original number
            $total = max(1, (int) $u->total);
            if ((float) ($diretur[$it->id] ?? 0) >= (float) $it->quantity) {
                $total = max($total, (int) ($u->multi_visit_total ?: 3), 2);
            }
            $perSesi = intdiv($nilai, $total);
            $dijalani = [];
            foreach ($baris->where('status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN)->whereNotNull('status_kunjungan')->values()->take($total) as $i => $s) {
                $dijalani[] = ['id' => $s->id, 'ke' => $i + 1, 'tanggal' => $s->tanggal, 'sen' => $i + 1 === $total ? $nilai - $perSesi * ($total - 1) : $perSesi];
            }
            $hasil[$u->id] = [
                'nilai' => $nilai, 'total' => $total, 'hari' => $fi->hari, 'klinik_id' => (int) $fi->klinik_id, 'invoice_id' => $fi->id, 'item_id' => $it->id,
                'nomor' => $fi->invoice_number, 'nama' => (string) $u->nama, 'sesi' => $dijalani,
            ];
        }

        return $hasil;
    }
}
