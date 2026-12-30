<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\KasBank;
use App\Models\Akuntansi\Pemetaan;
use App\Models\Akuntansi\Unit;
use App\Models\Finance\Invoice;
use App\Models\User;
use App\Support\Akuntansi\KunciPemetaan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Money of the company outside the invoices: kas masuk / keluar (approved by Admin), moves between own accounts and
 * payouts of EDC / QRIS / marketplace money (approved right away).
 */
class KasService
{
    public function __construct(private JurnalService $jurnal, private PemetaanService $pemetaan)
    {
    }

    /** Balance of every kas/bank in cents, approved journals only. @return Collection<int, int> akun id => cents */
    public function saldo(?string $sampai = null): Collection
    {
        return DB::table('akuntansi_kas_bank as k')->leftJoin('akuntansi_jurnal_baris as b', 'b.akun_id', '=', 'k.akun_id')
            ->leftJoin('akuntansi_jurnal as j', fn ($q) => $q->on('j.id', '=', 'b.jurnal_id')->where('j.status', Jurnal::DISETUJUI)->when($sampai, fn ($q) => $q->where('j.tanggal', '<=', $sampai)))
            ->groupBy('k.akun_id')->selectRaw('k.akun_id, CAST(ROUND(COALESCE(SUM(IF(j.id IS NULL, 0, b.debit - b.kredit)), 0) * 100) AS SIGNED) as sen')
            ->pluck('sen', 'akun_id')->map(fn ($s) => (int) $s);
    }

    /** Lines of one account with a running balance. @return array{awal: int, baris: array, akhir: int} */
    public function mutasi(KasBank $kas, string $dari, string $sampai): array
    {
        $saldo = $awal = (int) ($this->saldo(Carbon::parse($dari)->subDay()->toDateString())[$kas->akun_id] ?? 0);
        $baris = DB::table('akuntansi_jurnal_baris as b')->join('akuntansi_jurnal as j', 'j.id', '=', 'b.jurnal_id')->where('b.akun_id', $kas->akun_id)
            ->where('j.status', Jurnal::DISETUJUI)->whereBetween('j.tanggal', [$dari, $sampai])->whereRaw('NOT ' . Jurnal::batalSql('j'))->orderBy('j.tanggal')->orderBy('j.id')->orderBy('b.urutan')
            ->get(['j.id', 'j.tanggal', 'j.nomor', 'j.keterangan', 'j.lampiran', 'b.debit', 'b.kredit'])
            ->map(function ($b) use (&$saldo) {
                $masuk = Uang::sen($b->debit);
                $keluar = Uang::sen($b->kredit);
                $saldo += $masuk - $keluar;

                return ['id' => $b->id, 'tanggal' => $b->tanggal, 'nomor' => $b->nomor, 'keterangan' => $b->keterangan, 'lampiran' => (bool) $b->lampiran, 'masuk' => $masuk, 'keluar' => $keluar, 'saldo' => $saldo];
            })->all();

        return ['awal' => $awal, 'baris' => $baris, 'akhir' => $saldo];
    }

    /**
     * Kas masuk or keluar, sent for approval.
     * @param array{jenis: string, kas_bank_id: int, tanggal: string, jumlah: string, akun_id: int, unit_id?: ?int, keterangan: string, referensi?: ?string} $data
     */
    public function masukKeluar(array $data, User $user, ?Jurnal $jurnal = null, ?string $lampiran = null): Jurnal
    {
        return DB::transaction(function () use ($data, $user, $jurnal, $lampiran) {
            Tolak::jika($jurnal && !in_array($jurnal->jenis, Jurnal::JENIS_KAS, true), 'Jurnal ini tidak dibuat dari Kas & Bank.');
            $kas = $this->kas($data['kas_bank_id']);
            $jumlah = $this->jumlah($data['jumlah']);
            $lawan = Akun::with('kasBank')->find($data['akun_id']);
            Tolak::jika(!$lawan, 'Akun lawan tidak ditemukan.', 'akun_id');
            Tolak::jika((bool) $lawan->kasBank, 'Untuk memindahkan uang antar kas/rekening, pakai Setor / Transfer.', 'akun_id');
            $masuk = $data['jenis'] === 'kas_masuk';
            $sisi = fn (bool $debit) => $debit ? 'debit' : 'kredit';

            $jurnal = $this->jurnal->simpan([
                'badan_usaha_id' => $kas->badan_usaha_id, 'tanggal' => $data['tanggal'], 'jenis' => $data['jenis'], 'keterangan' => $data['keterangan'], 'referensi' => $data['referensi'] ?? null,
                'baris' => [
                    ['akun_id' => $kas->akun_id, $sisi($masuk) => Uang::desimal($jumlah)],
                    ['akun_id' => $lawan->id, 'unit_id' => $data['unit_id'] ?? null, $sisi(!$masuk) => Uang::desimal($jumlah)],
                ],
            ], $user, $jurnal);
            if ($lampiran) {
                $jurnal->update(['lampiran' => $lampiran]);
            }

            return $this->jurnal->ajukan($jurnal, $user);
        }, 3);
    }

