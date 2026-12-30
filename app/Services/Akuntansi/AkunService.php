<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\Pemetaan;
use App\Models\Akuntansi\Riwayat;
use App\Models\User;
use App\Support\Akuntansi\AkunStandar;
use App\Support\Akuntansi\KategoriAkun;
use App\Support\Akuntansi\KunciPemetaan;
use Illuminate\Support\Facades\DB;

/** Chart of accounts. */
class AkunService
{
    /** Install the standard chart and its default mapping. Only into an empty chart. */
    public function pasangStandar(User $user): int
    {
        return DB::transaction(function () use ($user) {
            Tolak::jika(Akun::lockForUpdate()->exists(), 'Daftar akun sudah berisi. Akun standar hanya bisa dipasang ke daftar yang kosong.');

            $id = [];
            foreach (AkunStandar::DAFTAR as $kode => [$nama, $kategori, $anak]) {
                $normal = KategoriAkun::saldoNormal($kategori);
                $induk = Akun::create(['kode' => $kode, 'nama' => $nama, 'kategori' => $kategori, 'saldo_normal' => $normal, 'is_induk' => true, 'is_active' => true]);
                foreach ($anak as $kodeAnak => $namaAnak) {
                    $kontra = in_array((string) $kodeAnak, AkunStandar::KONTRA, true);
                    $id[$kodeAnak] = Akun::create([
                        'parent_id' => $induk->id, 'kode' => $kodeAnak, 'nama' => $namaAnak, 'kategori' => $kategori,
                        'saldo_normal' => $kontra ? ($normal === 'D' ? 'K' : 'D') : $normal, 'is_induk' => false, 'is_active' => true,
                    ])->id;
                }
            }
            foreach (KunciPemetaan::semua() as $row) {
                if ($row['bawaan'] !== null) {
                    Pemetaan::updateOrCreate(
                        ['kunci' => $row['kunci'], 'rujukan' => $row['rujukan'], 'badan_usaha_id' => 0, 'unit_id' => 0],
                        ['akun_id' => $id[$row['bawaan']]]
                    );
                }
            }
            Riwayat::catat(Akun::orderBy('id')->first(), 'akun_standar', $user, 'Daftar akun standar dipasang');

            return Akun::count();
        });
    }

    /** @param array{parent_id: ?int, kode: string, nama: string, kategori: string, kontra: bool, is_induk: bool, is_active: bool} $data */
    public function simpan(array $data, User $user, ?Akun $akun = null): Akun
    {
        return DB::transaction(function () use ($data, $user, $akun) {
            $akun = $akun ? Akun::lockForUpdate()->findOrFail($akun->id) : new Akun();
            $induk = $data['parent_id'] ? Akun::lockForUpdate()->find($data['parent_id']) : null;
            $kategori = $induk ? $induk->kategori : $data['kategori'];
            $normal = KategoriAkun::saldoNormal($kategori);
            if ($data['kontra']) {
                $normal = $normal === 'D' ? 'K' : 'D';
            }

            Tolak::jika(Akun::where('kode', $data['kode'])->whereKeyNot($akun->id ?? 0)->exists(), "Kode {$data['kode']} sudah dipakai akun lain.", 'kode');
            Tolak::jika($data['parent_id'] && !$induk, 'Akun induk tidak ditemukan.', 'parent_id');
            Tolak::jika($induk && !$induk->is_induk, "{$induk?->label()} bukan akun induk.", 'parent_id');
            Tolak::jika($induk && !$induk->is_active && $data['is_active'], "Akun induk {$induk?->label()} tidak aktif.", 'parent_id');
            Tolak::jika($induk && $akun->exists && $this->dalamTurunan($akun, $induk), 'Akun tidak bisa dipindah ke bawah dirinya sendiri.', 'parent_id');

            if (!$akun->exists) {
                Tolak::jika($kategori === 'kas_bank' && !$data['is_induk'], 'Akun kas/bank dibuat dari Pengaturan > Kas & Bank, supaya terhubung ke badan usahanya.', 'kategori');
            } else {
                $this->periksaPerubahan($akun, $kategori, $normal, $data);
            }

            $akun->fill([
                'parent_id' => $induk?->id, 'kode' => $data['kode'], 'nama' => $data['nama'], 'kategori' => $kategori,
                'saldo_normal' => $normal, 'is_induk' => $data['is_induk'], 'is_active' => $data['is_active'],
            ]);
            Riwayat::simpan($akun, $user);

            return $akun;
        });
    }

