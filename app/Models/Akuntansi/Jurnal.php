<?php

namespace App\Models\Akuntansi;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Journal entry. Written only through App\Services\Akuntansi\JurnalService; only Disetujui counts in balances. */
class Jurnal extends Model
{
    public const DRAF = 'draf';
    public const MENUNGGU = 'menunggu';
    public const DISETUJUI = 'disetujui';
    public const DITOLAK = 'ditolak';

    public const STATUS = [self::DRAF => 'Draf', self::MENUNGGU => 'Menunggu', self::DISETUJUI => 'Disetujui', self::DITOLAK => 'Ditolak'];

    /** jenis => [label, prefix of the number] */
    public const JENIS = [
        'umum' => ['Umum', 'JU'],
        'penyesuaian' => ['Penyesuaian', 'JP'],
        'saldo_awal' => ['Saldo awal', 'SA'],
        'pembalik' => ['Pembalik', 'JB'],
        'otomatis' => ['Otomatis', 'JO'],
        'kas_masuk' => ['Kas masuk', 'KM'],
        'kas_keluar' => ['Kas keluar', 'KK'],
        'transfer' => ['Setor / transfer', 'KT'],
    ];

    /** What a person can pick in the journal form. */
    public const JENIS_MANUAL = ['umum', 'penyesuaian'];

    /** Made on the Kas & Bank page and changed there. */
    public const JENIS_KAS = ['kas_masuk', 'kas_keluar'];

    protected $table = 'akuntansi_jurnal';

    protected $guarded = ['id'];

    protected $casts = [
        'badan_usaha_id' => 'integer', 'tanggal' => 'date', 'total' => 'decimal:2', 'urut' => 'integer',
        'pembalik_dari_id' => 'integer', 'diputuskan_at' => 'datetime',
    ];

    public function badanUsaha()
    {
        return $this->belongsTo(BadanUsaha::class, 'badan_usaha_id');
    }

    public function baris()
    {
        return $this->hasMany(JurnalBaris::class, 'jurnal_id')->orderBy('urutan');
    }

    public function pembalik()
    {
        return $this->hasOne(self::class, 'pembalik_dari_id');
    }

    public function asal()
    {
        return $this->belongsTo(self::class, 'pembalik_dari_id');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function pemutus()
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function scopeBelumDibalik(Builder $query): Builder
    {
        return $query->whereDoesntHave('pembalik');
    }

    /**
     * Left out of lists: an automatic journal that was cancelled on its own day, and the reversal of it. Together they
     * are nothing. When the reversal is on another day (closed month) both stay visible.
     */
    public static function batalSql(string $alias = 'akuntansi_jurnal'): string
    {
        return "({$alias}.sumber_type IN ('invoice', 'paket') AND {$alias}.sumber_aktif IS NULL AND EXISTS (SELECT 1 FROM akuntansi_jurnal AS psg
            WHERE (psg.pembalik_dari_id = {$alias}.id OR psg.id = {$alias}.pembalik_dari_id) AND psg.tanggal = {$alias}.tanggal))";
    }

    /** Follows a transaction: corrected there, never by hand. */
    public function isOtomatis(): bool
    {
        return $this->sumber_aktif !== null;
    }

    public function bisaDiubah(): bool
    {
        return in_array($this->status, [self::DRAF, self::DITOLAK], true);
    }

    public function sebutan(): string
    {
        return $this->nomor ?: self::STATUS[$this->status] . ' #' . $this->id;
    }
}