    /**
     * Money from one own account to another. Between two companies it is also a debt between them: $melunasi pays an
     * existing one back, otherwise a new one starts.
     * @param array{dari_id: int, ke_id: int, tanggal: string, jumlah: string, keterangan?: ?string, referensi?: ?string, melunasi?: bool} $data
     */
    public function transfer(array $data, User $user): Jurnal
    {
        return DB::transaction(function () use ($data, $user) {
            $dari = $this->kas($data['dari_id'], 'dari_id');
            $ke = $this->kas($data['ke_id'], 'ke_id');
            Tolak::jika($dari->id === $ke->id, 'Pilih dua kas/rekening yang berbeda.', 'ke_id');
            $jumlah = $this->jumlah($data['jumlah']);
            $teks = trim((string) ($data['keterangan'] ?? '')) ?: ($dari->jenis === 'kas' ? 'Setor ' : 'Transfer ') . "{$dari->nama} ke {$ke->nama}";
            $isi = ['tanggal' => $data['tanggal'], 'keterangan' => $teks, 'referensi' => $data['referensi'] ?? null];

            if ($dari->badan_usaha_id === $ke->badan_usaha_id) {
                return $this->sah($isi + ['badan_usaha_id' => $dari->badan_usaha_id, 'baris' => [$this->baris($ke->akun_id, $jumlah), $this->baris($dari->akun_id, -$jumlah)]], $user);
            }
            $lunas = (bool) ($data['melunasi'] ?? false);
            $akunDari = $this->antar($lunas ? 'hutang_antar' : 'piutang_antar', $dari->badan_usaha_id);
            $akunKe = $this->antar($lunas ? 'piutang_antar' : 'hutang_antar', $ke->badan_usaha_id);
            $keluar = $this->sah($isi + ['badan_usaha_id' => $dari->badan_usaha_id, 'baris' => [$this->baris($akunDari, $jumlah), $this->baris($dari->akun_id, -$jumlah)]], $user);
            $masuk = $this->sah($isi + ['badan_usaha_id' => $ke->badan_usaha_id, 'baris' => [$this->baris($ke->akun_id, $jumlah), $this->baris($akunKe, -$jumlah)]], $user);
            Jurnal::whereKey([$keluar->id, $masuk->id])->update(['sumber_type' => 'transfer', 'sumber_id' => $keluar->id]); // two halves of one event

            return $keluar;
        }, 3);
    }

