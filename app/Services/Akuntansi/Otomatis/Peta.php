<?php

namespace App\Services\Akuntansi\Otomatis;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Pemetaan;
use App\Models\Akuntansi\Unit;
use App\Support\Akuntansi\KunciPemetaan;
use Illuminate\Support\Collection;

/** Companies, units and the account mapping, read once per run. Same rule as PemetaanService::cari: unit, company, all. */
class Peta
{
    /** @var Collection<int, BadanUsaha> */
    public Collection $badanUsaha;

    /** @var Collection<int, Unit> klinik id => unit */
    public Collection $unitKlinik;

    private Collection $pemetaan;

    public function __construct()
    {
        $this->badanUsaha = BadanUsaha::get()->keyBy('id');
        $this->unitKlinik = Unit::whereNotNull('klinik_id')->get()->keyBy('klinik_id');
        $this->pemetaan = Pemetaan::with(['akun', 'akun.kasBank'])->get()->keyBy(fn ($p) => "{$p->kunci}|{$p->rujukan}|{$p->badan_usaha_id}|{$p->unit_id}");
    }

    /** First day any company keeps books, null when none does. */
    public function mulai(): ?string
    {
        return $this->badanUsaha->where('is_active', true)->min('tanggal_mulai')?->toDateString();
    }

    public function akun(string $kunci, string $rujukan, Unit $unit): ?Akun
    {
        foreach (["{$unit->badan_usaha_id}|{$unit->id}", "{$unit->badan_usaha_id}|0", '0|0'] as $cakupan) {
            if ($p = $this->pemetaan->get("{$kunci}|{$rujukan}|{$cakupan}")) {
                return $p->akun;
            }
        }

        return null;
    }

    /** Mapping of a company as a whole. */
    public function akunBu(string $kunci, int $badanUsahaId): ?Akun
    {
        return ($this->pemetaan->get("{$kunci}||{$badanUsahaId}|0") ?? $this->pemetaan->get("{$kunci}||0|0"))?->akun;
    }

    /** The account of a key, or a blocking issue that says what to map. */
    public function wajib(string $kunci, string $rujukan, Unit $unit, Hasil $hasil, string $tanggal): ?Akun
    {
        $akun = $this->akun($kunci, $rujukan, $unit);
        if (!$akun) {
            $label = KunciPemetaan::cari($kunci, $rujukan)['label'] ?? ($rujukan ?: $kunci);
            $hasil->masalah('pemetaan', "\"{$label}\" untuk {$unit->nama} belum punya akun.", $unit->badan_usaha_id, $tanggal);
        }

        return $akun;
    }
}
