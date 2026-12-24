<?php

namespace App\Support\Dashboard;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Omset definitions shared by the executive widgets, so every number agrees:
 * omset = finance_invoices.total_amount of transacted invoices (payment first processed: paid, piutang or
 * asuransi), dated by transaction_date shifted by the clinic cut off (reportDateSql), minus approved returs
 * (finance_retur_pembelian) on the day they were approved (returDateSql, same cut off). A retur lowers the
 * omset of its approval day, never the omset of the original sale, so closed periods keep their numbers.
 *
 * Breakdowns by category split each invoice's total over its items in proportion to the items'
 * final_amount, so invoice-level discount / tax is spread fairly and the categories add up to omset.
 */
class Revenue
{
    /** Display order and labels of the revenue categories. */
    public const CATEGORIES = [
        'tindakan' => 'Tindakan',
        'obat' => 'Obat & Produk',
        'konsultasi' => 'Konsultasi',
        'lab' => 'Laboratorium',
        'lain' => 'Lain-lain',
    ];

    /**
     * Groups inside a category, as items() returns them in "jenis" (Paket flags for tindakan, erm_obat.kategori
     * for obat), in display order. Categories not listed have no groups.
     */
    public const JENIS = [
        'tindakan' => ['medis' => 'Tindakan medis', 'vaksin' => 'Vaksin', 'slimming' => 'Slimming'],
        'obat' => ['obat' => 'Obat', 'produk' => 'Produk', 'lainnya' => 'Lainnya'],
    ];

    /** Categories of the best-seller widgets and their "Lihat semua" list */
    public const ITEM_CATEGORIES = ['tindakan', 'obat', 'lab'];

    /** Categorical slots for the categories (fixed, validated as adjacent pairs); "lain" is the neutral gray. */
    public const CATEGORY_COLORS = [
        'tindakan' => 'var(--dw-series-1)',
        'obat' => 'var(--dw-series-2)',
        'konsultasi' => 'var(--dw-series-3)',
        'lab' => 'var(--dw-series-4)',
        'lain' => 'var(--dw-other)',
    ];

    public static function transacted(): Builder
    {
        return DB::table('finance_invoices as fi')
            ->whereNotNull('fi.transaction_date');
    }

    /**
     * Invoices whose omset date (reportDateSql) falls in [$from, $to]. The plain transaction_date range
     * (widened by the largest clinic cutoff) keeps the index usable; the omset date does the exact cut.
     */
    public static function between(Carbon $from, Carbon $to): Builder
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->addDay()->startOfDay()->addSeconds(self::maxCutoffSeconds());