    /**
     * Money taken by EDC / QRIS / marketplace that has not reached a bank account yet, per method and day.
     * hari null = without a day: opening balance or a manual journal.
     * @return array<int, array{badan_usaha_id: int, akun_id: int, unit_id: ?int, kunci: string, label: string, hari: ?string, sen: int}>
     */
    public function belumCair(?int $badanUsahaId = null): array
    {
        $akun = $this->akunBelumCair();
        if (!$akun) {
            return [];
        }

        return DB::table('akuntansi_jurnal_baris as b')->join('akuntansi_jurnal as j', 'j.id', '=', 'b.jurnal_id')->join('akuntansi_akun as a', 'a.id', '=', 'b.akun_id')
            ->leftJoin('akuntansi_unit as u', 'u.id', '=', 'b.unit_id')->whereIn('b.akun_id', $akun)->where('j.status', Jurnal::DISETUJUI)
            ->when($badanUsahaId, fn ($q) => $q->where('j.badan_usaha_id', $badanUsahaId))
            ->groupBy('j.badan_usaha_id', 'b.akun_id', 'a.nama', 'b.unit_id', 'u.nama', 'b.keterangan')
            ->selectRaw('j.badan_usaha_id, b.akun_id, a.nama as akun, b.unit_id, u.nama as unit, b.keterangan, CAST(ROUND(SUM(b.debit - b.kredit) * 100) AS SIGNED) as sen')
            ->havingRaw('sen <> 0')->get()->map(function ($r) {
                $cocok = preg_match('/^([a-z_0-9]+) (\d{4}-\d{2}-\d{2})$/', (string) $r->keterangan, $m) && isset(Invoice::PAYMENT_METHODS[$m[1]]);

                return [
                    'badan_usaha_id' => (int) $r->badan_usaha_id, 'akun_id' => (int) $r->akun_id, 'unit_id' => $r->unit_id === null ? null : (int) $r->unit_id, 'kunci' => (string) $r->keterangan,
                    'label' => $cocok ? Invoice::PAYMENT_METHODS[$m[1]] . ' ' . Carbon::parse($m[2])->format('d/m/Y') . ($r->unit ? " ({$r->unit})" : '') : $r->akun . ' tanpa tanggal' . ($r->keterangan ? " ({$r->keterangan})" : ''),
                    'hari' => $cocok ? $m[2] : null, 'sen' => (int) $r->sen,
                ];
            })->sortBy([['hari', 'asc'], ['label', 'asc']])->values()->all();
    }

