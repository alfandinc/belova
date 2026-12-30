<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\JurnalBaris;
use App\Models\Akuntansi\KasBank;
use App\Models\Akuntansi\Pemetaan;
use App\Models\Akuntansi\Riwayat;
use App\Models\Akuntansi\Unit;
use App\Models\Finance\Invoice;
use App\Models\User;
use App\Support\Akuntansi\KunciPemetaan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Companies, their units and their kas/bank accounts. */
class PengaturanService
{
    public function __construct(private PemetaanService $pemetaan)
    {
    }

    public function simpanBadanUsaha(array $data, User $user, ?BadanUsaha $bu = null): BadanUsaha
    {
        return DB::transaction(function () use ($data, $user, $bu) {
            $baru = $bu === null;
            $bu = $baru ? new BadanUsaha() : BadanUsaha::lockForUpdate()->findOrFail($bu->id);
            $data['kode'] = strtoupper(trim($data['kode']));
            $mulai = Carbon::parse($data['tanggal_mulai'])->startOfDay();

            Tolak::jika(!preg_match('/^[A-Z0-9]{2,6}$/', $data['kode']), 'Kode berisi 2 sampai 6 huruf atau angka, tanpa spasi.', 'kode');
            Tolak::jika(BadanUsaha::where('kode', $data['kode'])->whereKeyNot($bu->id ?? 0)->exists(), "Kode {$data['kode']} sudah dipakai badan usaha lain.", 'kode');
            Tolak::jika($mulai->day !== 1, 'Tanggal mulai harus tanggal 1.', 'tanggal_mulai');
            $gantiMulai = !$baru && !$bu->tanggal_mulai->equalTo($mulai);
            if (!$baru && ($gantiMulai || $bu->kode !== $data['kode'])) {
                Tolak::jika($bu->jurnal()->exists(), 'Kode dan tanggal mulai tidak bisa diganti karena sudah ada jurnalnya (termasuk draf).', $gantiMulai ? 'tanggal_mulai' : 'kode');
            }
            if ($gantiMulai) {
                Tolak::jika($bu->periode()->whereNotNull('ditutup_at')->exists(), 'Tanggal mulai tidak bisa diganti karena sudah ada bulan yang ditutup.', 'tanggal_mulai');
                $bu->periode()->delete(); // made again when needed
            }

            $bu->fill(['tanggal_mulai' => $mulai] + $data);
            Riwayat::simpan($bu, $user);
            if ($baru) {
                Riwayat::simpan(new Unit(['badan_usaha_id' => $bu->id, 'nama' => 'Umum', 'jenis' => 'umum', 'is_active' => true]), $user);
            }

            return $bu;
        });
    }

    public function hapusBadanUsaha(BadanUsaha $bu, User $user): void
    {
        DB::transaction(function () use ($bu, $user) {
            $bu = BadanUsaha::lockForUpdate()->findOrFail($bu->id);
            Tolak::jika($bu->jurnal()->exists(), "{$bu->nama} sudah punya jurnal, jadi tidak bisa dihapus. Nonaktifkan saja.");
            Tolak::jika($bu->kasBank()->exists(), "Hapus dulu kas/bank milik {$bu->nama}.");
            Tolak::jika(Pemetaan::where('badan_usaha_id', $bu->id)->exists(), "{$bu->nama} masih punya pemetaan akun sendiri. Kosongkan dulu.");
            Riwayat::catat($bu, 'dihapus', $user, $bu->nama, $bu->getRawOriginal());
            $bu->unit()->delete();
            $bu->delete();
        });
    }

