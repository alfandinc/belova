<?php

namespace App\Console\Commands;

use App\Models\ERM\ResepFarmasi;
use App\Models\ERM\RiwayatTindakan;
use App\Models\Finance\ReturPembelian;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Billing rows still charged although their obat / tindakan was deleted (billing page delete before 2026-12-25).
 * Read only.
 */
class CekBillingItemHilang extends Command
{
    protected $signature = 'billing:cek-item-hilang';

    protected $description = 'Daftar item billing yang masih ditagih padahal obat / tindakannya sudah dihapus (hanya membaca)';

    public function handle(): int
    {
        $rows = $this->rows(ResepFarmasi::class, 'erm_resepfarmasi', true)
            ->concat($this->rows(RiwayatTindakan::class, 'erm_riwayat_tindakan', false))
            ->sortByDesc('tanggal_visitation')
            ->values();

        if ($rows->isEmpty()) {
            $this->info('Tidak ada item billing yang obat / tindakannya sudah dihapus.');

            return self::SUCCESS;
        }

        $this->table(
            ['Tanggal', 'Kunjungan', 'RM', 'Pasien', 'Item', 'Tagihan', 'Invoice', 'Status'],
            $rows->map(fn ($r) => [
                $r->tanggal_visitation,
                $r->visitation_id,
                $r->pasien_id,
                $r->pasien,
                $r->obat ?: ($r->keterangan ?: '-'),
                number_format($r->nilai, 0, ',', '.'),
                $r->invoice_number ?: '-',
                $r->status_bayar,
            ])->all()
        );

        foreach ($rows->groupBy('status_bayar') as $status => $group) {
            $this->line("{$status}: {$group->count()} item, Rp " . number_format($group->sum('nilai'), 0, ',', '.'));
        }
        $this->line('Tagihan = harga x jumlah sebelum diskon. Tidak ada data yang diubah.');

        return self::SUCCESS;
    }

    private function rows(string $type, string $table, bool $softDeletes)
    {
        return DB::table('finance_billing as b')
            ->join('erm_visitations as v', 'v.id', '=', 'b.visitation_id')
            ->leftJoin('erm_pasiens as p', 'p.id', '=', 'v.pasien_id')
            ->leftJoin("{$table} as s", 's.id', '=', 'b.billable_id')
            ->when($softDeletes, fn ($q) => $q->leftJoin('erm_obat as o', 'o.id', '=', 's.obat_id'))
            ->where('b.billable_type', $type)
            ->whereNull('b.deleted_at')
            ->where(fn ($q) => $q->whereNull('s.id')->when($softDeletes, fn ($w) => $w->orWhereNotNull('s.deleted_at')))
            // A full retur also deletes the resep, but that item really was sold
            ->whereNotExists(fn ($q) => $q->from('finance_retur_pembelian_items as ri')
                ->join('finance_retur_pembelian as r', 'r.id', '=', 'ri.retur_pembelian_id')
                ->where('r.status', ReturPembelian::STATUS_APPROVED)
                ->whereColumn('ri.billable_id', 'b.billable_id')
                ->whereColumn('ri.billable_type', 'b.billable_type'))
            ->get(['b.visitation_id', 'b.keterangan', 'b.jumlah', 'b.qty', 'v.tanggal_visitation', 'v.pasien_id', 'p.nama as pasien',
                DB::raw($softDeletes ? 'o.nama as obat' : 'NULL as obat')])
            ->each(function ($r) {
                $invoice = DB::table('finance_invoices')->where('visitation_id', $r->visitation_id)->orderByDesc('id')
                    ->first(['invoice_number', 'payment_method', 'status']);
                $r->nilai = (float) $r->jumlah * max(1, (float) ($r->qty ?? 1));
                $r->invoice_number = $invoice->invoice_number ?? null;
                $r->status_bayar = !$invoice ? 'Belum ada invoice'
                    : (empty($invoice->payment_method) ? 'Belum dibayar' : ($invoice->status === 'paid' ? 'Lunas' : 'Piutang / sebagian'));
            });
    }
}
