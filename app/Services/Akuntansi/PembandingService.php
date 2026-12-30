<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\Unit;
use App\Support\Dashboard\Revenue;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Omset and money received per clinic and day: what the reports say against what the books say. They have to be equal. */
class PembandingService
{
    /**
     * @return array{klinik: array<int, array{nama: string, omset: int, omset_buku: int, uang: int, uang_buku: int}>,
     *     beda: array<int, array{tanggal: string, nama: string, omset: int, omset_buku: int, uang: int, uang_buku: int}>} cents
     */
    public function bulan(Carbon $awal): array
    {
        $dari = $awal->copy()->startOfMonth();
        $sampai = $awal->copy()->endOfMonth()->min(now());
        $unit = Unit::with('badanUsaha')->whereNotNull('klinik_id')->orderBy('klinik_id')->get()->keyBy('klinik_id');
        $isi = [];
        $tambah = function ($rows, string $kolom, int $kali = 1) use (&$isi, $unit) {
            foreach ($rows as $r) {
                $u = $unit->get($r->klinik_id);
                if ($u && $r->hari >= $u->badanUsaha->tanggal_mulai->toDateString()) {
                    $isi[$r->klinik_id][$r->hari][$kolom] = ($isi[$r->klinik_id][$r->hari][$kolom] ?? 0) + $kali * (int) round($r->jumlah * 100);
                }
            }
        };
        if ($unit->isNotEmpty() && $dari->lte($sampai)) {
            $klinik = fn ($q, $visit) => $q->join('erm_visitations as v', 'v.id', '=', $visit)->groupBy('v.klinik_id', 'hari');
            $tambah($klinik(Revenue::between($dari, $sampai), 'fi.visitation_id')->selectRaw('v.klinik_id, ' . Revenue::reportDateSql() . ' as hari, SUM(fi.total_amount) as jumlah')->get(), 'omset');
            $tambah($klinik(Revenue::returBetween($dari, $sampai), 'fi.visitation_id')->selectRaw('v.klinik_id, ' . Revenue::returDateSql() . ' as hari, SUM(r.total_amount) as jumlah')->get(), 'omset', -1);
            // "paid" by an insurance method is no money yet
            $tambah($klinik(Revenue::cashBetween($dari, $sampai), 'ft.visitation_id')->where(fn ($q) => $q->whereNull('ft.metode_bayar')->orWhere('ft.metode_bayar', 'not like', 'asuransi%'))
                ->selectRaw('v.klinik_id, ' . Revenue::cutoffDateSql('ft.tanggal', 'ft.visitation_id') . ' as hari, SUM(' . Revenue::cashAmountSql() . ') as jumlah')->get(), 'uang');

            $buku = fn () => DB::table('akuntansi_jurnal_baris as b')->join('akuntansi_jurnal as j', 'j.id', '=', 'b.jurnal_id')->join('akuntansi_unit as u', 'u.id', '=', 'b.unit_id')
                ->leftJoin('akuntansi_jurnal as asal', 'asal.id', '=', 'j.pembalik_dari_id')->where('j.status', Jurnal::DISETUJUI)->where('j.sumber_type', 'invoice')
                ->whereBetween('j.tanggal', [$dari->toDateString(), $sampai->toDateString()])->whereNotNull('u.klinik_id')->groupBy('u.klinik_id', 'j.tanggal');
            $tambah($buku()->join('akuntansi_akun as a', 'a.id', '=', 'b.akun_id')->whereNotIn('a.kategori', ['kas_bank', 'piutang'])
                ->selectRaw('u.klinik_id, j.tanggal as hari, SUM(b.kredit - b.debit) as jumlah')->get(), 'omset_buku');
            // The first line of a payment is where the money went
            $tambah($buku()->where('b.urutan', 1)->where(fn ($q) => $q->whereRaw("COALESCE(asal.keterangan, j.keterangan) LIKE 'Pembayaran %'")->orWhereRaw("COALESCE(asal.keterangan, j.keterangan) LIKE 'Pengembalian %'"))
                ->selectRaw('u.klinik_id, j.tanggal as hari, SUM(b.debit - b.kredit) as jumlah')->get(), 'uang_buku');
        }

        $nol = ['omset' => 0, 'omset_buku' => 0, 'uang' => 0, 'uang_buku' => 0];
        $klinik = $beda = [];
        foreach ($unit as $id => $u) {
            $jumlah = $nol;
            foreach ($isi[$id] ?? [] as $hari => $k) {
                $k += $nol;
                foreach ($nol as $kolom => $_) {
                    $jumlah[$kolom] += $k[$kolom];
                }
                if ($k['omset'] !== $k['omset_buku'] || $k['uang'] !== $k['uang_buku']) {
                    $beda[] = ['tanggal' => $hari, 'nama' => $u->nama] + array_intersect_key($k, $nol);
                }
            }
            $klinik[] = ['nama' => $u->nama] + $jumlah;
        }
        usort($beda, fn ($a, $b) => [$a['tanggal'], $a['nama']] <=> [$b['tanggal'], $b['nama']]);

        return ['klinik' => $klinik, 'beda' => $beda];
    }
}