        return self::transacted()
            ->where('fi.transaction_date', '>=', $start)
            ->where('fi.transaction_date', '<', $end)
            ->whereRaw(self::reportDateSql() . ' BETWEEN ? AND ?', [$from->toDateString(), $to->toDateString()]);
    }

    /**
     * SQL for the day an invoice's omset counts on: the transaction date shifted back by its clinic's
     * cut off (erm_klinik.report_cutoff_time, e.g. 05:00 = service after midnight still counts for the day
     * before). Same rule as the finance report (FinanceReportController::buildReportDateExpression).
     */
    public static function reportDateSql(string $alias = 'fi'): string
    {
        return self::cutoffDateSql("{$alias}.transaction_date", "{$alias}.visitation_id");
    }

    /** SQL for the day a retur (r, joined to its invoice as fi) counts on: its approval date with the clinic cut off. */
    public static function returDateSql(): string
    {
        return self::cutoffDateSql('COALESCE(r.processed_date, r.created_at)', 'fi.visitation_id');
    }

    private static function cutoffDateSql(string $dateSql, string $visitationSql): string
    {
        return "DATE(SUBTIME({$dateSql}, COALESCE((
            SELECT rk.report_cutoff_time FROM erm_visitations rv
            JOIN erm_klinik rk ON rk.id = rv.klinik_id
            WHERE rv.id = {$visitationSql}
        ), '00:00:00')))";
    }

    /**
     * Money actually received (kas): finance_transactions (ft) whose day falls in [$from, $to], with the clinic
     * cut off of their visit. Sum cashAmountSql(): payments and piutang payments in, change and refunds out.
     * Same source and date rule as the finance report (FinanceReportController), not omset.
     */
    public static function cashBetween(Carbon $from, Carbon $to): Builder
    {
        return DB::table('finance_transactions as ft')
            ->where('ft.tanggal', '>=', $from->copy()->startOfDay())
            ->where('ft.tanggal', '<', $to->copy()->addDay()->startOfDay()->addSeconds(self::maxCutoffSeconds()))
            ->whereRaw(self::cutoffDateSql('ft.tanggal', 'ft.visitation_id') . ' BETWEEN ? AND ?', [$from->toDateString(), $to->toDateString()]);
    }

    /** Signed amount of a finance_transactions row (ft): out = money given back. */
    public static function cashAmountSql(): string
    {
        return "CASE WHEN LOWER(COALESCE(ft.jenis_transaksi, 'in')) = 'out' THEN -ft.jumlah ELSE ft.jumlah END";
    }

    /**
     * Approved returs whose day (returDateSql) falls in [$from, $to], joined to their invoice as fi.
     * Sum r.total_amount (the refund).
     */
    public static function returBetween(Carbon $from, Carbon $to): Builder
    {
        return DB::table('finance_retur_pembelian as r')
            ->join('finance_invoices as fi', 'fi.id', '=', 'r.invoice_id')
            ->whereNull('r.deleted_at')
            // servers without the approval columns: every retur was applied right away
            ->when(self::hasReturStatus(), fn ($q) => $q->where('r.status', 'approved'))
            ->whereRaw(self::returDateSql() . ' BETWEEN ? AND ?', [$from->toDateString(), $to->toDateString()]);
    }

    /** Returned items (ri) of returBetween, joined to the sold invoice item as fii (for categorySql). */
    private static function returItems(Carbon $from, Carbon $to, ?int $klinikId = null): Builder
    {
        return self::returBetween($from, $to)
            ->join('finance_retur_pembelian_items as ri', 'ri.retur_pembelian_id', '=', 'r.id')
            ->join('finance_invoice_items as fii', 'fii.id', '=', 'ri.invoice_item_id')
            ->when($klinikId, fn ($q) => $q->join('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')->where('v.klinik_id', $klinikId));
    }

    private static ?bool $hasReturStatus = null;

    private static function hasReturStatus(): bool
    {
        return self::$hasReturStatus ??= Schema::hasColumn('finance_retur_pembelian', 'status');
    }

    /** key => gross minus key => retur, every key of either present. */
    private static function subtract(Collection $gross, Collection $retur): Collection
    {
        return $gross->keys()->merge($retur->keys())->unique()
            ->mapWithKeys(fn ($key) => [$key => (float) ($gross[$key] ?? 0) - (float) ($retur[$key] ?? 0)]);
    }

    private static ?int $maxCutoffSeconds = null;

    /** Largest clinic cut off in seconds (0 when none / the column is missing). */
    private static function maxCutoffSeconds(): int
    {
        if (self::$maxCutoffSeconds === null) {
            try {
                self::$maxCutoffSeconds = (int) DB::table('erm_klinik')->max(DB::raw('TIME_TO_SEC(report_cutoff_time)'));
            } catch (\Throwable $e) {
                self::$maxCutoffSeconds = 0;
            }
        }

        return self::$maxCutoffSeconds;
    }

    /** Net omset (invoices minus returs). */
    public static function total(Carbon $from, Carbon $to): float
    {
        return (float) self::between($from, $to)->sum('fi.total_amount')
            - (float) self::returBetween($from, $to)->sum('r.total_amount');
    }

    /** klinik_id => net omset ('' = invoice without a visit) */
    public static function byKlinik(Carbon $from, Carbon $to): Collection
    {
        $gross = self::between($from, $to)
            ->leftJoin('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
            ->groupBy('v.klinik_id')
            ->selectRaw('v.klinik_id, SUM(fi.total_amount) as total')
            ->pluck('total', 'klinik_id');

        $retur = self::returBetween($from, $to)
            ->leftJoin('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
            ->groupBy('v.klinik_id')
            ->selectRaw('v.klinik_id, SUM(r.total_amount) as total')
            ->pluck('total', 'klinik_id');

        return self::subtract($gross, $retur);
    }

    /** 'Y-m' => [klinik_id => net omset] ('' = invoice without a visit), returs on their approval month */
    public static function monthlyByKlinik(Carbon $from, Carbon $to): Collection
    {
        $rows = fn (Builder $query, string $dateSql, string $sum) => $query
            ->leftJoin('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
            ->selectRaw("DATE_FORMAT({$dateSql}, '%Y-%m') as ym, v.klinik_id, {$sum} as total")
            ->groupBy('ym', 'v.klinik_id')
            ->get();

        return $rows(self::between($from, $to), self::reportDateSql(), 'SUM(fi.total_amount)')
            ->concat($rows(self::returBetween($from, $to), self::returDateSql(), '-SUM(r.total_amount)'))
            ->groupBy('ym')
            ->map(fn ($month) => $month->groupBy(fn ($r) => (string) $r->klinik_id)->map(fn ($r) => (float) $r->sum('total')));
    }

    /** Y-m-d => net omset */
    public static function daily(Carbon $from, Carbon $to): Collection
    {
        $gross = self::between($from, $to)
            ->selectRaw(self::reportDateSql() . ' as day, SUM(fi.total_amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $retur = self::returBetween($from, $to)
            ->selectRaw(self::returDateSql() . ' as day, SUM(r.total_amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return self::subtract($gross, $retur);
    }

    /**
     * Approved returs of the period as negative rows for metodeBayarSplit (withMetodeBayar columns plus
     * klinik_id, total, invoices = 0): concat them to the invoice rows to get net omset per metode bayar.
     */
    public static function returByMetodeBayar(Carbon $from, Carbon $to, ?int $klinikId = null): Collection
    {
        return self::withMetodeBayar(self::returBetween($from, $to)
            ->leftJoin('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
            ->when($klinikId, fn ($q) => $q->where('v.klinik_id', $klinikId))
            ->selectRaw('v.klinik_id, -SUM(r.total_amount) as total, 0 as invoices')
            ->groupBy('v.klinik_id'))
            ->get();
    }

    /**
     * [klinik_id, nama, total] of net omset per spesialisasi: the visit's own spesialisasi (frozen at
     * registration), else the dokter's default; visits without a dokter (e.g. beli produk) = "Tanpa dokter".
     */
    public static function bySpesialisasi(Carbon $from, Carbon $to): Collection
    {
        $spesialisasiSql = Schema::hasColumn('erm_visitations', 'spesialisasi_id')
            ? 'COALESCE(v.spesialisasi_id, d.spesialisasi_id)'
            : 'd.spesialisasi_id';
        $namaSql = "COALESCE(s.nama, IF(v.dokter_id IS NULL, 'Tanpa dokter', 'Spesialisasi belum diisi'))";
        $group = fn (Builder $query, string $sum) => $query
            ->leftJoin('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
            ->leftJoin('erm_dokters as d', 'd.id', '=', 'v.dokter_id')
            ->leftJoin('erm_spesialisasis as s', 's.id', '=', DB::raw($spesialisasiSql))
            ->selectRaw("v.klinik_id, {$namaSql} as nama, {$sum}")
            ->groupBy('v.klinik_id')
            ->groupByRaw($namaSql)
            ->get();

        return $group(self::between($from, $to), 'SUM(fi.total_amount) as total, ' . self::COUNT_SQL)
            ->concat($group(self::returBetween($from, $to), '-SUM(r.total_amount) as total, 0 as visits, 0 as pasien'));
    }

    /** Visits and patients of an invoice query joined to erm_visitations as v (select after a total). */
    public const COUNT_SQL = 'COUNT(DISTINCT fi.visitation_id) as visits, COUNT(DISTINCT v.pasien_id) as pasien';

    /**
     * klinik_id => (object) [visits, pasien, hari] of the period's transacted invoices; hari = hari pelayanan,
     * the distinct omset days (reportDateSql, clinic cut off) with at least one invoice.
     */
    public static function visitCounts(Carbon $from, Carbon $to): Collection
    {
        return self::between($from, $to)
            ->join('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
            ->selectRaw('v.klinik_id, 0 as total, ' . self::COUNT_SQL . ', COUNT(DISTINCT ' . self::reportDateSql() . ') as hari')
            ->groupBy('v.klinik_id')
            ->get()
            ->keyBy('klinik_id');
    }

    /** (object) [visits, pasien, hari] of all clinics together (a patient seen at two clinics counted once) */
    public static function visitTotals(Carbon $from, Carbon $to): object
    {
        return self::between($from, $to)
            ->join('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
            ->selectRaw('0 as total, ' . self::COUNT_SQL . ', COUNT(DISTINCT ' . self::reportDateSql() . ') as hari')
            ->first();
    }

    /**
     * [klinik_id, layanan, visits, pasien]: visits / patients whose paid invoice has an item of each layanan
     * (category, tindakan split into medis / vaksin / slimming as in tindakanJenis). A visit with items of
     * several layanan counts in each of them.
     */
    public static function visitCountsByLayanan(Carbon $from, Carbon $to): Collection
    {
        $category = self::categorySql();
        $layanan = "CASE WHEN {$category} = 'tindakan' THEN " . self::jenisSql() . " ELSE {$category} END";

        return self::joinPaket(self::between($from, $to)
            ->join('finance_invoice_items as fii', 'fii.invoice_id', '=', 'fi.id')
            ->join('erm_visitations as v', 'v.id', '=', 'fi.visitation_id'))
            ->selectRaw("v.klinik_id, {$layanan} as layanan, " . self::COUNT_SQL)
            ->groupBy('v.klinik_id')
            ->groupByRaw($layanan)
            ->get();
    }

    /**
     * Adds the visit's metode bayar (erm_metode_bayar: Umum or an insurer) to an invoice query that
     * already joins erm_visitations as v; select / group by mb_nama and mb_asuransi.
     */
    public static function withMetodeBayar(Builder $query): Builder
    {
        return $query->leftJoin('erm_metode_bayar as mb', 'mb.id', '=', 'v.metode_bayar_id')
            ->addSelect(DB::raw("COALESCE(mb.nama, 'Tanpa metode bayar') as mb_nama, COALESCE(mb.is_asuransi, 0) as mb_asuransi"))
            ->groupBy('mb_nama', 'mb_asuransi');
    }

    /**
     * Rows with mb_nama, mb_asuransi, total, invoices => Umum vs Asuransi (nominal, percent of $total)
     * and every insurer, largest first.
     *
     * @return array{umum: array, asuransi: array, insurers: list<array>}
     */
    public static function metodeBayarSplit(iterable $rows, float $total): array
    {
        $rows = collect($rows);
        $part = fn ($rows) => [
            'total' => (float) $rows->sum('total'),
            'pct' => Fmt::share($rows->sum('total'), $total),
            'invoices' => (int) $rows->sum('invoices'),
        ];
        $insurance = $rows->where('mb_asuransi', 1);

        return [
            'umum' => $part($rows->where('mb_asuransi', '!=', 1)),
            'asuransi' => $part($insurance),
            'insurers' => $insurance->groupBy('mb_nama')
                ->map(fn ($r, $nama) => ['label' => $nama] + $part($r))
                ->sortByDesc('total')
                ->values()
                ->all(),
        ];
    }

    /** SQL CASE that maps an invoice item to a category key. */
    public static function categorySql(string $alias = 'fii'): string
    {
        $type = "COALESCE({$alias}.billable_type, '')";

        return "CASE
            WHEN {$type} LIKE '%Konsultasi' THEN 'konsultasi'
            WHEN {$type} LIKE '%Tindakan' THEN 'tindakan'
            WHEN {$type} LIKE '%ResepFarmasi' OR {$type} LIKE '%Obat' THEN 'obat'
            WHEN {$type} LIKE '%Lab%' THEN 'lab'
            ELSE 'lain' END";
    }

    /**
     * category => net omset (allocated). Whatever cannot be allocated (invoice without items) goes to "lain",
     * so the categories always sum to total(). Returs come off the category of the returned item (negative
     * when a period refunds more of a category than it sells). Optional klinik filter.
     */
    public static function byCategory(Carbon $from, Carbon $to, ?int $klinikId = null): Collection
    {
        $category = self::categorySql();
        $ofKlinik = fn ($q) => $q->when($klinikId, fn ($q) => $q->join('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')->where('v.klinik_id', $klinikId));
        $split = function (Collection $rows, float $total) {
            $result = collect(self::CATEGORIES)->map(fn ($label, $key) => (float) ($rows[$key] ?? 0));
            $result['lain'] += max(0, $total - $result->sum());

            return $result;
        };

        $sold = $split(
            self::itemShares($from, $to, $klinikId)
                ->selectRaw("{$category} as category, SUM(fi.total_amount * fii.final_amount / it.items_total) as total")
                ->groupBy('category')
                ->pluck('total', 'category'),
            (float) $ofKlinik(self::between($from, $to))->sum('fi.total_amount')
        );

        $returned = $split(
            self::returItems($from, $to, $klinikId)
                ->selectRaw("{$category} as category, SUM(ri.total_amount) as total")
                ->groupBy('category')
                ->pluck('total', 'category'),
            (float) $ofKlinik(self::returBetween($from, $to))->sum('r.total_amount')
        );

        return $sold->map(fn ($value, $key) => $value - $returned[$key]);
    }

    /** Paket flags that split the "tindakan" category, in priority order (only those whose column exists). */
    private static ?array $jenisFlags = null;

    private static function jenisFlags(): array
    {
        return self::$jenisFlags ??= array_values(array_filter(['vaksin', 'slimming'], fn ($f) => Schema::hasColumn('erm_tindakan', 'is_' . $f)));
    }

    /** SQL for an item's tindakan jenis (medis / vaksin / slimming); needs joinPaket(). 'medis' without flags. */
    private static function jenisSql(): string
    {
        $flags = self::jenisFlags();

        return $flags ? 'CASE ' . implode(' ', array_map(fn ($f) => "WHEN tkj.is_{$f} = 1 THEN '{$f}'", $flags)) . " ELSE 'medis' END" : "'medis'";
    }

    /** Joins the invoice item (fii) to its Paket as tkj: billable Tindakan directly, or RiwayatTindakan.tindakan_id. */
    private static function joinPaket(Builder $query): Builder
    {
        return $query
            ->leftJoin('erm_riwayat_tindakan as rtj', function ($join) {
                $join->on('rtj.id', '=', 'fii.billable_id')->where('fii.billable_type', 'like', '%RiwayatTindakan');
            })
            ->leftJoin('erm_tindakan as tkj', DB::raw('tkj.id'), '=',
                DB::raw("CASE WHEN fii.billable_type LIKE '%RiwayatTindakan' THEN rtj.tindakan_id ELSE fii.billable_id END"));
    }

    /** Joins an "obat" invoice item (fii) to its obat as obj: via ResepFarmasi.obat_id (rfj), or billable Obat directly. */
    private static function joinObat(Builder $query): Builder
    {
        return $query
            ->leftJoin('erm_resepfarmasi as rfj', function ($join) {
                $join->on('rfj.id', '=', 'fii.billable_id')->where('fii.billable_type', 'like', '%ResepFarmasi');
            })
            ->leftJoin('erm_obat as obj', DB::raw('obj.id'), '=',
                DB::raw("CASE WHEN fii.billable_type LIKE '%ResepFarmasi' THEN rfj.obat_id ELSE fii.billable_id END"));
    }

    /**
     * SQL for an "obat" item's group by erm_obat.kategori (needs joinObat): 'obat' (Obat, and racikan: the
     * Racikan kategori, a racikan prescription line, or the racikan group line Billing creates without
     * billable_id, e.g. "Paket Baru" / "Obat Racikan"), 'produk' (Produk), else
     * 'lainnya' (Bhp, Lainnya, empty, or a line whose obat can no longer be found).
     */
    private static function obatJenisSql(): string
    {
        $racikan = Schema::hasColumn('erm_resepfarmasi', 'racikan_ke') ? 'rfj.racikan_ke IS NOT NULL OR ' : '';
        $kategori = Schema::hasColumn('erm_obat', 'kategori');

        return 'CASE'
            . ($kategori ? " WHEN obj.kategori IN ('Obat', 'Racikan') THEN 'obat'" : '')
            // A racikan is billed as one group line: ResepFarmasi without billable_id (named after its paket)
            . " WHEN {$racikan}(fii.billable_type LIKE '%ResepFarmasi' AND fii.billable_id IS NULL) OR fii.name LIKE 'Obat Racikan%' THEN 'obat'"
            . ($kategori ? " WHEN obj.kategori = 'Produk' THEN 'produk'" : '')
            . " ELSE 'lainnya' END";
    }

    /**
     * The "tindakan" category split by the Paket's flags (erm_tindakan.is_vaksin / is_slimming): net omset
     * ['medis' => ..., 'vaksin' => ..., 'slimming' => ...]. Medis = tindakan − vaksin − slimming, so the three
     * always add up to byCategory()['tindakan']. The categories themselves stay the same, since Finance Omset
     * and the HRD omset sources store their keys.
     */
    public static function tindakanJenis(Carbon $from, Carbon $to, ?int $klinikId = null, ?float $tindakanTotal = null): array
    {
        $tindakanTotal ??= (float) self::byCategory($from, $to, $klinikId)['tindakan'];

        if (!self::jenisFlags()) {
            return ['medis' => $tindakanTotal, 'vaksin' => 0.0, 'slimming' => 0.0];
        }

        $jenis = self::jenisSql();
        $tindakan = fn (Builder $q) => self::joinPaket($q)->whereRaw(self::categorySql() . " = 'tindakan'")->groupBy('jenis');

        $sold = $tindakan(self::itemShares($from, $to, $klinikId))
            ->selectRaw("{$jenis} as jenis, SUM(fi.total_amount * fii.final_amount / it.items_total) as total")
            ->pluck('total', 'jenis');
        $returned = $tindakan(self::returItems($from, $to, $klinikId))
            ->selectRaw("{$jenis} as jenis, SUM(ri.total_amount) as total")
            ->pluck('total', 'jenis');

        $net = fn (string $key) => (float) ($sold[$key] ?? 0) - (float) ($returned[$key] ?? 0);
        $vaksin = $net('vaksin');
        $slimming = $net('slimming');

        return ['medis' => $tindakanTotal - $vaksin - $slimming, 'vaksin' => $vaksin, 'slimming' => $slimming];
    }

    /**
     * The "obat" category split by erm_obat.kategori (obatJenisSql): net omset ['obat' => ..., 'produk' => ...,
     * 'lainnya' => ...]; lainnya = obat total − obat − produk, so the three add up to byCategory()['obat'].
     */
    public static function obatJenis(Carbon $from, Carbon $to, ?int $klinikId = null, ?float $obatTotal = null): array
    {
        $obatTotal ??= (float) self::byCategory($from, $to, $klinikId)['obat'];
        $jenis = self::obatJenisSql();
        $obat = fn (Builder $q) => self::joinObat($q)->whereRaw(self::categorySql() . " = 'obat'")->groupBy('jenis');

        $sold = $obat(self::itemShares($from, $to, $klinikId))
            ->selectRaw("{$jenis} as jenis, SUM(fi.total_amount * fii.final_amount / it.items_total) as total")
            ->pluck('total', 'jenis');
        $returned = $obat(self::returItems($from, $to, $klinikId))
            ->selectRaw("{$jenis} as jenis, SUM(ri.total_amount) as total")
            ->pluck('total', 'jenis');

        $net = fn (string $key) => (float) ($sold[$key] ?? 0) - (float) ($returned[$key] ?? 0);
        $obatSaja = $net('obat');
        $produk = $net('produk');

        return ['obat' => $obatSaja, 'produk' => $produk, 'lainnya' => $obatTotal - $obatSaja - $produk];
    }

    /** Item categories a sales target may count (Program Kerja omset KPI), in display order. */
    public const KATEGORI_ITEM = [
        'konsultasi' => 'Konsultasi',
        'tindakan' => 'Tindakan medis',
        'vaksin' => 'Vaksin',
        'slimming' => 'Slimming',
        'lab' => 'Laboratorium',
        'obat_produk' => 'Obat & produk',
        'obat' => 'Obat',
        'produk' => 'Produk',
    ];

    /**
     * Net omset per item category of KATEGORI_ITEM (allocated like byCategory, returs off), plus 'semua' (the
     * total). Tindakan medis excludes vaksin and slimming; obat_produk = the whole obat category.
     */
    public static function byKategoriItem(Carbon $from, Carbon $to, ?int $klinikId = null): array
    {
        $cat = self::byCategory($from, $to, $klinikId);
        $tindakan = self::tindakanJenis($from, $to, $klinikId, (float) $cat['tindakan']);
        $obat = self::obatJenis($from, $to, $klinikId, (float) $cat['obat']);

        return [
            'semua' => (float) $cat->sum(),
            'konsultasi' => (float) $cat['konsultasi'],
            'tindakan' => $tindakan['medis'],
            'vaksin' => $tindakan['vaksin'],
            'slimming' => $tindakan['slimming'],
            'lab' => (float) $cat['lab'],
            'obat_produk' => (float) $cat['obat'],
            'obat' => $obat['obat'],
            'produk' => $obat['produk'],
        ];
    }

    /**
     * Items of one category by allocated omset, best first: (object) [name, jenis, total, qty, byKlinik
     * (klinik_id => omset), qtyByKlinik]. jenis is medis / vaksin / slimming for tindakan (Paket flags),
     * null for other categories. $limit null = all items.
     */
    public static function items(Carbon $from, Carbon $to, string $categoryKey, ?int $limit = 5): Collection
    {
        $category = self::categorySql();
        [$jenis, $withJenis] = match ($categoryKey) {
            'tindakan' => [self::jenisSql(), fn (Builder $q) => self::joinPaket($q)],
            'obat' => [self::obatJenisSql(), fn (Builder $q) => self::joinObat($q)],
            default => ['NULL', fn (Builder $q) => $q],
        };

        $sold = $withJenis(self::itemShares($from, $to))
            ->leftJoin('erm_visitations as vk', 'vk.id', '=', 'fi.visitation_id')
            ->whereRaw("{$category} = ?", [$categoryKey])
            ->groupBy('fii.name', 'vk.klinik_id', 'jenis')
            ->selectRaw("fii.name, vk.klinik_id, {$jenis} as jenis, SUM(fi.total_amount * fii.final_amount / it.items_total) as total, SUM(fii.quantity) as qty")
            ->get();

        // returned in the period: refund and quantity come off the item
        $returned = $withJenis(self::returItems($from, $to))
            ->leftJoin('erm_visitations as vk', 'vk.id', '=', 'fi.visitation_id')
            ->whereRaw("{$category} = ?", [$categoryKey])
            ->groupBy('fii.name', 'vk.klinik_id', 'jenis')
            ->selectRaw("fii.name, vk.klinik_id, {$jenis} as jenis, -SUM(ri.total_amount) as total, -SUM(ri.quantity_returned) as qty")
            ->get();

        return $sold->concat($returned)->groupBy(fn ($r) => $r->name . '|' . $r->jenis)
            ->map(function ($rows) {
                $perKlinik = $rows->groupBy(fn ($r) => (string) $r->klinik_id);

                return (object) [
                    'name' => $rows->first()->name,
                    'jenis' => $rows->first()->jenis,
                    'total' => (float) $rows->sum('total'),
                    'qty' => (float) $rows->sum('qty'),
                    'byKlinik' => $perKlinik->map(fn ($r) => (float) $r->sum('total')),
                    'qtyByKlinik' => $perKlinik->map(fn ($r) => (float) $r->sum('qty')),
                ];
            })
            ->sortByDesc('total')
            ->when($limit, fn ($c) => $c->take($limit))
            ->values();
    }

    /**
     * A category's sales grouped by $group (alias => SQL; the closure gets true for the retur query, whose day
     * is the retur date), with the item's jenis and its patient (vs = visit, ps = patient) joined, returs
     * subtracted: rows of the group columns + total + qty. Same allocation and omset date as items().
     */
    private static function categoryRows(Carbon $from, Carbon $to, string $categoryKey, ?int $klinikId, \Closure $group, ?int $dokterId = null): Collection
    {
        $category = self::categorySql();
        [$jenis, $withJenis] = match ($categoryKey) {
            'tindakan' => [self::jenisSql(), fn (Builder $q) => self::joinPaket($q)],
            'obat' => [self::obatJenisSql(), fn (Builder $q) => self::joinObat($q)],
            default => ["'-'", fn (Builder $q) => $q],
        };

        $run = function (Builder $query, bool $retur, string $sums) use ($withJenis, $category, $categoryKey, $jenis, $group, $dokterId) {
            $columns = ['jenis' => $jenis] + $group($retur);
            $query = $withJenis($query)
                ->leftJoin('erm_visitations as vs', 'vs.id', '=', 'fi.visitation_id')
                ->leftJoin('erm_pasiens as ps', 'ps.id', '=', 'vs.pasien_id')
                ->whereRaw("{$category} = ?", [$categoryKey])
                // One doctor's sales (the visit's doctor), for the Kinerja Dokter detail
                ->when($dokterId, fn ($q) => $q->where('vs.dokter_id', $dokterId));
            foreach (array_keys($columns) as $alias) {
                $query->groupBy($alias);
            }

            return $query->selectRaw(collect($columns)->map(fn ($sql, $alias) => "{$sql} as {$alias}")->implode(', ') . ', ' . $sums)->get();
        };

        $sold = $run(self::itemShares($from, $to, $klinikId), false,
            'SUM(fi.total_amount * fii.final_amount / it.items_total) as total, SUM(fii.quantity) as qty');
        $returned = $run(self::returItems($from, $to, $klinikId), true,
            '-SUM(ri.total_amount) as total, -SUM(ri.quantity_returned) as qty');

        return $sold->concat($returned)->each(function ($r) {
            $r->total = (float) $r->total;
            $r->qty = (float) $r->qty;
        });
    }

    /** A category's sales per month and item: (object) [ym 'Y-m', name, jenis, total, qty] (rows may repeat a key: retur rows). */
    public static function categoryMonths(Carbon $from, Carbon $to, string $categoryKey, ?int $klinikId = null): Collection
    {
        return self::categoryRows($from, $to, $categoryKey, $klinikId, fn (bool $retur) => [
            'ym' => "DATE_FORMAT(" . ($retur ? self::returDateSql() : self::reportDateSql()) . ", '%Y-%m')",
            'name' => 'fii.name',
        ]);
    }

    /**
     * A category's sales per item and buyer: (object) [name, jenis, pasien_id, village_id, tanggal_lahir, gender,
     * total, qty] (rows may repeat a key: retur rows).
     */
    public static function categoryBuyers(Carbon $from, Carbon $to, string $categoryKey, ?int $klinikId = null, ?int $dokterId = null): Collection
    {
        return self::categoryRows($from, $to, $categoryKey, $klinikId, fn () => [
            'name' => 'fii.name',
            'pasien_id' => 'vs.pasien_id',
            'village_id' => 'ps.village_id',
            'tanggal_lahir' => 'ps.tanggal_lahir',
            'gender' => 'ps.gender',
        ], $dokterId);
    }

    /**
     * One doctor's net omset per category (the visit's doctor), allocated like byCategory: category => amount.
     * Whatever cannot be allocated (invoice without items) goes to "lain", so the categories add up to the
     * doctor's omset.
     */
    public static function dokterCategories(Carbon $from, Carbon $to, int $dokterId): Collection
    {
        $category = self::categorySql();
        $ofDokter = fn (Builder $q) => $q->join('erm_visitations as vd', 'vd.id', '=', 'fi.visitation_id')->where('vd.dokter_id', $dokterId);
        $split = function (Collection $rows, float $total) {
            $result = collect(self::CATEGORIES)->map(fn ($label, $key) => (float) ($rows[$key] ?? 0));
            $result['lain'] += max(0, $total - $result->sum());

            return $result;
        };

        $sold = $split(
            $ofDokter(self::itemShares($from, $to))
                ->selectRaw("{$category} as category, SUM(fi.total_amount * fii.final_amount / it.items_total) as total")
                ->groupBy('category')->pluck('total', 'category'),
            (float) $ofDokter(self::between($from, $to))->sum('fi.total_amount')
        );
        $returned = $split(
            $ofDokter(self::returItems($from, $to))
                ->selectRaw("{$category} as category, SUM(ri.total_amount) as total")
                ->groupBy('category')->pluck('total', 'category'),
            (float) $ofDokter(self::returBetween($from, $to))->sum('r.total_amount')
        );

        return $sold->map(fn ($value, $key) => $value - $returned[$key]);
    }

    /**
     * One item's sales (invoice items named $name in $categoryKey) by month and patient, returs subtracted:
     * (object) [ym 'Y-m', pasien_id, village_id, total, qty]. Same allocation and omset date as items(), so
     * the months add up to what the best-seller tables show. Optional klinik filter (the visit's clinic).
     */
    public static function itemSales(Carbon $from, Carbon $to, string $categoryKey, string $name, ?int $klinikId = null): Collection
    {
        $category = self::categorySql();
        $patient = fn (Builder $q) => $q
            ->leftJoin('erm_visitations as vs', 'vs.id', '=', 'fi.visitation_id')
            ->leftJoin('erm_pasiens as ps', 'ps.id', '=', 'vs.pasien_id')
            ->whereRaw("{$category} = ?", [$categoryKey])
            ->where('fii.name', $name)
            ->groupBy('ym', 'vs.pasien_id', 'ps.village_id', 'ps.tanggal_lahir', 'ps.gender');

        $sold = $patient(self::itemShares($from, $to, $klinikId))
            ->selectRaw("DATE_FORMAT(" . self::reportDateSql() . ", '%Y-%m') as ym, vs.pasien_id, ps.village_id, ps.tanggal_lahir, ps.gender,
                SUM(fi.total_amount * fii.final_amount / it.items_total) as total, SUM(fii.quantity) as qty")
            ->get();

        $returned = $patient(self::returItems($from, $to, $klinikId))
            ->selectRaw("DATE_FORMAT(" . self::returDateSql() . ", '%Y-%m') as ym, vs.pasien_id, ps.village_id, ps.tanggal_lahir, ps.gender,
                -SUM(ri.total_amount) as total, -SUM(ri.quantity_returned) as qty")
            ->get();

        return $sold->concat($returned)->map(fn ($r) => (object) [
            'ym' => $r->ym, 'pasien_id' => $r->pasien_id, 'village_id' => $r->village_id, 'tanggal_lahir' => $r->tanggal_lahir, 'gender' => $r->gender,
            'total' => (float) $r->total, 'qty' => (float) $r->qty,
        ]);
    }

    /** Invoice items joined to their paid invoice and the invoice's item total (allocation base). */
    private static function itemShares(Carbon $from, Carbon $to, ?int $klinikId = null): Builder
    {
        // Item totals of the period's invoices only (same transaction_date window as between()): summing every
        // invoice ever made here, for each query, is what made the item lists slow on a big table
        $itemTotals = DB::table('finance_invoice_items as iti')
            ->join('finance_invoices as itf', 'itf.id', '=', 'iti.invoice_id')
            ->whereNotNull('itf.transaction_date')
            ->where('itf.transaction_date', '>=', $from->copy()->startOfDay())
            ->where('itf.transaction_date', '<', $to->copy()->addDay()->startOfDay()->addSeconds(self::maxCutoffSeconds()))
            ->selectRaw('iti.invoice_id, SUM(iti.final_amount) as items_total')
            ->groupBy('iti.invoice_id')
            ->havingRaw('SUM(iti.final_amount) > 0');

        return self::between($from, $to)
            ->join('finance_invoice_items as fii', 'fii.invoice_id', '=', 'fi.id')
            ->joinSub($itemTotals, 'it', 'it.invoice_id', '=', 'fi.id')
            ->when($klinikId, fn ($q) => $q->join('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')->where('v.klinik_id', $klinikId));
    }
}
