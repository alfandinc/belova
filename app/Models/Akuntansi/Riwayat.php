<?php

namespace App\Models\Akuntansi;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Audit trail of the books: who did what, with the values before and after. Never edited. */
class Riwayat extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'akuntansi_riwayat';

    protected $guarded = ['id'];

    protected $casts = ['data' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function catat(Model $objek, string $aksi, ?User $user, ?string $catatan = null, ?array $sebelum = null, ?array $sesudah = null): void
    {
        self::create([
            'objek_type' => str_replace('akuntansi_', '', $objek->getTable()),
            'objek_id' => $objek->getKey(),
            'aksi' => $aksi,
            'user_id' => $user?->id,
            'catatan' => $catatan,
            'data' => $sebelum === null && $sesudah === null ? null : ['sebelum' => $sebelum, 'sesudah' => $sesudah],
        ]);
    }

    /** Save a model and record what changed; nothing is recorded when nothing changed. */
    public static function simpan(Model $objek, ?User $user): void
    {
        $baru = !$objek->exists;
        $sesudah = $objek->getDirty();
        $sebelum = $baru ? null : array_intersect_key($objek->getRawOriginal(), $sesudah);
        $objek->save();
        if ($baru || $sesudah) {
            self::catat($objek, $baru ? 'dibuat' : 'diubah', $user, null, $sebelum, $sesudah);
        }
    }
}
