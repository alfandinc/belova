<?php

namespace App\Models\ERM;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * HNA / HPP (modal) of one obat before and after a change (erm_obat_hna_riwayat).
 * Written by the Obat model events; the code that changes HNA tells where it came from with dengan().
 */
class ObatHnaRiwayat extends Model
{
    protected $table = 'erm_obat_hna_riwayat';

    public const SUMBER = [
        'awal' => 'Saldo awal',
        'faktur' => 'Faktur di-approve',
        'hitung_ulang' => 'Hitung ulang',
        'perintah' => 'Perbaikan data',
        'lainnya' => 'Perubahan lain',
    ];

    protected $fillable = [
        'obat_id', 'sumber', 'tanggal', 'hna_lama', 'hna_baru', 'hpp_lama', 'hpp_baru',
        'ref_type', 'ref_id', 'keterangan', 'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'hna_lama' => 'float',
        'hna_baru' => 'float',
        'hpp_lama' => 'float',
        'hpp_baru' => 'float',
    ];

    /** Where the running change comes from: sumber, tanggal, ref_type, ref_id, keterangan. */
    private static ?array $konteks = null;

    public function obat()
    {
        return $this->belongsTo(Obat::class, 'obat_id')->withoutGlobalScope('active');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Run $fn with HNA changes recorded under this sumber / reference. */
    public static function dengan(array $konteks, callable $fn)
    {
        $sebelumnya = self::$konteks;
        self::$konteks = $konteks;
        try {
            return $fn();
        } finally {
            self::$konteks = $sebelumnya;
        }
    }

    /** Called from the Obat model events: getOriginal() still holds the values before the save. */
    public static function catat(Obat $obat, bool $baru = false): void
    {
        $hnaLama = $baru ? null : self::angka($obat->getOriginal('hna'));
        $hppLama = $baru ? null : self::angka($obat->getOriginal('hpp'));
        $hnaBaru = self::angka($obat->getAttribute('hna'));
        $hppBaru = self::angka($obat->getAttribute('hpp'));
        if ($hnaLama === $hnaBaru && $hppLama === $hppBaru) {
            return;
        }

        $k = self::$konteks ?? [];
        self::create([
            'obat_id' => $obat->id,
            'sumber' => $k['sumber'] ?? 'lainnya',
            'tanggal' => $k['tanggal'] ?? now()->toDateString(),
            'hna_lama' => $hnaLama,
            'hna_baru' => $hnaBaru,
            'hpp_lama' => $hppLama,
            'hpp_baru' => $hppBaru,
            'ref_type' => $k['ref_type'] ?? null,
            'ref_id' => $k['ref_id'] ?? null,
            'keterangan' => $k['keterangan'] ?? null,
            'created_by' => Auth::id(),
        ]);
    }

    /** Riwayat rows of one obat for display, newest first (Master Pembelian and Harga Jual riwayat). */
    public static function untukObat(int $obatId, int $limit = 100): array
    {
        $rows = self::with('pembuat:id,name')->where('obat_id', $obatId)->orderByDesc('id')->limit($limit)->get();
        $fakturIds = $rows->where('ref_type', 'faktur_pembelian')->pluck('ref_id')->filter()->unique();
        $faktur = $fakturIds->isEmpty() ? collect()
            : FakturBeli::with('pemasok:id,nama')->whereIn('id', $fakturIds)->get(['id', 'no_faktur', 'pemasok_id'])->keyBy('id');

        return $rows->map(function ($r) use ($faktur) {
            $f = $r->ref_type === 'faktur_pembelian' ? $faktur->get($r->ref_id) : null;

            return [
                'tanggal' => optional($r->tanggal)->format('Y-m-d'),
                'dicatat_at' => optional($r->created_at)->format('Y-m-d H:i'),
                'sumber' => $r->sumber,
                'sumber_label' => self::SUMBER[$r->sumber] ?? $r->sumber,
                'hna_lama' => $r->hna_lama,
                'hna_baru' => $r->hna_baru,
                'hpp_lama' => $r->hpp_lama,
                'hpp_baru' => $r->hpp_baru,
                'persen' => $r->hna_lama > 0 && $r->hna_baru !== null ? round(($r->hna_baru - $r->hna_lama) / $r->hna_lama * 100, 1) : null,
                'no_faktur' => $f->no_faktur ?? null,
                'pemasok' => $f->pemasok->nama ?? null,
                'keterangan' => $r->keterangan,
                'oleh' => $r->pembuat->name ?? 'Sistem',
            ];
        })->all();
    }

    private static function angka($v): ?float
    {
        return $v === null || $v === '' ? null : round((float) $v, 2);
    }
}