    public function simpanUnit(array $data, User $user, ?Unit $unit = null): Unit
    {
        return DB::transaction(function () use ($data, $user, $unit) {
            $unit = $unit ? Unit::lockForUpdate()->findOrFail($unit->id) : new Unit();
            $data['klinik_id'] = $data['jenis'] === 'klinik' ? ((int) ($data['klinik_id'] ?? 0)) ?: null : null;

            Tolak::jika($data['jenis'] === 'klinik' && !$data['klinik_id'], 'Pilih kliniknya.', 'klinik_id');
            $lain = $data['klinik_id'] ? Unit::with('badanUsaha')->where('klinik_id', $data['klinik_id'])->whereKeyNot($unit->id ?? 0)->first() : null;
            Tolak::jika((bool) $lain, "Klinik ini sudah menjadi unit {$lain?->badanUsaha->nama}.", 'klinik_id');
            if ($unit->exists) {
                $umum = $unit->jenis === 'umum';
                Tolak::jika($umum && ($data['jenis'] !== 'umum' || !$data['is_active'] || (int) $data['badan_usaha_id'] !== $unit->badan_usaha_id), 'Unit Umum selalu ada di setiap badan usaha; hanya namanya yang bisa diganti.');
                Tolak::jika(!$umum && $data['jenis'] === 'umum', 'Setiap badan usaha sudah punya unit Umum.', 'jenis');
                $pindah = (int) $data['badan_usaha_id'] !== $unit->badan_usaha_id || $data['klinik_id'] !== $unit->klinik_id;
                Tolak::jika($pindah && $this->unitDipakai($unit), "Unit {$unit->nama} sudah dipakai di jurnal atau pemetaan, jadi tidak bisa pindah.");
            } else {
                Tolak::jika($data['jenis'] === 'umum', 'Setiap badan usaha sudah punya unit Umum.', 'jenis');
            }

            $unit->fill($data);
            Riwayat::simpan($unit, $user);

            return $unit;
        });
    }

    public function hapusUnit(Unit $unit, User $user): void
    {
        DB::transaction(function () use ($unit, $user) {
            $unit = Unit::lockForUpdate()->findOrFail($unit->id);
            Tolak::jika($unit->jenis === 'umum', 'Unit Umum tidak bisa dihapus.');
            Tolak::jika($this->unitDipakai($unit), "Unit {$unit->nama} sudah dipakai di jurnal atau pemetaan. Nonaktifkan saja.");
            Riwayat::catat($unit, 'dihapus', $user, $unit->nama, $unit->getRawOriginal());
            $unit->delete();
        });
    }

    /** Saving a new kas/bank also makes its ledger account, under the Kas & Bank group. */
    public function simpanKasBank(array $data, User $user, ?KasBank $kas = null): KasBank
    {
        return DB::transaction(function () use ($data, $user, $kas) {
            if ($kas) {
                $kas = KasBank::lockForUpdate()->findOrFail($kas->id);
                $akun = Akun::lockForUpdate()->findOrFail($kas->akun_id);
                Tolak::jika((int) $data['badan_usaha_id'] !== $kas->badan_usaha_id && ($akun->baris()->exists() || $akun->pemetaan()->exists()), "{$kas->nama} sudah dipakai di jurnal atau pemetaan, jadi tidak bisa pindah badan usaha.", 'badan_usaha_id');
                Tolak::jika(!$data['is_active'] && $akun->pemetaan()->exists(), "{$kas->nama} masih dipakai di Pemetaan Akun. Ganti dulu pemetaannya.", 'is_active');
                $akun->fill(['nama' => $data['nama'], 'is_active' => $data['is_active']]);
                Riwayat::simpan($akun, $user);
            } else {
                $induk = Akun::where('kategori', 'kas_bank')->where('is_induk', true)->orderBy('kode')->lockForUpdate()->first();
                Tolak::jika(!$induk, 'Pasang dulu daftar akun standar di halaman Daftar Akun.');
                $kas = new KasBank();
                $akun = Akun::create([
                    'parent_id' => $induk->id, 'kode' => $this->kodeBerikut($induk), 'nama' => $data['nama'],
                    'kategori' => 'kas_bank', 'saldo_normal' => 'D', 'is_induk' => false, 'is_active' => $data['is_active'],
                ]);
            }
            $kas->fill($data + ['akun_id' => $akun->id]);
            Riwayat::simpan($kas, $user);

            return $kas;
        });
    }

    public function hapusKasBank(KasBank $kas, User $user): void
    {
        DB::transaction(function () use ($kas, $user) {
            $kas = KasBank::lockForUpdate()->findOrFail($kas->id);
            $akun = Akun::lockForUpdate()->findOrFail($kas->akun_id);
            Tolak::jika($akun->baris()->exists(), "{$kas->nama} sudah dipakai di jurnal, jadi tidak bisa dihapus. Nonaktifkan saja.");
            Tolak::jika($akun->pemetaan()->exists(), "{$kas->nama} masih dipakai di Pemetaan Akun. Ganti dulu pemetaannya.");
            Riwayat::catat($kas, 'dihapus', $user, $kas->nama, $kas->getRawOriginal() + ['akun' => $akun->label()]);
            $kas->delete();
            $akun->delete();
        });
    }

