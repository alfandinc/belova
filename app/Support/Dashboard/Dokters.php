<?php

namespace App\Support\Dashboard;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Doctors as the dashboard shows them: name, specialty, clinic and photo (erm_dokters, else the HRD photo). */
class Dokters
{
    /** dokter_id => (object) [id, nama, spesialis, klinik_id, photo (url|null), initials] */
    public static function info(iterable $ids): Collection
    {
        $ids = collect($ids)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        $hasEmployeePhoto = Schema::hasColumn('hrd_employee', 'photo');

        return DB::table('erm_dokters as d')
            ->leftJoin('users as u', 'u.id', '=', 'd.user_id')
            ->leftJoin('erm_spesialisasis as s', 's.id', '=', 'd.spesialisasi_id')
            ->when($hasEmployeePhoto, fn ($q) => $q->leftJoin('hrd_employee as e', 'e.user_id', '=', 'd.user_id'))
            ->whereIn('d.id', $ids->all())
            ->get(array_merge(['d.id', 'u.name', 's.nama as spesialis', 'd.klinik_id', 'd.photo'], $hasEmployeePhoto ? ['e.photo as employee_photo'] : []))
            ->unique('id')
            ->mapWithKeys(function ($d) {
                $photo = $d->photo ?: ($d->employee_photo ?? null);

                return [$d->id => (object) [
                    'id' => (int) $d->id,
                    'nama' => $d->name ?: 'Dokter #' . $d->id,
                    'spesialis' => $d->spesialis,
                    'klinik_id' => $d->klinik_id,
                    'photo' => $photo ? asset('storage/' . $photo) : null,
                    'initials' => self::initials($d->name ?: ''),
                ]];
            });
    }

    /** "dr. Wahyu Aji Wibowo, Sp.PD" → "WA" (titles and degrees left out) */
    public static function initials(string $name): string
    {
        $name = preg_replace('/^(dr|drg|prof)\.?\s+/i', '', trim(explode(',', $name)[0]));

        return collect(preg_split('/\s+/', $name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
    }
}
