<?php

namespace App\Services\Akuntansi\Otomatis;

use App\Models\Akuntansi\Cek;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\Periode;
use App\Models\Finance\Invoice;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\Uang;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Makes the books agree with one source: what is missing is journaled, what no longer matches is reversed, and what is
 * wrong with it goes to Perlu Dicek. Doing it twice changes nothing.
 */
class Selaras
{
    private Peta $peta;
    private PerhitunganInvoice $invoice;
    private PerhitunganPaket $paket;

    /** @var array<string, bool> company|month => closed */
    private array $tutup = [];

    /** @param bool $ikutPemetaan also redo journals of open months whose accounts differ from today's mapping */
    public function __construct(private JurnalService $jurnal, private bool $ikutPemetaan = false)
    {
        $this->peta = new Peta();
        $this->paket = new PerhitunganPaket($this->peta);
        $this->invoice = new PerhitunganInvoice($this->peta, $this->paket);
    }

    public function peta(): Peta
    {
        return $this->peta;
    }

    /** One invoice and the packages bought or used at its visit. @return array{dibuat: int, dibalik: int} */
    public function invoice(int $id): array
    {
        $jumlah = $this->sumber('invoice', $id);
        $kunjungan = Invoice::whereKey($id)->value('visitation_id');
        if ($kunjungan) {
            $paket = DB::table('erm_multi_visit_usages')->where('first_visitation_id', $kunjungan)->pluck('id')
                ->merge(DB::table('erm_riwayat_tindakan')->where('visitation_id', $kunjungan)->whereNotNull('multi_visit_usage_id')->pluck('multi_visit_usage_id'))->unique();
            foreach ($paket as $p) {
                foreach ($this->sumber('paket', $p) as $k => $n) {
                    $jumlah[$k] += $n;
                }
            }
        }

        return $jumlah;
    }

    /** @param string $type invoice | paket @return array{dibuat: int, dibalik: int} */
    public function sumber(string $type, int $id): array
    {
        return DB::transaction(function () use ($type, $id) {
            $this->tutup = [];
            // The source first, then the month, then the journals: the order everything else uses too
            DB::table($type === 'invoice' ? 'finance_invoices' : 'erm_multi_visit_usages')->where('id', $id)->lockForUpdate()->first(['id']);
            $hasil = $this->hitung($type, [$id])[$id];
            $beda = $this->beda($type, $id, $hasil, $this->berlaku($type, [$id])->get($id, new Collection()));
            $terlambat = [];

            foreach ($beda['balik'] as $j) {
                $tanggal = $this->tertutup($j->badan_usaha_id, $j->tanggal->toDateString()) ? now()->startOfDay() : $j->tanggal;
                if (!$tanggal->equalTo($j->tanggal)) {
                    $terlambat[] = $j->nomor . ' dibalik';
                }
                $this->jurnal->balikOtomatis($j, $tanggal, $this->alasan($type, $id, $j));
            }
            foreach ($beda['buat'] as $r) {
                foreach (array_filter([$r, $r['lawan'] ? ['kunci' => $r['kunci'] . ':lawan'] + $r['lawan'] + $r : null]) as $x) {
                    $tertutup = $this->tertutup($x['bu'], $x['tanggal']);
                    $asli = Carbon::parse($x['tanggal'])->format('d/m/Y');
                    $j = $this->jurnal->otomatis([
                        'badan_usaha_id' => $x['bu'], 'tanggal' => $tertutup ? now()->toDateString() : $x['tanggal'], 'referensi' => $x['referensi'],
                        'keterangan' => $x['keterangan'] . ($tertutup ? " (transaksi {$asli}, bulannya sudah ditutup)" : ''), 'baris' => $x['baris'],
                    ], $type, $id, $x['kunci'], $x['sidik']);
                    if ($tertutup) {
                        $terlambat[] = "{$x['keterangan']} tanggal {$asli} dicatat sebagai {$j->nomor}";
                    }
                }
            }
            $this->catatMasalah($type, $id, $hasil);
            if ($terlambat) {
                Cek::catat('bulan_tertutup', $type, $id, implode('; ', $terlambat) . '.', $beda['buat'][0]['bu'] ?? $beda['balik'][0]->badan_usaha_id, now()->toDateString());
            }

            return ['dibuat' => count($beda['buat']), 'dibalik' => count($beda['balik'])];
        }, 2);
    }