    /**
     * The set-up steps with what is still missing; empty once everything is ready.
     * @return array<int, array{label: string, selesai: bool, ket: string, tab: string}>
     */
    public function persiapan(): array
    {
        $bu = BadanUsaha::with(['unit', 'kasBank'])->where('is_active', true)->orderBy('nama')->get();
        $klinikBelum = DB::table('erm_klinik')->whereNotIn('id', Unit::whereNotNull('klinik_id')->pluck('klinik_id'))->orderBy('id')->pluck('nama');
        $tanpaKas = $bu->filter(fn ($b) => $b->kasBank->where('is_active', true)->isEmpty())->pluck('nama');
        $metode = $this->metodeBelumDipetakan($bu);
        $tanpaSaldo = $bu->reject(fn ($b) => $b->jurnal()->where(['jenis' => 'saldo_awal', 'status' => Jurnal::DISETUJUI])->belumDibalik()->exists())->pluck('nama');

        $langkah = [
            ['label' => 'Badan usaha', 'selesai' => $bu->isNotEmpty(), 'ket' => 'Tambahkan badan usahanya', 'tab' => 'badan-usaha'],
            ['label' => 'Unit', 'selesai' => $klinikBelum->isEmpty(), 'ket' => 'Belum punya badan usaha: ' . $klinikBelum->implode(', '), 'tab' => 'badan-usaha'],
            ['label' => 'Daftar akun', 'selesai' => Akun::exists(), 'ket' => 'Pasang daftar akun standar', 'tab' => 'akun'],
            ['label' => 'Kas & bank', 'selesai' => $bu->isNotEmpty() && $tanpaKas->isEmpty(), 'ket' => $tanpaKas->isEmpty() ? 'Tambahkan kas dan rekening' : 'Belum ada: ' . $tanpaKas->implode(', '), 'tab' => 'kas-bank'],
            ['label' => 'Pemetaan akun', 'selesai' => $bu->isNotEmpty() && Akun::exists() && !$metode, 'ket' => $metode ? 'Belum diisi: ' . implode(', ', $metode) : 'Isi setelah kas & bank', 'tab' => 'pemetaan'],
            ['label' => 'Saldo awal', 'selesai' => $bu->isNotEmpty() && $tanpaSaldo->isEmpty(), 'ket' => $tanpaSaldo->isEmpty() ? 'Isi per badan usaha' : 'Belum disetujui: ' . $tanpaSaldo->implode(', '), 'tab' => 'saldo-awal'],
        ];

        return collect($langkah)->every('selesai') ? [] : $langkah;
    }

    /** Payment methods the clinics really used in the last year that have no account yet. */
    private function metodeBelumDipetakan($badanUsaha): array
    {
        $unit = $badanUsaha->flatMap->unit->whereNotNull('klinik_id')->keyBy('klinik_id');
        if ($unit->isEmpty()) {
            return [];
        }
        $dipakai = DB::table('finance_transactions as ft')->join('erm_visitations as v', 'v.id', '=', 'ft.visitation_id')
            ->where('ft.tanggal', '>=', now()->subYear())->whereIn('v.klinik_id', $unit->keys())
            ->whereIn('ft.metode_bayar', array_keys(Invoice::PAYMENT_METHODS))
            ->distinct()->get(['v.klinik_id', 'ft.metode_bayar']);

        return $dipakai->filter(fn ($d) => !$this->pemetaan->cari(KunciPemetaan::METODE_BAYAR, $d->metode_bayar, $unit[$d->klinik_id]->badan_usaha_id, $unit[$d->klinik_id]->id))
            ->map(fn ($d) => Invoice::PAYMENT_METHODS[$d->metode_bayar] . ' (' . $badanUsaha->firstWhere('id', $unit[$d->klinik_id]->badan_usaha_id)->kode . ')')
            ->unique()->values()->all();
    }

    private function unitDipakai(Unit $unit): bool
    {
        return JurnalBaris::where('unit_id', $unit->id)->exists() || Pemetaan::where('unit_id', $unit->id)->exists();
    }

    private function kodeBerikut(Akun $induk): string
    {
        $akhir = Akun::where('parent_id', $induk->id)->pluck('kode')->filter(fn ($k) => ctype_digit($k))->map(fn ($k) => (int) $k)->max();
        $kode = max((int) $induk->kode, (int) $akhir) + 1;
        while (Akun::where('kode', (string) $kode)->exists()) {
            $kode++;
        }

        return (string) $kode;
    }
}