    /**
     * Record a payout: the picked amounts leave "belum cair", what arrived goes to the account, the difference is the fee.
     * @param array{badan_usaha_id: int, ke_id: int, tanggal: string, diterima: string, keterangan?: ?string, referensi?: ?string,
     *     baris: array<int, array{akun_id: int, unit_id: ?int, kunci: ?string, jumlah?: ?string}>} $data a negative amount (money given back) always goes along whole
     */
    public function cairkan(array $data, User $user): Jurnal
    {
        return DB::transaction(function () use ($data, $user) {
            $bu = BadanUsaha::lockForUpdate()->findOrFail($data['badan_usaha_id']); // two payouts of the same money cannot both pass
            $ke = $this->kas($data['ke_id'], 'ke_id');
            $diterima = $this->jumlah($data['diterima'], 'diterima');
            $sisa = collect($this->belumCair($bu->id))->keyBy(fn ($s) => "{$s['akun_id']}|{$s['unit_id']}|{$s['kunci']}");

            $baris = [];
            $total = 0;
            foreach ($data['baris'] as $b) {
                $ada = $sisa->get("{$b['akun_id']}|" . ($b['unit_id'] ?? '') . '|' . ($b['kunci'] ?? ''));
                Tolak::jika(!$ada, 'Ada dana yang sudah dicatat cair. Muat ulang halaman.', 'baris');
                $sen = $ada['sen'] < 0 ? $ada['sen'] : Uang::sen($b['jumlah'] ?? null);
                Tolak::jika($ada['sen'] > 0 && ($sen <= 0 || $sen > $ada['sen']), "{$ada['label']}: yang belum cair " . Uang::rupiah($ada['sen']) . '.', 'baris');
                Tolak::jika($ada['hari'] && $ada['hari'] > $data['tanggal'], "{$ada['label']}: tanggal cair tidak boleh sebelum tanggal pembayarannya.", 'tanggal');
                $sisa->forget("{$b['akun_id']}|" . ($b['unit_id'] ?? '') . '|' . ($b['kunci'] ?? ''));
                $total += $sen;
                $baris[] = $this->baris($ada['akun_id'], -$sen, $ada['unit_id'], $ada['kunci'] ?: null);
            }
            Tolak::jika(!$baris, 'Pilih dana yang cair.', 'baris');
            $potongan = $total - $diterima;
            Tolak::jika($potongan < 0, 'Uang yang diterima ' . Uang::rupiah($diterima) . ' lebih besar dari dana yang dipilih ' . Uang::rupiah($total) . '. Pilih dana lain yang ikut cair, atau catat kelebihannya lewat Kas Masuk.', 'diterima');

            foreach ($this->bagi($potongan, $baris) as $unitId => $sen) {
                $akun = $this->pemetaan->cari('potongan_edc', '', $bu->id, $unitId);
                Tolak::jika(!$akun, 'Pilih dulu akun "Potongan EDC & marketplace" di Pengaturan > Pemetaan Akun.');
                $unit = $unitId ?: (int) Unit::where(['badan_usaha_id' => $bu->id, 'jenis' => 'umum'])->value('id');
                $baris[] = $this->baris($akun->id, $sen, $unit);
            }

            $isi = ['tanggal' => $data['tanggal'], 'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: "Pencairan dana ke {$ke->nama}", 'referensi' => $data['referensi'] ?? null];
            if ($ke->badan_usaha_id === $bu->id) {
                return $this->sah($isi + ['badan_usaha_id' => $bu->id, 'baris' => array_merge([$this->baris($ke->akun_id, $diterima)], $baris)], $user);
            }
            $punya = $this->sah($isi + ['badan_usaha_id' => $bu->id, 'baris' => array_merge([$this->baris($this->antar('piutang_antar', $bu->id), $diterima)], $baris)], $user);
            $lain = $this->sah($isi + ['badan_usaha_id' => $ke->badan_usaha_id, 'baris' => [$this->baris($ke->akun_id, $diterima), $this->baris($this->antar('hutang_antar', $ke->badan_usaha_id), -$diterima)]], $user);
            Jurnal::whereKey([$punya->id, $lain->id])->update(['sumber_type' => 'transfer', 'sumber_id' => $punya->id]);

            return $punya;
        }, 3);
    }

    /** Split the fee over the units in proportion to their money; the last one takes the rounding. @return array<int, int> unit id (0 = none) => cents */
    private function bagi(int $potongan, array $baris): array
    {
        if ($potongan === 0) {
            return [];
        }
        $per = [];
        foreach ($baris as $b) {
            $per[(int) $b['unit_id']] = ($per[(int) $b['unit_id']] ?? 0) + Uang::sen($b['kredit']) - Uang::sen($b['debit']);
        }
        $total = array_sum($per);
        $hasil = [];
        $sisa = $potongan;
        foreach ($per as $unit => $sen) {
            $hasil[$unit] = $unit === array_key_last($per) ? $sisa : intdiv($potongan * $sen, $total);
            $sisa -= $hasil[$unit];
        }

        return array_filter($hasil);
    }

    /** Accounts where taken money waits: mapped to a payment method, but a receivable instead of a kas/bank. @return int[] */
    public function akunBelumCair(): array
    {
        return Pemetaan::where('kunci', KunciPemetaan::METODE_BAYAR)->where('rujukan', '!=', 'piutang')->where('rujukan', 'not like', 'asuransi%')
            ->whereHas('akun', fn ($q) => $q->where('kategori', 'piutang'))->distinct()->pluck('akun_id')->all();
    }

    private function sah(array $data, User $user): Jurnal
    {
        $jurnal = $this->jurnal->simpan(['jenis' => 'transfer'] + $data, $user);

        return $this->jurnal->setujui($this->jurnal->ajukan($jurnal, $user), $user);
    }

    private function baris(int $akunId, int $sen, ?int $unitId = null, ?string $keterangan = null): array
    {
        return ['akun_id' => $akunId, 'unit_id' => $unitId, 'debit' => Uang::desimal(max(0, $sen)), 'kredit' => Uang::desimal(max(0, -$sen)), 'keterangan' => $keterangan];
    }

    private function kas(int $id, string $field = 'kas_bank_id'): KasBank
    {
        $kas = KasBank::find($id);
        Tolak::jika(!$kas || !$kas->is_active, 'Kas/rekening tidak ditemukan atau tidak aktif.', $field);

        return $kas;
    }

    private function jumlah(string $nilai, string $field = 'jumlah'): int
    {
        $sen = Uang::sen($nilai);
        Tolak::jika($sen <= 0, 'Jumlah harus lebih dari 0.', $field);

        return $sen;
    }

    private function antar(string $kunci, int $badanUsahaId): int
    {
        $akun = $this->pemetaan->cari($kunci, '', $badanUsahaId);
        Tolak::jika(!$akun, 'Pilih dulu akun hutang dan piutang antar perusahaan di Pengaturan > Pemetaan Akun.');

        return $akun->id;
    }
}
