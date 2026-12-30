<?php

namespace App\Models\Akuntansi;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** One count of a till at the end of a business day. */
class TutupKasir extends Model
{
    public const COCOK = 'cocok';
    public const MENUNGGU = 'menunggu';
    public const DISETUJUI = 'disetujui';

    public const STATUS = [self::COCOK => 'Cocok', self::MENUNGGU => 'Menunggu', self::DISETUJUI => 'Disetujui'];

    protected $table = 'akuntansi_tutup_kasir';

    protected $guarded = ['id'];

    protected $casts = [
        'kas_bank_id' => 'integer', 'tanggal' => 'date', 'pecahan' => 'array', 'uang_fisik' => 'decimal:2', 'saldo_buku' => 'decimal:2',
        'dihitung_at' => 'datetime', 'disetujui_at' => 'datetime', 'jurnal_id' => 'integer',
    ];

    public function kasBank()
    {
        return $this->belongsTo(KasBank::class, 'kas_bank_id');
    }

    public function penghitung()
    {
        return $this->belongsTo(User::class, 'dihitung_oleh');
    }

    public function penyetuju()
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function jurnal()
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_id');
    }
}