    public function hapus(Akun $akun, User $user): void
    {
        DB::transaction(function () use ($akun, $user) {
            $akun = Akun::lockForUpdate()->findOrFail($akun->id);
            Tolak::jika($akun->anak()->exists(), 'Akun ini masih punya akun di bawahnya.');
            Tolak::jika($akun->kasBank()->exists(), 'Akun ini milik kas/bank. Hapus dari Pengaturan > Kas & Bank.');
            Tolak::jika($akun->baris()->exists(), 'Akun ini sudah dipakai di jurnal, jadi tidak bisa dihapus. Nonaktifkan saja.');
            Tolak::jika($akun->pemetaan()->exists(), 'Akun ini masih dipakai di Pemetaan Akun. Ganti dulu pemetaannya.');
            Riwayat::catat($akun, 'dihapus', $user, $akun->label(), $akun->getRawOriginal());
            $akun->delete();
        });
    }

    /**
     * Balance per account id in cents, on its normal side; a parent is the sum of what is below it.
     * Only approved journals count.
     * @return array<int, int>
     */
    public function saldo(?int $badanUsahaId = null): array
    {
        $mutasi = DB::table('akuntansi_jurnal_baris as b')
            ->join('akuntansi_jurnal as j', 'j.id', '=', 'b.jurnal_id')
            ->where('j.status', Jurnal::DISETUJUI)
            ->when($badanUsahaId, fn ($q) => $q->where('j.badan_usaha_id', $badanUsahaId))
            ->groupBy('b.akun_id')
            ->selectRaw('b.akun_id, CAST(ROUND(SUM(b.debit - b.kredit) * 100) AS SIGNED) as sen')
            ->pluck('sen', 'akun_id');

        $akun = Akun::get(['id', 'parent_id', 'saldo_normal'])->keyBy('id');
        $debit = $akun->map(fn () => 0)->all();
        foreach ($mutasi as $id => $sen) {
            for ($a = $akun[$id] ?? null; $a; $a = $a->parent_id ? $akun[$a->parent_id] ?? null : null) {
                $debit[$a->id] += (int) $sen;
            }
        }

        return $akun->map(fn ($a) => $a->saldo_normal === 'D' ? $debit[$a->id] : -$debit[$a->id])->all();
    }

    private function periksaPerubahan(Akun $akun, string $kategori, string $normal, array $data): void
    {
        $dipakai = $akun->baris()->exists();
        $kasBank = $akun->kasBank()->exists();
        Tolak::jika($dipakai && $data['is_induk'], 'Akun sudah dipakai di jurnal, jadi tidak bisa dijadikan akun induk.', 'is_induk');
        Tolak::jika($dipakai && ($kategori !== $akun->kategori || $normal !== $akun->saldo_normal), 'Akun sudah dipakai di jurnal, jadi kategori dan saldo normalnya tidak bisa diganti.', 'kategori');
        Tolak::jika($kasBank && ($kategori !== 'kas_bank' || $data['is_induk'] || $data['nama'] !== $akun->nama || $data['is_active'] !== $akun->is_active), 'Akun ini milik kas/bank. Ubah nama dan statusnya dari Pengaturan > Kas & Bank.', 'nama');
        Tolak::jika(!$kasBank && $kategori === 'kas_bank' && !$data['is_induk'], 'Akun kas/bank dibuat dari Pengaturan > Kas & Bank.', 'kategori');

        $anak = $akun->anak()->exists();
        Tolak::jika($anak && !$data['is_induk'], 'Akun ini masih punya akun di bawahnya, jadi harus tetap akun induk.', 'is_induk');
        Tolak::jika($anak && $kategori !== $akun->kategori, 'Akun ini masih punya akun di bawahnya, jadi kategorinya tidak bisa diganti.', 'kategori');
        if (!$data['is_active']) {
            Tolak::jika($akun->anak()->where('is_active', true)->exists(), 'Masih ada akun aktif di bawah akun ini.', 'is_active');
        }

        $pemetaan = $akun->pemetaan()->get();
        if ($pemetaan->isNotEmpty()) {
            Tolak::jika(!$data['is_active'] || $data['is_induk'], 'Akun ini masih dipakai di Pemetaan Akun. Ganti dulu pemetaannya.', 'is_active');
            foreach ($pemetaan as $p) {
                Tolak::jika(!in_array($kategori, KunciPemetaan::cari($p->kunci, $p->rujukan)['kategori'] ?? [$kategori], true), 'Kategori ini tidak cocok dengan pemetaan yang memakai akun ini.', 'kategori');
            }
        }
    }

    private function dalamTurunan(Akun $akun, Akun $calon): bool
    {
        for ($a = $calon; $a; $a = $a->parent_id ? Akun::find($a->parent_id) : null) {
            if ($a->id === $akun->id) {
                return true;
            }
        }

        return false;
    }
}