    /** Read only: which of these sources need work. @return array<int, array{dibuat: int, dibalik: int, masalah: array}> only the ones that do */
    public function periksa(string $type, array $ids): array
    {
        $berlaku = $this->berlaku($type, $ids);
        $cek = Cek::where('sumber_type', $type)->whereIn('sumber_id', $ids)->whereNull('selesai_at')->where('kode', '!=', 'bulan_tertutup')->get(['sumber_id', 'kode', 'pesan'])->groupBy('sumber_id');
        $perlu = [];
        foreach ($this->hitung($type, $ids) as $id => $hasil) {
            $beda = $this->beda($type, $id, $hasil, $berlaku->get($id, new Collection()));
            $masalah = array_map(fn ($m) => $m['pesan'], $hasil->masalah);
            if ($beda['buat'] || $beda['balik'] || $masalah != $cek->get($id, collect())->pluck('pesan', 'kode')->all()) {
                $perlu[$id] = ['dibuat' => count($beda['buat']), 'dibalik' => count($beda['balik']), 'masalah' => $masalah];
            }
        }

        return $perlu;
    }

    /** @return array<int, Hasil> */
    private function hitung(string $type, array $ids): array
    {
        return $type === 'invoice' ? $this->invoice->untuk($ids) : $this->paket->untuk($ids);
    }

    /** Journals in force per source. */
    private function berlaku(string $type, array $ids): Collection|\Illuminate\Support\Collection
    {
        return Jurnal::with(['baris', 'badanUsaha'])->where('sumber_type', $type)->whereIn('sumber_id', $ids)->whereNotNull('sumber_aktif')->orderBy('id')->get()->groupBy('sumber_id');
    }

    /** @return array{buat: array, balik: Jurnal[]} */
    private function beda(string $type, int $id, Hasil $hasil, $berlaku): array
    {
        if ($hasil->menahan()) {
            return ['buat' => [], 'balik' => []];
        }
        $sisa = $berlaku->keyBy('sumber_aktif')->all();
        $buat = [];
        foreach ($hasil->rencana as $kunci => $r) {
            $ada = $sisa[$kunci] ?? null;
            $lawan = $sisa["{$kunci}:lawan"] ?? null;
            if ($ada && $ada->sidik === $r['sidik'] && !($this->ikutPemetaan && $this->akunBeda($r, $ada, $lawan))) {
                unset($sisa[$kunci], $sisa["{$kunci}:lawan"]);
                continue;
            }
            $buat[] = $r;
        }

        return ['buat' => $buat, 'balik' => array_values($sisa)];
    }

    /** The mapping gives other accounts now, and the month is still open. */
    private function akunBeda(array $r, Jurnal $ada, ?Jurnal $lawan): bool
    {
        if ($this->tertutup($ada->badan_usaha_id, $ada->tanggal->toDateString()) || ($lawan && $this->tertutup($lawan->badan_usaha_id, $lawan->tanggal->toDateString()))) {
            return false;
        }
        $isi = function (iterable $baris) {
            $h = collect($baris)->map(fn ($b) => is_array($b) ? "{$b['akun_id']}:{$b['sen']}" : "{$b->akun_id}:" . (Uang::sen($b->debit) - Uang::sen($b->kredit)))->sort()->values()->all();

            return implode(',', $h);
        };

        return $isi($r['baris']) !== $isi($ada->baris) || ($r['lawan'] ? $isi($r['lawan']['baris']) : '') !== ($lawan ? $isi($lawan->baris) : '');
    }

    private function tertutup(int $bu, string $tanggal): bool
    {
        [$tahun, $bulan] = array_map('intval', explode('-', $tanggal));

        return $this->tutup["{$bu}|{$tahun}|{$bulan}"] ??= Periode::where(['badan_usaha_id' => $bu, 'tahun' => $tahun, 'bulan' => $bulan])->whereNotNull('ditutup_at')->exists();
    }

    /** Who changed the transaction and why, when the invoice log knows. */
    private function alasan(string $type, int $id, Jurnal $j): string
    {
        $log = $type === 'invoice' ? DB::table('finance_invoice_edit_logs as l')->leftJoin('users as u', 'u.id', '=', 'l.user_id')->where('l.invoice_id', $id)
            ->where('l.created_at', '>=', $j->created_at)->orderByDesc('l.id')->first(['l.reason', 'u.name']) : null;

        return $log ? mb_substr("{$log->reason} (oleh " . ($log->name ?? '-') . ')', 0, 400) : 'transaksinya berubah';
    }

    private function catatMasalah(string $type, int $id, Hasil $hasil): void
    {
        foreach ($hasil->masalah as $kode => $m) {
            Cek::catat($kode, $type, $id, $m['pesan'], $m['bu'], $m['tanggal']);
        }
        Cek::bereskan($type, $id, array_merge(array_keys($hasil->masalah), ['bulan_tertutup']));
    }
}
